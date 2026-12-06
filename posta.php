<?php
// Pošiljanje emailov prek Resend (resend.com). Ključ: resend_api_key v config.php ali RESEND_API_KEY na Renderju.
// Če ključ ali prejemnik manjka, se nič ne pošlje in stran deluje naprej.

function poslji_email($za, $zadeva, $html, $odgovor_na = "") {
    $n = nalozi_nastavitve();
    if (empty($n["resend_api_key"]) || $za === "") return false;
    if (preg_match('/\.invalid$/i', $za)) return false; // rezervirana domena (testni računi), pošta tja nikoli ne pride

    $podatki = [
        "from"    => $n["resend_od"] ?: "AI Storitve <obvestila@aistoritve.eu>",
        "to"      => [$za],
        "subject" => $zadeva,
        "html"    => $html,
    ];
    if ($odgovor_na !== "") $podatki["reply_to"] = $odgovor_na;

    $c = curl_init("https://api.resend.com/emails");
    curl_setopt_array($c, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_HTTPHEADER     => ["Authorization: Bearer " . $n["resend_api_key"], "Content-Type: application/json"],
        CURLOPT_POSTFIELDS     => json_encode($podatki),
    ]);
    $odgovor = curl_exec($c);
    $koda = curl_getinfo($c, CURLINFO_HTTP_CODE);
    curl_close($c);

    if ($koda < 200 || $koda >= 300) {
        error_log("Resend ni poslal emaila (HTTP $koda): " . substr((string)$odgovor, 0, 300));
        return false;
    }
    return true;
}

// Obvestilo skrbniku (obvestila_email). Odgovor na email gre neposredno stranki.
function obvesti_admina($zadeva, array $vrstice, $odgovor_na = "") {
    $n = nalozi_nastavitve();
    $tabela = "";
    foreach ($vrstice as $kljuc => $vrednost) {
        $tabela .= '<tr><td style="padding:6px 16px 6px 0;color:#777;vertical-align:top">' . e($kljuc) . '</td>'
                 . '<td style="padding:6px 0;white-space:pre-wrap">' . e((string)$vrednost) . '</td></tr>';
    }
    $html = '<div style="font-family:system-ui,sans-serif;font-size:15px;color:#111">'
          . '<h2 style="margin:0 0 12px">' . e($zadeva) . '</h2>'
          . '<table style="border-collapse:collapse">' . $tabela . '</table>'
          . '<p style="margin-top:20px"><a href="' . e(osnovni_url() . "/admin.php") . '">Odpri admin meni</a></p></div>';
    return poslji_email($n["obvestila_email"] ?? "", $zadeva, $html, $odgovor_na);
}

// Naslov strani (https://aistoritve.eu ali http://localhost/Ai_storitve), tudi za proxyjem na Renderju
function osnovni_url() {
    $shema = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") ? "https" : "http";
    if (($_SERVER["HTTP_X_FORWARDED_PROTO"] ?? "") === "https") $shema = "https";
    $mapa = rtrim(str_replace("\\", "/", dirname($_SERVER["SCRIPT_NAME"] ?? "/")), "/");
    return $shema . "://" . ($_SERVER["HTTP_HOST"] ?? "aistoritve.eu") . $mapa;
}
