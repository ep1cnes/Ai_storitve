<?php
// Nastavitve za prijavo z Google. Ključi so v config.php (v .gitignore, predloga: config.example.php).

function google_nastavitve() {
    $c = nalozi_nastavitve();
    return [
        "GOOGLE_CLIENT_ID"     => $c["google_client_id"] ?? "",
        "GOOGLE_CLIENT_SECRET" => $c["google_client_secret"] ?? "",
        "GOOGLE_REDIRECT_URI"  => $c["google_redirect_uri"] ?? "",
    ];
}

function google_omogocen() {
    $n = google_nastavitve();
    return !empty($n["GOOGLE_CLIENT_ID"]) && !empty($n["GOOGLE_CLIENT_SECRET"]);
}

function google_redirect_uri() {
    $n = google_nastavitve();
    if (!empty($n["GOOGLE_REDIRECT_URI"])) return $n["GOOGLE_REDIRECT_URI"];
    $shema = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") ? "https" : "http";
    if (($_SERVER["HTTP_X_FORWARDED_PROTO"] ?? "") === "https") $shema = "https"; // za proxyjem (Render)
    $mapa = rtrim(str_replace("\\", "/", dirname($_SERVER["SCRIPT_NAME"])), "/");
    return $shema . "://" . $_SERVER["HTTP_HOST"] . $mapa . "/google.php";
}

function google_gumb($napis) {
    if (!google_omogocen()) return "";
    return '<a class="google-btn" href="google.php">'
        . '<svg viewBox="0 0 48 48" width="18" height="18" aria-hidden="true">'
        . '<path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9.1 3.6l6.8-6.8C35.8 2.4 30.3 0 24 0 14.6 0 6.6 5.4 2.6 13.3l7.9 6.1C12.4 13.6 17.7 9.5 24 9.5z"/>'
        . '<path fill="#4285F4" d="M46.1 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.4c-.5 2.9-2.2 5.3-4.6 6.9l7.4 5.7c4.3-4 6.9-9.9 6.9-17.1z"/>'
        . '<path fill="#FBBC05" d="M10.5 28.6c-.5-1.4-.8-3-.8-4.6s.3-3.2.8-4.6l-7.9-6.1C.9 16.6 0 20.2 0 24s.9 7.4 2.6 10.7l7.9-6.1z"/>'
        . '<path fill="#34A853" d="M24 48c6.5 0 11.9-2.1 15.9-5.8l-7.4-5.7c-2.1 1.4-4.8 2.3-8.5 2.3-6.3 0-11.6-4.1-13.5-9.7l-7.9 6.1C6.6 42.6 14.6 48 24 48z"/>'
        . '</svg><span>' . e($napis) . '</span></a>'
        . '<p class="form-or"><span>ali z emailom</span></p>';
}
