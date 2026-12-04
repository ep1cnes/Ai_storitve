<?php
// Usklajevanje baz: Neon (glavna, Postgres) <-> phpMyAdmin (lokalni MySQL).
// Zaganjaj samo v terminalu, v mapi projekta:
//
//   G:\XAMPP\php\php.exe sinhroniziraj.php            Neon -> phpMyAdmin (običajno)
//   G:\XAMPP\php\php.exe sinhroniziraj.php v-neon     phpMyAdmin -> Neon (samo ob prvem prenosu)
//   G:\XAMPP\php\php.exe sinhroniziraj.php shema      ustvari tabele v Neonu (baza-neon.sql)
//
// Ciljna baza dobi natanko iste uporabnike in prompte kot izvorna (z istimi id-ji).

if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit;
}

require __DIR__ . "/povezava.php";

$n = nalozi_nastavitve();
if ($n["database_url"] === "") exit("Manjka DATABASE_URL (.env.local).\n");
if (empty($n["db_streznik"])) exit("Manjka MySQL v config.php.\n");

$neon  = pdo_neon($n["database_url"]);
$mysql = pdo_mysql($n);
$ukaz  = $argv[1] ?? "iz-neona";

function shema($neon) {
    $sql = file_get_contents(__DIR__ . "/baza-neon.sql");
    $sql = preg_replace('/--[^\n]*/', '', $sql);
    foreach (array_filter(array_map("trim", explode(";", $sql))) as $stavek) $neon->exec($stavek);
}

function prenesi(PDO $iz, PDO $v) {
    $pg = $v->getAttribute(PDO::ATTR_DRIVER_NAME) === "pgsql";
    $uporabniki = $iz->query("SELECT id, ime, email, geslo, vloga, ustvarjen FROM uporabniki ORDER BY id")->fetchAll();
    $prompti    = $iz->query("SELECT id, naslov, besedilo, odobren, na_prvi_strani, avtor_id, ustvarjen FROM prompti ORDER BY id")->fetchAll();

    $v->beginTransaction();
    try {
        $v->exec("DELETE FROM prompti");
        $v->exec("DELETE FROM uporabniki");

        $s = $v->prepare("INSERT INTO uporabniki (id, ime, email, geslo, vloga, ustvarjen) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($uporabniki as $u) $s->execute(array_values($u));

        $s = $v->prepare("INSERT INTO prompti (id, naslov, besedilo, odobren, na_prvi_strani, avtor_id, ustvarjen) VALUES (?, ?, ?, ?, ?, ?, ?)");
        foreach ($prompti as $p) $s->execute(array_values($p));

        $v->commit();
    } catch (Throwable $e) {
        $v->rollBack();
        throw $e;
    }

    // naslednji novi id mora biti za zadnjim prenesenim
    foreach (["uporabniki", "prompti"] as $t) {
        if ($pg) {
            $v->exec("SELECT setval(pg_get_serial_sequence('$t', 'id'), COALESCE((SELECT MAX(id) FROM $t), 0) + 1, false)");
        } else {
            $naslednji = (int)$v->query("SELECT COALESCE(MAX(id), 0) + 1 FROM $t")->fetchColumn();
            $v->exec("ALTER TABLE $t AUTO_INCREMENT = $naslednji");
        }
    }
    return [count($uporabniki), count($prompti)];
}

try {
    if ($ukaz === "shema") {
        shema($neon);
        echo "Tabele v Neonu so pripravljene.\n";
    } elseif ($ukaz === "v-neon") {
        shema($neon);
        [$u, $p] = prenesi($mysql, $neon);
        echo "phpMyAdmin -> Neon: $u uporabnikov, $p promptov.\n";
    } elseif ($ukaz === "iz-neona") {
        [$u, $p] = prenesi($neon, $mysql);
        echo "Neon -> phpMyAdmin: $u uporabnikov, $p promptov.\n";
    } else {
        echo "Neznan ukaz. Uporabi: (nič), v-neon ali shema.\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, "Napaka: " . $e->getMessage() . "\n");
    exit(1);
}
