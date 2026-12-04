<?php
// Povezava z bazo podatkov. Nastavitve so v config.php (ni na GitHubu, predloga: config.example.php).
$nastavitve = nalozi_nastavitve();

$povezava = mysqli_connect(
    $nastavitve["db_streznik"],
    $nastavitve["db_uporabnik"],
    $nastavitve["db_geslo"],
    $nastavitve["db_baza"]
);

if (!$povezava) {
    die("Napaka pri povezavi z bazo: " . mysqli_connect_error());
}

mysqli_set_charset($povezava, "utf8mb4");

function nalozi_nastavitve() {
    static $n = null;
    if ($n === null) {
        $pot = __DIR__ . "/config.php";
        if (!is_readable($pot)) {
            die("Manjka config.php. Kopiraj config.example.php v config.php in vpiši svoje nastavitve.");
        }
        $n = require $pot;
    }
    return $n;
}
