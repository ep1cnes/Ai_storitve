<?php
// Predloga za nastavitve. Kopiraj to datoteko v config.php in vpiši svoje vrednosti.
// config.php je v .gitignore, zato pravi ključi in gesla nikoli ne gredo na GitHub.
return [
    // Baza (XAMPP privzeto: uporabnik root brez gesla)
    "db_streznik" => "localhost",
    "db_uporabnik" => "root",
    "db_geslo" => "",
    "db_baza" => "ai_storitve",

    // Google OAuth (console.cloud.google.com -> APIs & Services -> Credentials -> OAuth client ID, Web application)
    // Authorized redirect URI: http://localhost/Ai_storitve/google.php
    // Če sta prazna, je gumb "Prijava z Google" skrit.
    "google_client_id" => "",
    "google_client_secret" => "",
    "google_redirect_uri" => "", // prazno = samodejno (…/google.php)
];
