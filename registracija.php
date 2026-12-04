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
    if (strlen($geslo) < 8) {
        $napake[] = "Geslo mora imeti vsaj 8 znakov.";
    }
    if ($geslo !== $geslo2) {
        $napake[] = "Gesli se ne ujemata.";
    }

    if (!$napake) {
        $stmt = mysqli_prepare($povezava, "SELECT id FROM uporabniki WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        $obstaja = mysqli_stmt_num_rows($stmt) > 0;
        mysqli_stmt_close($stmt);

        if ($obstaja) {
            $napake[] = "Račun s tem emailom že obstaja.";
        } else {
            $hash = password_hash($geslo, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($povezava, "INSERT INTO uporabniki (ime, email, geslo) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "sss", $ime, $email, $hash);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            header("Location: prijava.php?registriran=1");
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
            <input type="text" id="ime" name="ime" maxlength="50" value="<?= e($ime) ?>" required autofocus>

            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" required>

            <label for="geslo">Geslo (vsaj 8 znakov)</label>
            <input type="password" id="geslo" name="geslo" minlength="8" required>

            <label for="geslo2">Ponovi geslo</label>
            <input type="password" id="geslo2" name="geslo2" minlength="8" required>

            <button type="submit" class="submit-btn">Registracija</button>
            <p class="form-note">Že imaš račun? <a href="prijava.php">Prijavi se</a></p>
        </form>
    </div>
</main>

<?php include "noga.php"; ?>
