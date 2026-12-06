<?php
// Vključi na vrh VSAKE strani: zažene sejo, nastavi varnostne glave in poveže bazo.
//
// Zaščita:
// - SQL injection: vse poizvedbe gredo prek poizvedba() s pripravljenimi stavki (vrednosti nikoli v besedilu SQL).
// - CSRF: vsak obrazec ima žeton (csrf_polje / preveri_csrf), dodatno se preveri izvor zahteve,
//   piškotek seje pa ima SameSite=Lax, zato ga brskalnik ne pošlje z obrazci z drugih strani.
// - XSS: ves izpis gre skozi e(), Content-Security-Policy dovoli samo skripte s te strani
//   (brez vrinjenih <script> in onclick), piškotek seje pa ni dostopen JavaScriptu (HttpOnly).

function je_https() {
    return (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off")
        || ($_SERVER["HTTP_X_FORWARDED_PROTO"] ?? "") === "https"; // za proxyjem (Render)
}

ini_set("session.use_strict_mode", "1");
ini_set("session.use_only_cookies", "1");
session_set_cookie_params([
    "lifetime" => 0,
    "path"     => "/",
    "secure"   => je_https(),
    "httponly" => true,
    "samesite" => "Lax",
]);
session_start();

if (!headers_sent()) {
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; "
        . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; "
        . "img-src 'self' data:; media-src 'self' blob:; connect-src 'self'; frame-src https://www.loom.com; "
        . "object-src 'none'; base-uri 'self'; form-action 'self' https://checkout.stripe.com; frame-ancestors 'none'");
    header("X-Content-Type-Options: nosniff");
    header("X-Frame-Options: DENY");
    header("Referrer-Policy: strict-origin-when-cross-origin");
    header("Permissions-Policy: camera=(), microphone=(), geolocation=()");
    if (je_https()) header("Strict-Transport-Security: max-age=31536000");
}

include __DIR__ . "/povezava.php";

// Seje od pred uvedbe potrditve emaila nimajo tega podatka: preberemo ga iz baze (enkrat na sejo)
if (isset($_SESSION["uporabnik_id"]) && !isset($_SESSION["potrjen"])) {
    $_SESSION["potrjen"] = (bool)poizvedba("SELECT email_potrjen FROM uporabniki WHERE id = ?", [(int)$_SESSION["uporabnik_id"]])->fetchColumn();
}

function je_prijavljen() {
    return isset($_SESSION["uporabnik_id"]);
}

function je_admin() {
    return isset($_SESSION["vloga"]) && $_SESSION["vloga"] === "admin";
}

// Prijavljen in s potrjenim emailom. Brez potrditve lahko uporabnik stran samo bere.
function je_potrjen() {
    return je_prijavljen() && !empty($_SESSION["potrjen"]);
}

// Po uspešni prijavi (geslo ali Google): nov id seje in nov CSRF žeton
function prijavi(array $u) {
    session_regenerate_id(true);
    $_SESSION["uporabnik_id"] = (int)$u["id"];
    $_SESSION["ime"]     = $u["ime"];
    $_SESSION["vloga"]   = $u["vloga"];
    $_SESSION["potrjen"] = !empty($u["email_potrjen"]);
    $_SESSION["csrf"]    = bin2hex(random_bytes(32));
}

// Za dejanja, ki zahtevajo prijavo IN potrjen email. $naprej: kam po potrditvi.
function zahtevaj_potrditev($naprej) {
    if (!je_prijavljen()) {
        header("Location: prijava");
        exit;
    }
    if (!je_potrjen()) {
        header("Location: potrdi-email?naprej=" . urlencode($naprej));
        exit;
    }
}

// Samo poti na tej strani (npr. prompti#oddaj ali ./#predlagaj), da preusmeritev ne more voditi drugam
function varna_pot($pot) {
    return preg_match('/^(\.\/|[a-z0-9_-]+)(\?[A-Za-z0-9_=&%.-]*)?(#[A-Za-z0-9_-]+)?$/', (string)$pot) ? $pot : "";
}

// Pravila za geslo: vsaj 8 znakov, ena številka, ena mala in ena velika črka
function geslo_napake($geslo) {
    $napake = [];
    if (mb_strlen($geslo) < 8)               $napake[] = "Geslo mora imeti vsaj 8 znakov.";
    if (strlen($geslo) > 72)                 $napake[] = "Geslo je predolgo (največ 72 znakov).";
    if (!preg_match('/\d/', $geslo))         $napake[] = "Geslo mora vsebovati vsaj eno številko.";
    if (!preg_match('/\p{Ll}/u', $geslo))    $napake[] = "Geslo mora vsebovati vsaj eno malo črko.";
    if (!preg_match('/\p{Lu}/u', $geslo))    $napake[] = "Geslo mora vsebovati vsaj eno veliko črko.";
    return $napake;
}

// Polje za geslo z gumbom (očesom), ki geslo pokaže ali skrije. $pravila: pokaži sprotni seznam pravil.
function polje_geslo($id, $autocomplete, $pravila = false, $enako = "") {
    $atr = ' minlength="8" maxlength="72" autocomplete="' . e($autocomplete) . '"';
    if ($pravila) {
        $atr .= ' pattern="(?=.*\d)(?=.*\p{Ll})(?=.*\p{Lu}).{8,}"'
              . ' title="Vsaj 8 znakov, ena številka, ena mala in ena velika črka."'
              . ' data-pravila="' . e($id) . '-pravila" aria-describedby="' . e($id) . '-pravila"';
    }
    if ($enako !== "") $atr .= ' data-enako="' . e($enako) . '"';
    $oko = '<svg class="oko-odprto" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>'
         . '<svg class="oko-zaprto" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10.6 5.1A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-2.9 3.8M6.6 6.6C3.7 8.4 2 12 2 12s3.6 7 10 7c1.9 0 3.6-.6 5-1.5"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/><path d="M3 3l18 18"/></svg>';
    $html = '<div class="geslo"><input type="password" id="' . e($id) . '" name="' . e($id) . '" required' . $atr . '>'
          . '<button type="button" class="geslo__oko" aria-controls="' . e($id) . '" aria-pressed="false" aria-label="Pokaži geslo">' . $oko . '</button></div>';
    if ($pravila) {
        $html .= '<ul class="geslo-pravila" id="' . e($id) . '-pravila">'
               . '<li data-pravilo="dolzina">Vsaj 8 znakov</li>'
               . '<li data-pravilo="stevilka">Vsaj ena številka</li>'
               . '<li data-pravilo="mala">Vsaj ena mala črka</li>'
               . '<li data-pravilo="velika">Vsaj ena velika črka</li></ul>';
    }
    return $html;
}

// Zaščita obrazcev pred CSRF napadi
if (empty($_SESSION["csrf"])) {
    $_SESSION["csrf"] = bin2hex(random_bytes(32));
}

function csrf_polje() {
    return '<input type="hidden" name="csrf" value="' . e($_SESSION["csrf"]) . '">';
}

function preveri_csrf() {
    // Zahteva mora priti s te strani: če brskalnik pošlje Origin, se mora ujemati z naslovom strani
    $izvor = $_SERVER["HTTP_ORIGIN"] ?? "";
    $s_strani = $izvor === "" || preg_replace('#^https?://#i', "", $izvor) === ($_SERVER["HTTP_HOST"] ?? "");
    if (!$s_strani || !is_string($_POST["csrf"] ?? null) || !hash_equals($_SESSION["csrf"], $_POST["csrf"])) {
        http_response_code(403);
        die("Neveljavna zahteva. Osveži stran in poskusi znova.");
    }
}

// Povezava za odjavo z žetonom, da te tuja stran ne more odjaviti
function odjava_url() {
    return "odjava?t=" . $_SESSION["csrf"];
}

function e($besedilo) {
    return htmlspecialchars((string)$besedilo, ENT_QUOTES, "UTF-8");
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
