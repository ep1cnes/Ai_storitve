<?php
include "seja.php";
include "google-nastavitve.php";

if (je_prijavljen()) {
    header("Location: prompti.php");
    exit;
}

$napaka = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    preveri_csrf();
    $email = trim($_POST["email"] ?? "");
    $geslo = $_POST["geslo"] ?? "";

    $stmt = mysqli_prepare($povezava, "SELECT id, ime, geslo, vloga FROM uporabniki WHERE email = ?");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $uporabnik = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if ($uporabnik && password_verify($geslo, $uporabnik["geslo"])) {
        session_regenerate_id(true);
        $_SESSION["uporabnik_id"] = $uporabnik["id"];
        $_SESSION["ime"] = $uporabnik["ime"];
        $_SESSION["vloga"] = $uporabnik["vloga"];

        header("Location: " . ($uporabnik["vloga"] === "admin" ? "admin.php" : "prompti.php"));
        exit;
    }
    $napaka = "Napačen email ali geslo.";
}

$naslov_strani = "Prijava - AI Storitev";
include "glava.php";
?>

<main class="main-content">
    <div class="container narrow">
        <form class="prompt-form" method="post" action="prijava.php">
            <h1 class="form-title">Prijava</h1>
            <?= csrf_polje() ?>
            <?= google_gumb("Prijava z Google") ?>
            <?php if (!empty($_SESSION["google_napaka"])): ?><div class="alert alert-error"><?= e($_SESSION["google_napaka"]) ?></div><?php unset($_SESSION["google_napaka"]); endif; ?>

            <?php if ($napaka): ?><div class="alert alert-error"><?= e($napaka) ?></div><?php endif; ?>
            <?php if (isset($_GET["registriran"])): ?><div class="alert alert-ok">Registracija uspešna. Zdaj se lahko prijaviš.</div><?php endif; ?>

            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" required autofocus>

            <label for="geslo">Geslo</label>
            <input type="password" id="geslo" name="geslo" required>

            <button type="submit" class="submit-btn">Prijava</button>
            <p class="form-note">Še nimaš računa? <a href="registracija.php">Registriraj se</a></p>
        </form>
    </div>
</main>

<?php include "noga.php"; ?>
