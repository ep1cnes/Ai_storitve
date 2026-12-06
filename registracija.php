<?php
include "seja.php";
include "google-nastavitve.php";

if (je_prijavljen()) {
    header("Location: prompti.php");
    exit;
}

$napake = [];
$ime = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    preveri_csrf();
    $ime     = trim($_POST["ime"] ?? "");
    $email   = trim($_POST["email"] ?? "");
    $geslo   = $_POST["geslo"] ?? "";
    $geslo2  = $_POST["geslo2"] ?? "";

    if ($ime === "" || mb_strlen($ime) > 50) {
        $napake[] = "Vpiši ime (največ 50 znakov).";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $napake[] = "Vpiši veljaven email.";
    }
    $napake = array_merge($napake, geslo_napake($geslo));
    if ($geslo !== $geslo2) {
        $napake[] = "Gesli se ne ujemata.";
    }

    if (!$napake) {
        $obstaja = (bool) poizvedba("SELECT id FROM uporabniki WHERE LOWER(email) = LOWER(?)", [$email])->fetch();

        if ($obstaja) {
            $napake[] = "Račun s tem emailom že obstaja.";
        } else {
            $hash = password_hash($geslo, PASSWORD_DEFAULT);
            poizvedba("INSERT INTO uporabniki (ime, email, geslo) VALUES (?, ?, ?)", [$ime, $email, $hash]);

            // Takoj prijavljen, nato potrditev emaila (koda se pošlje sama)
            prijavi(poizvedba("SELECT id, ime, vloga, email_potrjen FROM uporabniki WHERE LOWER(email) = LOWER(?)", [$email])->fetch());
            header("Location: potrdi-email.php", true, 303);
            exit;
        }
    }
}

$naslov_strani = "Registracija - AI Storitev";
include "glava.php";
?>

<main class="main-content">
    <div class="container narrow">
        <form class="prompt-form" method="post" action="registracija.php">
            <h1 class="form-title">Registracija</h1>
            <?= csrf_polje() ?>
            <?= google_gumb("Registracija z Google") ?>

            <?php foreach ($napake as $n): ?><div class="alert alert-error"><?= e($n) ?></div><?php endforeach; ?>

            <label for="ime">Ime</label>
            <input type="text" id="ime" name="ime" maxlength="50" value="<?= e($ime) ?>" required autofocus autocomplete="name">

            <label for="email">Email</label>
            <input type="email" id="email" name="email" maxlength="255" value="<?= e($email) ?>" required autocomplete="email">
            <p class="form-hint">Na ta email ti pošljemo 6-mestno kodo za potrditev.</p>

            <label for="geslo">Geslo</label>
            <?= polje_geslo("geslo", "new-password", true) ?>

            <label for="geslo2">Ponovi geslo</label>
            <?= polje_geslo("geslo2", "new-password", false, "geslo") ?>

            <button type="submit" class="submit-btn">Registracija</button>
            <p class="form-legal">Z registracijo se strinjaš s <a href="pogoji.php">Pogoji uporabe</a> in <a href="zasebnost.php">Politiko zasebnosti</a>.</p>
            <p class="form-note">Že imaš račun? <a href="prijava.php">Prijavi se</a></p>
        </form>
    </div>
</main>

<?php include "noga.php"; ?>
