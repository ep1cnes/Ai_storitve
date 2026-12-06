<?php
// Plačila prek Stripe Checkout (brez knjižnice, neposredno prek API-ja).
// Ključa: stripe_secret_key in stripe_webhook_secret v config.php ali STRIPE_SECRET_KEY / STRIPE_WEBHOOK_SECRET na Renderju.
require_once __DIR__ . "/posta.php";

// Plačila so vklopljena šele, ko sta nastavljena ključ IN stikalo stripe_vklop (STRIPE_VKLOP=1 na Renderju).
// Dokler stikalo ni vklopljeno, se vsako naročilo shrani kot povpraševanje.
function stripe_omogocen() {
    $n = nalozi_nastavitve();
    return !empty($n["stripe_vklop"]) && !empty($n["stripe_secret_key"]);
}

function stripe_zahteva($metoda, $pot, array $parametri = []) {
    $kljuc = nalozi_nastavitve()["stripe_secret_key"];
    $url = "https://api.stripe.com/v1/" . $pot;
    $c = curl_init($metoda === "GET" && $parametri ? $url . "?" . http_build_query($parametri) : $url);
    curl_setopt_array($c, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_USERPWD        => $kljuc . ":",
        CURLOPT_CUSTOMREQUEST  => $metoda,
    ]);
    if ($metoda === "POST") curl_setopt($c, CURLOPT_POSTFIELDS, http_build_query($parametri));
    $odgovor = json_decode((string)curl_exec($c), true);
    $koda = curl_getinfo($c, CURLINFO_HTTP_CODE);
    curl_close($c);
    if ($koda < 200 || $koda >= 300 || !is_array($odgovor)) {
        error_log("Stripe napaka (HTTP $koda): " . ($odgovor["error"]["message"] ?? "brez odgovora"));
        return null;
    }
    return $odgovor;
}

// Ustvari Stripe Checkout za naročilo in vrne naslov plačilne strani (ali null)
function stripe_placilo(array $nar) {
    $osnova = osnovni_url();
    $postavka = [
        "price_data" => [
            "currency"     => "eur",
            "unit_amount"  => (int)$nar["cena_centi"],
            "product_data" => ["name" => $nar["storitev"] . " · " . $nar["paket"]],
        ],
        "quantity" => 1,
    ];
    if ($nar["mesecno"]) $postavka["price_data"]["recurring"] = ["interval" => "month"];

    $seja = stripe_zahteva("POST", "checkout/sessions", [
        "mode"                => $nar["mesecno"] ? "subscription" : "payment",
        "line_items"          => [$postavka],
        "customer_email"      => $nar["email"],
        "client_reference_id" => (string)$nar["id"],
        "metadata"            => ["narocilo_id" => (string)$nar["id"]],
        "locale"              => "auto",
        "success_url"         => $osnova . "/narocilo.php?uspeh=" . (int)$nar["id"] . "&seja={CHECKOUT_SESSION_ID}",
        "cancel_url"          => $osnova . "/narocilo.php?preklic=" . (int)$nar["id"],
    ]);
    if (!$seja || empty($seja["url"])) return null;

    poizvedba("UPDATE narocila SET stripe_seja = ? WHERE id = ?", [$seja["id"], $nar["id"]]);
    return $seja["url"];
}

// Označi naročilo kot plačano (samo prvič) in pošlje obvestilo. Kliče se z strani uspeha in iz webhooka.
function oznaci_placano($narocilo_id, $seja_id) {
    $s = poizvedba("UPDATE narocila SET status = 'placano' WHERE id = ? AND stripe_seja = ? AND status = 'caka_placilo'",
        [(int)$narocilo_id, $seja_id]);
    if ($s->rowCount() !== 1) return false; // že plačano ali ne obstaja
    $nar = poizvedba("SELECT * FROM narocila WHERE id = ?", [(int)$narocilo_id])->fetch();
    obvesti_o_narocilu($nar);
    return true;
}

// Preveri plačilo neposredno pri Stripe (stran uspeha, deluje tudi brez webhooka, npr. lokalno)
function preveri_placilo($narocilo_id, $seja_id) {
    if (!preg_match('/^cs_[A-Za-z0-9_]+$/', $seja_id)) return false;
    $seja = stripe_zahteva("GET", "checkout/sessions/" . $seja_id);
    if (!$seja || ($seja["client_reference_id"] ?? "") !== (string)(int)$narocilo_id) return false;
    if (($seja["payment_status"] ?? "") === "paid" || ($seja["status"] ?? "") === "complete") {
        oznaci_placano($narocilo_id, $seja_id);
        return true;
    }
    return false;
}

// Podpis webhooka (glava Stripe-Signature), po navodilih Stripe
function stripe_podpis_veljaven($vsebina, $glava, $skrivnost, $toleranca = 300) {
    $cas = null; $podpisi = [];
    foreach (explode(",", $glava) as $del) {
        [$k, $v] = array_pad(explode("=", trim($del), 2), 2, "");
        if ($k === "t") $cas = (int)$v;
        if ($k === "v1") $podpisi[] = $v;
    }
    if (!$cas || !$podpisi || abs(time() - $cas) > $toleranca) return false;
    $pricakovan = hash_hmac("sha256", $cas . "." . $vsebina, $skrivnost);
    foreach ($podpisi as $p) if (hash_equals($pricakovan, $p)) return true;
    return false;
}

function status_narocila($status) {
    return [
        "caka_placilo"  => "Čaka na plačilo",
        "placano"       => "Plačano",
        "povprasevanje" => "Povpraševanje",
        "v_delu"        => "V delu",
        "zakljuceno"    => "Zaključeno",
        "preklicano"    => "Preklicano",
    ][$status] ?? $status;
}

function obvesti_o_narocilu(array $nar) {
    $zadeva = ($nar["status"] === "placano" ? "Plačano naročilo" : "Novo povpraševanje") . " #" . $nar["id"] . ": " . $nar["storitev"];
    obvesti_admina($zadeva, [
        "Storitev" => $nar["storitev"],
        "Paket"    => $nar["paket"],
        "Cena"     => $nar["cena"],
        "Status"   => status_narocila($nar["status"]),
        "Ime"      => $nar["ime"],
        "Email"    => $nar["email"],
        "Opis"     => $nar["opis"],
    ], $nar["email"]);
}
