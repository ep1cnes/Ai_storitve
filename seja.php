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
