<?php
// Usklajevanje baz: Neon (glavna, Postgres) <-> phpMyAdmin (lokalni MySQL).
// Zaganjaj samo v terminalu, v mapi projekta:
//
//   G:\XAMPP\php\php.exe sinhroniziraj.php            Neon -> phpMyAdmin (običajno)
//   G:\XAMPP\php\php.exe sinhroniziraj.php v-neon     phpMyAdmin -> Neon (samo ob prvem prenosu)
//   G:\XAMPP\php\php.exe sinhroniziraj.php shema      ustvari tabele v Neonu (baza-neon.sql)
//   G:\XAMPP\php\php.exe sinhroniziraj.php storitve-v-neon   storitve in cene phpMyAdmin -> Neon
//                                                      (uporabnikov in promptov ne spremeni)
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

// Kopira tabele z istimi id-ji: v cilju najprej izbriše (v obratnem vrstnem redu), nato vstavi.
// $neobvezne: tabele, ki jih v izvoru morda še ni (takrat jih preskoči in v cilju ne spremeni).
function kopiraj(PDO $iz, PDO $v, array $tabele, array $neobvezne = []) {
    $pg = $v->getAttribute(PDO::ATTR_DRIVER_NAME) === "pgsql";
    $podatki = [];
    foreach ($tabele as $t => $stolpci) {
        try {
            $podatki[$t] = $iz->query("SELECT $stolpci FROM $t ORDER BY id")->fetchAll();
        } catch (PDOException $e) {
            if (!in_array($t, $neobvezne, true)) throw $e;
        }
    }

    $v->beginTransaction();
    try {
        foreach (array_reverse(array_keys($podatki)) as $t) $v->exec("DELETE FROM $t");
        foreach ($podatki as $t => $vrstice) {
            $stolpci = $tabele[$t];
            $mesta = implode(", ", array_fill(0, count(explode(",", $stolpci)), "?"));
            $s = $v->prepare("INSERT INTO $t ($stolpci) VALUES ($mesta)");
            foreach ($vrstice as $vrstica) $s->execute(array_values($vrstica));
        }
        $v->commit();
    } catch (Throwable $e) {
        $v->rollBack();
        throw $e;
    }

    // naslednji novi id mora biti za zadnjim prenesenim
    foreach (array_keys($podatki) as $t) {
        if ($pg) {
            $v->exec("SELECT setval(pg_get_serial_sequence('$t', 'id'), COALESCE((SELECT MAX(id) FROM $t), 0) + 1, false)");
        } else {
            $naslednji = (int)$v->query("SELECT COALESCE(MAX(id), 0) + 1 FROM $t")->fetchColumn();
            $v->exec("ALTER TABLE $t AUTO_INCREMENT = $naslednji");
        }
    }
    return array_map("count", $podatki);
}

// Storitve in cene. Uporabnikov, promptov, naročil in tiketov ne spremeni.
function prenesi_storitve(PDO $iz, PDO $v) {
    return kopiraj($iz, $v, [
        "storitve_kategorije" => "id, kljuc, naslov, kratko, opis, vrstni_red",
        "storitve"            => "id, kategorija_id, ime, opis, opomba, vrstni_red",
        "storitve_paketi"     => "id, storitev_id, kolicina, cena, cena_centi, mesecno, enota, priporocen, vrstni_red",
    ]);
}

// Uporabniki, prompti ter (če že obstajajo v izvoru) naročila in tiketi
function prenesi(PDO $iz, PDO $v) {
    return kopiraj($iz, $v, [
        "uporabniki" => "id, ime, email, geslo, vloga, ustvarjen, email_potrjen",
        "prompti"    => "id, naslov, besedilo, odobren, na_prvi_strani, avtor_id, ustvarjen",
        "narocila"   => "id, paket_id, storitev, paket, cena, cena_centi, mesecno, uporabnik_id, ime, email, opis, status, stripe_seja, ustvarjeno, izbrisano",
        "tiketi"     => "id, uporabnik_id, ime, email, zadeva, sporocilo, status, ustvarjen",
    ], ["narocila", "tiketi"]);
}

function povzetek(array $st) {
    $imena = ["uporabniki" => "uporabnikov", "prompti" => "promptov", "narocila" => "naročil", "tiketi" => "tiketov",
              "storitve_kategorije" => "kategorij", "storitve" => "storitev", "storitve_paketi" => "paketov"];
    $deli = [];
    foreach ($st as $t => $n) $deli[] = $n . " " . ($imena[$t] ?? $t);
    return implode(", ", $deli);
}

try {
    if ($ukaz === "shema") {
        shema($neon);
        echo "Tabele v Neonu so pripravljene.
";
    } elseif ($ukaz === "v-neon") {
        shema($neon);
        echo "phpMyAdmin -> Neon: " . povzetek(prenesi($mysql, $neon)) . ".
";
    } elseif ($ukaz === "storitve-v-neon") {
        shema($neon);
        echo "phpMyAdmin -> Neon: " . povzetek(prenesi_storitve($mysql, $neon)) . ".
";
    } elseif ($ukaz === "iz-neona") {
        echo "Neon -> phpMyAdmin: " . povzetek(prenesi($neon, $mysql)) . ".
";
    } else {
        echo "Neznan ukaz. Uporabi: (nič), v-neon, shema ali storitve-v-neon.
";
    }
} catch (Throwable $e) {
    fwrite(STDERR, "Napaka: " . $e->getMessage() . "
");
    exit(1);
}
