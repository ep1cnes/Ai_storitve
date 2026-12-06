<?php
// Stripe webhook: ob checkout.session.completed označi naročilo kot plačano in pošlje obvestilo.
// V Stripe: Developers -> Webhooks -> Add endpoint -> https://aistoritve.eu/stripe-webhook.php
// dogodek checkout.session.completed; Signing secret (whsec_...) vpiši kot STRIPE_WEBHOOK_SECRET.
require __DIR__ . "/povezava.php";
require_once __DIR__ . "/stripe.php";

function e($besedilo) { return htmlspecialchars($besedilo, ENT_QUOTES, "UTF-8"); }

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit;
}

$skrivnost = nalozi_nastavitve()["stripe_webhook_secret"] ?? "";
$vsebina = file_get_contents("php://input");
if ($skrivnost === "" || !stripe_podpis_veljaven($vsebina, $_SERVER["HTTP_STRIPE_SIGNATURE"] ?? "", $skrivnost)) {
    http_response_code(400);
    exit("Neveljaven podpis");
}

$dogodek = json_decode($vsebina, true);
if (($dogodek["type"] ?? "") === "checkout.session.completed") {
    $seja = $dogodek["data"]["object"] ?? [];
    $id = (int)($seja["client_reference_id"] ?? 0);
    $placano = ($seja["payment_status"] ?? "") === "paid" || ($seja["mode"] ?? "") === "subscription";
    if ($id > 0 && $placano) oznaci_placano($id, (string)($seja["id"] ?? ""));
}

http_response_code(200);
echo "ok";
