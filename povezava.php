<?php
// Povezava z bazo podatkov (PDO).
// Glavna baza je Neon (Postgres): naslov je v DATABASE_URL (lokalno v .env.local, na Renderju v Environment).
// Če DATABASE_URL ni nastavljen ali je v config.php "baza" => "mysql", stran uporabi MySQL (phpMyAdmin).
// Lokalno (XAMPP) je tako mogoče preizkusiti spremembe, ne da bi se dotaknil prave baze na Neonu.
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
            "stripe_vklop"          => getenv("STRIPE_VKLOP") === "1",
            "stripe_secret_key"     => getenv("STRIPE_SECRET_KEY") ?: "",
            "stripe_webhook_secret" => getenv("STRIPE_WEBHOOK_SECRET") ?: "",
            "resend_api_key"        => getenv("RESEND_API_KEY") ?: "",
            "resend_od"             => getenv("RESEND_FROM") ?: "AI Storitve <obvestila@aistoritve.eu>",
            "obvestila_email"       => getenv("OBVESTILA_EMAIL") ?: "",
        ];
    }
    $n["database_url"] = neon_url();
    return $n;
}

// DATABASE_URL iz okolja (Render) ali iz .env.local v mapi projekta (ga zapiše `neon init`)
function neon_url() {
    $url = getenv("DATABASE_URL");
    if ($url) return pocisti_url($url);
    foreach ([__DIR__ . "/.env.local", __DIR__ . "/.env"] as $env) {
        if (!is_readable($env)) continue;
        foreach (file($env, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $vrstica) {
            if (preg_match('/^\s*DATABASE_URL\s*=\s*["\']?([^"\'\r\n]+)["\']?\s*$/', $vrstica, $m)) return $m[1];
        }
    }
    return "";
}

// Odstrani pogoste napake pri lepljenju: presledke, narekovaje, "DATABASE_URL=" ali "psql " na začetku
function pocisti_url($url) {
    $url = trim($url);
    $url = preg_replace('/^(psql\s+)?(DATABASE_URL\s*=\s*)?/i', '', $url);
    return trim($url, " 	
\"'");
}

// PDO za Neon iz naslova postgresql://uporabnik:geslo@streznik/baza?sslmode=require
function pdo_neon($url) {
    $d = parse_url($url);
    if (empty($d["host"]) || !preg_match('/^postgres(ql)?$/', $d["scheme"] ?? "")) {
        throw new PDOException("DATABASE_URL ni veljaven postgresql:// naslov");
    }
    parse_str($d["query"] ?? "", $q);
    // Starejši libpq (npr. v XAMPP) ne pošlje SNI, zato Neonu endpoint povemo sami
    $endpoint = strtok($d["host"], "."); // celo prvo ime (tudi -pooler), da se ujema s SNI na novejšem libpq
    $dsn = sprintf("pgsql:host=%s;port=%d;dbname=%s;sslmode=%s;options='endpoint=%s'",
        $d["host"], $d["port"] ?? 5432, ltrim($d["path"] ?? "/neondb", "/"), $q["sslmode"] ?? "require", $endpoint);
    return new PDO($dsn, urldecode($d["user"] ?? ""), urldecode($d["pass"] ?? ""), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        // Neonov pooler (PgBouncer): brez pripravljenih stavkov na strežniku. Sicer sprostitev starega stavka
        // tiho spodleti in prekine transakcijo. Vrednosti PDO še vedno varno ubeži.
        PDO::ATTR_EMULATE_PREPARES => true,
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
        if ($n["database_url"] !== "" && ($n["baza"] ?? "") !== "mysql") {
            $pdo = pdo_neon($n["database_url"]);
        } elseif (!empty($n["db_streznik"])) {
            $pdo = pdo_mysql($n);
        } else {
            die("Baza ni nastavljena. Nastavi DATABASE_URL (Neon) ali config.php (MySQL).");
        }
    } catch (PDOException $e) {
        error_log("Napaka baze: " . $e->getMessage());
        die("Napaka pri povezavi z bazo. Poskusi znova čez nekaj trenutkov. (koda: " . koda_napake($e->getMessage()) . ")");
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

// Kratka koda napake brez skrivnosti, da je težavo mogoče najti tudi brez logov
function koda_napake($sporocilo) {
    $vzorci = [
        "gonilnik"  => "/could not find driver/i",
        "naslov"    => "/ni veljaven|invalid|missing \"=\"|could not translate host/i",
        "geslo"     => "/password authentication failed|password/i",
        "endpoint"  => "/endpoint|SNI|project name/i",
        "ssl"       => "/ssl|channel.binding/i",
        "omrezje"   => "/timeout|timed out|could not connect|connection refused|network/i",
    ];
    foreach ($vzorci as $koda => $re) if (preg_match($re, $sporocilo)) return $koda;
    return "drugo";
}
