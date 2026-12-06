<?php
// Podpora: obiskovalec odda tiket. Shrani se v bazo (viden v admin meniju), skrbnik dobi email.
include "seja.php";
require_once __DIR__ . "/posta.php";

$napake = [];
$ime    = trim($_POST["ime"] ?? ($_SESSION["ime"] ?? ""));
$email  = trim($_POST["email"] ?? "");
$zadeva = trim($_POST["zadeva"] ?? "");
$sporocilo = trim($_POST["sporocilo"] ?? "");
if ($email === "" && je_prijavljen()) {
    $email = (string)poizvedba("SELECT email FROM uporabniki WHERE id = ?", [(int)$_SESSION["uporabnik_id"]])->fetchColumn();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    preveri_csrf();
    if (($_POST["spletna_stran"] ?? "") !== "") exit; // past za robote (skrito polje)
    if (mb_strlen($ime) < 2) $napake[] = "Vpiši ime.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $napake[] = "Vpiši veljaven email.";
    if (mb_strlen($zadeva) < 3) $napake[] = "Vpiši zadevo.";
    if (mb_strlen($sporocilo) < 10) $napake[] = "Opiši težavo v nekaj stavkih.";
    if (!$napake && prehitro("tiket", 30)) $napake[] = "Počakaj nekaj sekund in poskusi znova.";

    if (!$napake) {
        poizvedba("INSERT INTO tiketi (uporabnik_id, ime, email, zadeva, sporocilo) VALUES (?, ?, ?, ?, ?)", [
            je_prijavljen() ? (int)$_SESSION["uporabnik_id"] : null,
            mb_substr($ime, 0, 100), mb_substr($email, 0, 255), mb_substr($zadeva, 0, 150), mb_substr($sporocilo, 0, 5000)]);
        $id = (int)db()->lastInsertId();
        obvesti_admina("Nov tiket #$id: " . mb_substr($zadeva, 0, 80), [
            "Zadeva"    => $zadeva,
            "Ime"       => $ime,
            "Email"     => $email,
            "Sporočilo" => $sporocilo,
        ], $email);
        header("Location: podpora.php?poslano=" . $id, true, 303);
        exit;
    }
}

$poslano = (int)($_GET["poslano"] ?? 0);
$naslov_strani = "Podpora - AI Storitve";
include "glava.php";
?>

<main class="main-content">
<div class="container container--form">
<?php if ($poslano): ?>
    <div class="prompt-form order-done">
        <h1 class="form-title">Tiket #<?= $poslano ?> je oddan.</h1>
        <p class="form-note">Odgovorimo ti po emailu. Če želiš kaj dodati, odgovori na naš email.</p>
        <p class="form-note"><a href="index.php">Nazaj na začetno stran</a></p>
    </div>
<?php else: ?>
    <form class="prompt-form" method="post" action="podpora.php">
        <h1 class="form-title">Podpora</h1>
        <p class="form-note form-note--top">Imaš vprašanje o naročilu, težavo s prijavo ali kaj drugega? Oddaj tiket in odgovorimo ti po emailu.</p>

        <?php foreach ($napake as $n): ?><div class="alert alert-error"><?= e($n) ?></div><?php endforeach; ?>

        <?= csrf_polje() ?>
        <div class="hp" aria-hidden="true"><label>Spletna stran <input type="text" name="spletna_stran" tabindex="-1" autocomplete="off"></label></div>

        <div class="field-row">
            <div class="field">
                <label for="ime">Ime</label>
                <input type="text" id="ime" name="ime" maxlength="100" value="<?= e($ime) ?>" required>
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" maxlength="255" value="<?= e($email) ?>" required>
            </div>
        </div>

        <label for="zadeva">Zadeva</label>
        <input type="text" id="zadeva" name="zadeva" maxlength="150" value="<?= e($zadeva) ?>" placeholder="Npr. vprašanje o naročilu #12" required>

        <label for="sporocilo">Sporočilo</label>
        <textarea id="sporocilo" name="sporocilo" rows="6" maxlength="5000" required><?= e($sporocilo) ?></textarea>

        <button type="submit" class="submit-btn">Oddaj tiket</button>
    </form>
<?php endif; ?>
</div>
</main>

<?php include "noga.php"; ?>
