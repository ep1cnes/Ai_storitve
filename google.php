<?php
// Prijava / registracija z Google (OAuth 2.0, authorization code).
// Brez ?code: preusmeri na Google. S ?code: vrnitev z Googla, prijava ali nov račun.
include "seja.php";
include "google-nastavitve.php";

function google_napaka($sporocilo) {
    $_SESSION["google_napaka"] = $sporocilo;
    header("Location: prijava.php");
    exit;
}

if (!google_omogocen()) {
    google_napaka("Prijava z Google še ni nastavljena.");
}
if (je_prijavljen()) {
    header("Location: prompti.php");
    exit;
}

$n = google_nastavitve();

// 1) Začetek: pošlji uporabnika na Google
if (!isset($_GET["code"]) && !isset($_GET["error"])) {
    $_SESSION["google_state"] = bin2hex(random_bytes(16));
    $parametri = [
        "client_id"     => $n["GOOGLE_CLIENT_ID"],
        "redirect_uri"  => google_redirect_uri(),
        "response_type" => "code",
        "scope"         => "openid email profile",
        "state"         => $_SESSION["google_state"],
        "prompt"        => "select_account",
    ];
    header("Location: https://accounts.google.com/o/oauth2/v2/auth?" . http_build_query($parametri));
    exit;
}

// 2) Vrnitev z Googla
$state = $_SESSION["google_state"] ?? "";
unset($_SESSION["google_state"]);
if ($state === "" || !hash_equals($state, (string)($_GET["state"] ?? ""))) {
    google_napaka("Prijava z Google ni uspela. Poskusi znova.");
}
if (isset($_GET["error"])) {
    google_napaka("Prijava z Google je bila preklicana.");
}

$c = curl_init("https://oauth2.googleapis.com/token");
curl_setopt_array($c, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_TIMEOUT        => 15,
    CURLOPT_POSTFIELDS     => http_build_query([
        "code"          => (string)$_GET["code"],
        "client_id"     => $n["GOOGLE_CLIENT_ID"],
        "client_secret" => $n["GOOGLE_CLIENT_SECRET"],
        "redirect_uri"  => google_redirect_uri(),
        "grant_type"    => "authorization_code",
    ]),
]);
$odgovor = json_decode((string)curl_exec($c), true);
curl_close($c);

if (empty($odgovor["id_token"])) {
    google_napaka("Prijava z Google ni uspela. Poskusi znova.");
}

// id_token je prišel neposredno z Googla prek TLS, zato zadošča preverba vsebine
$deli = explode(".", $odgovor["id_token"]);
$podatki = json_decode(base64_decode(strtr($deli[1] ?? "", "-_", "+/")), true);

if (!is_array($podatki)
    || ($podatki["aud"] ?? "") !== $n["GOOGLE_CLIENT_ID"]
    || !in_array($podatki["iss"] ?? "", ["https://accounts.google.com", "accounts.google.com"], true)
    || ($podatki["exp"] ?? 0) < time()
    || empty($podatki["email"])
    || empty($podatki["email_verified"])) {
    google_napaka("Google ni potrdil emaila. Poskusi z drugim računom.");
}

$email = mb_strtolower($podatki["email"]);

$uporabnik = poizvedba("SELECT id, ime, vloga, email_potrjen FROM uporabniki WHERE LOWER(email) = LOWER(?)", [$email])->fetch();

if (!$uporabnik) {
    // Nov račun. Geslo je naključno: tak uporabnik se prijavlja z Google.
    $ime = trim($podatki["given_name"] ?? $podatki["name"] ?? "");
    if ($ime === "") $ime = strstr($email, "@", true);
    $ime = mb_substr($ime, 0, 50);
    $hash = password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT);

    poizvedba("INSERT INTO uporabniki (ime, email, geslo, email_potrjen) VALUES (?, ?, ?, 1)", [$ime, $email, $hash]);
    $uporabnik = poizvedba("SELECT id, ime, vloga, email_potrjen FROM uporabniki WHERE LOWER(email) = LOWER(?)", [$email])->fetch();
} elseif (!$uporabnik["email_potrjen"]) {
    // Google je email že preveril (email_verified), zato velja kot potrjen
    poizvedba("UPDATE uporabniki SET email_potrjen = 1, koda_hash = NULL, koda_velja = NULL WHERE id = ?", [(int)$uporabnik["id"]]);
    $uporabnik["email_potrjen"] = 1;
}

prijavi($uporabnik);

header("Location: " . ($uporabnik["vloga"] === "admin" ? "admin.php" : "prompti.php"));
exit;
