<?php
// Predloga za nastavitve. Kopiraj to datoteko v config.php in vpiši svoje vrednosti.
// config.php je v .gitignore, zato pravi ključi in gesla nikoli ne gredo na GitHub.
//
// Glavna baza je Neon: njen naslov (DATABASE_URL) je v .env.local, ki ga ustvari `neon init`.
// Spodnji MySQL podatki so za phpMyAdmin (sinhronizacija: php sinhroniziraj.php).
// Na Renderju config.php ni: tam vpišeš Environment Variables
// DATABASE_URL, GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, GOOGLE_REDIRECT_URI,
// STRIPE_SECRET_KEY, STRIPE_WEBHOOK_SECRET, RESEND_API_KEY, RESEND_FROM, OBVESTILA_EMAIL.
return [
    // "mysql" = lokalna stran uporablja phpMyAdmin namesto Neona (za preizkus pred objavo). Prazno ali "neon" = Neon.
    "baza" => "",

    // phpMyAdmin / MySQL (XAMPP privzeto: uporabnik root brez gesla)
    "db_streznik" => "localhost",
    "db_uporabnik" => "root",
    "db_geslo" => "",
    "db_baza" => "ai_storitve",
    "db_port" => 3306,

    // Google OAuth (console.cloud.google.com -> APIs & Services -> Credentials -> OAuth client ID, Web application)
    // Authorized redirect URI: http://localhost/Ai_storitve/google.php
    // Če sta prazna, je gumb "Prijava z Google" skrit.
    "google_client_id" => "",
    "google_client_secret" => "",
    "google_redirect_uri" => "", // prazno = samodejno (…/google.php)

    // Stripe (dashboard.stripe.com -> Developers -> API keys). Za preizkus uporabi testni ključ sk_test_...
    // Prazno = naročila se shranijo kot povpraševanje, brez spletnega plačila.
    // Stikalo za plačila: false = vsa naročila so povpraševanja (Stripe na čakanju), true = plačilo s kartico
    "stripe_vklop" => false,
    "stripe_secret_key" => "",
    // Webhook (Developers -> Webhooks -> endpoint https://aistoritve.eu/stripe-webhook.php, dogodek checkout.session.completed)
    "stripe_webhook_secret" => "",

    // Resend (resend.com -> API Keys): email ob novem naročilu in tiketu
    "resend_api_key" => "",
    "resend_od" => "AI Storitve <obvestila@aistoritve.eu>", // pošiljatelj: domena mora biti potrjena v Resendu
    "obvestila_email" => "", // tvoj email, kamor pridejo obvestila
];
