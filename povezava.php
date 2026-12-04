<?php
// Povezava z bazo podatkov (PDO).
// Glavna baza je Neon (Postgres): naslov je v DATABASE_URL (lokalno v .env.local, na Renderju v Environment).
// Če DATABASE_URL ni nastavljen, stran uporabi MySQL iz config.php (phpMyAdmin).
// phpMyAdmin uskladiš z Neonom z ukazom: php sinhroniziraj.php

function nalozi_nastavitve() {
    static $n = null;
    if ($n !== null) return $n;

    $pot = __DIR__ . "/config.php";
    if (is_readable($pot)) {
        $n = require $pot;
    } else {
        $n = [
            "db_streznik"          => getenv("DB_HOST") ?: "",
            "db_port"              => getenv("DB_PORT") ?: 3306,
            "db_uporabnik"         => getenv("DB_USER") ?: "",
            "db_geslo"             => getenv("DB_PASSWORD") ?: "",
            "db_baza"              => getenv("DB_NAME") ?: "ai_storitve",
            "google_client_id"     => getenv("GOOGLE_CLIENT_ID") ?: "",
            "google_client_secret" => getenv("GOOGLE_CLIENT_SECRET") ?: "",
            "google_redirect_uri"  => getenv("GOOGLE_REDIRECT_URI") ?: "",
        ];
    }
    $n["database_url"] = neon_url();
    return $n;
}

// DATABASE_URL iz okolja (Render) ali iz .env.local v mapi projekta (ga zapiše `neon init`)
function neon_url() {
    $url = getenv("DATABASE_URL");
    if ($url) return $url;
    foreach ([__DIR__ . "/.env.local", __DIR__ . "/.env"] as $env) {
        if (!is_readable($env)) continue;
        foreach (file($env, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $vrstica) {
            if (preg_match('/^\s*DATABASE_URL\s*=\s*["\']?([^"\'\r\n]+)["\']?\s*$/', $vrstica, $m)) return $m[1];
        }
    }
    return "";
}

// PDO za Neon iz naslova postgresql://uporabnik:geslo@streznik/baza?sslmode=require
function pdo_neon($url) {
    $d = parse_url($url);
    parse_str($d["query"] ?? "", $q);
    // Starejši libpq (npr. v XAMPP) ne pošlje SNI, zato Neonu endpoint povemo sami
    $endpoint = preg_replace('/-pooler$/', '', strtok($d["host"], "."));
    $dsn = sprintf("pgsql:host=%s;port=%d;dbname=%s;sslmode=%s;options='endpoint=%s'",
        $d["host"], $d["port"] ?? 5432, ltrim($d["path"] ?? "/neondb", "/"), $q["sslmode"] ?? "require", $endpoint);
    return new PDO($dsn, urldecode($d["user"] ?? ""), urldecode($d["pass"] ?? ""), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}

// PDO za lokalni MySQL (phpMyAdmin)
function pdo_mysql($n) {
    $dsn = sprintf("mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4",
        $n["db_streznik"], (int)($n["db_port"] ?? 3306), $n["db_baza"]);
    return new PDO($dsn, $n["db_uporabnik"], $n["db_geslo"], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}

function db() {
    static $pdo = null;
    if ($pdo !== null) return $pdo;
    $n = nalozi_nastavitve();
    try {
        if ($n["database_url"] !== "") {
            $pdo = pdo_neon($n["database_url"]);
        } elseif (!empty($n["db_streznik"])) {
            $pdo = pdo_mysql($n);
        } else {
            die("Baza ni nastavljena. Nastavi DATABASE_URL (Neon) ali config.php (MySQL).");
        }
    } catch (PDOException $e) {
        error_log("Napaka baze: " . $e->getMessage());
        die("Napaka pri povezavi z bazo. Poskusi znova čez nekaj trenutkov.");
    }
    return $pdo;
}

function je_postgres() {
    return db()->getAttribute(PDO::ATTR_DRIVER_NAME) === "pgsql";
}

// Pripravljena poizvedba z parametri. Vrne PDOStatement.
function poizvedba($sql, $parametri = []) {
    $stmt = db()->prepare($sql);
    $stmt->execute($parametri);
    return $stmt;
}
