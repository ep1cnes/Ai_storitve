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

$stmt = mysqli_prepare($povezava, "SELECT id, ime, vloga FROM uporabniki WHERE email = ?");
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$uporabnik = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$uporabnik) {
    // Nov račun. Geslo je naključno: tak uporabnik se prijavlja z Google.
    $ime = trim($podatki["given_name"] ?? $podatki["name"] ?? "");
    if ($ime === "") $ime = strstr($email, "@", true);
    $ime = mb_substr($ime, 0, 50);
    $hash = password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT);

    $stmt = mysqli_prepare($povezava, "INSERT INTO uporabniki (ime, email, geslo) VALUES (?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "sss", $ime, $email, $hash);
    mysqli_stmt_execute($stmt);
    $uporabnik = ["id" => mysqli_insert_id($povezava), "ime" => $ime, "vloga" => "uporabnik"];
    mysqli_stmt_close($stmt);
}

session_regenerate_id(true);
$_SESSION["uporabnik_id"] = $uporabnik["id"];
$_SESSION["ime"] = $uporabnik["ime"];
$_SESSION["vloga"] = $uporabnik["vloga"];

header("Location: " . ($uporabnik["vloga"] === "admin" ? "admin.php" : "prompti.php"));
exit;
