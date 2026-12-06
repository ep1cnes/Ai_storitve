<?php
// Vključi na vrh VSAKE strani: zažene sejo in poveže bazo
session_start();
include __DIR__ . "/povezava.php";

function je_prijavljen() {
    return isset($_SESSION["uporabnik_id"]);
}

function je_admin() {
    return isset($_SESSION["vloga"]) && $_SESSION["vloga"] === "admin";
}

// Zaščita obrazcev pred CSRF napadi
if (empty($_SESSION["csrf"])) {
    $_SESSION["csrf"] = bin2hex(random_bytes(32));
}

function csrf_polje() {
    return '<input type="hidden" name="csrf" value="' . $_SESSION["csrf"] . '">';
}

function preveri_csrf() {
    if (!isset($_POST["csrf"]) || !hash_equals($_SESSION["csrf"], $_POST["csrf"])) {
        http_response_code(403);
        die("Neveljavna zahteva. Osveži stran in poskusi znova.");
    }
}

function e($besedilo) {
    return htmlspecialchars($besedilo, ENT_QUOTES, "UTF-8");
}

// Pot do CSS/JS z različico (čas spremembe datoteke), da brskalnik po posodobitvi ne uporabi stare kopije
function v($pot) {
    $cas = @filemtime(__DIR__ . "/" . $pot);
    return $pot . ($cas ? "?v=" . $cas : "");
}

// Zaščita pred zaporednim pošiljanjem obrazcev (naročila, tiketi): največ en vnos na $sekund na sejo
function prehitro($kljuc, $sekund = 30) {
    $zadnji = $_SESSION["zadnji_" . $kljuc] ?? 0;
    if (time() - $zadnji < $sekund) return true;
    $_SESSION["zadnji_" . $kljuc] = time();
    return false;
}
