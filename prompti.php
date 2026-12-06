<?php
include "seja.php";

// Oddaja novega prompta -> shrani v bazo (čaka na pregled, odobren = 0)
// Oddaja zahteva prijavo in potrjen email.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    preveri_csrf();
    zahtevaj_potrditev("prompti.php#oddaj");
    $naslov   = trim((string)($_POST["promptName"] ?? ""));
    $besedilo = trim((string)($_POST["userPrompt"] ?? ""));

    if ($naslov !== "" && $besedilo !== "") {
        poizvedba("INSERT INTO prompti (naslov, besedilo, avtor_id) VALUES (?, ?, ?)",
            [mb_substr($naslov, 0, 150), mb_substr($besedilo, 0, 10000), (int)$_SESSION["uporabnik_id"]]);
    }

    // Preusmeritev, da osvežitev strani ne odda prompta še enkrat
    header("Location: prompti.php?poslano=1");
    exit;
}

// Vsi odobreni prompti z iskanjem. Izbrani (Primary v admin meniju) so na vrhu.
$iskanje = trim($_GET["q"] ?? "");
if ($iskanje !== "") {
    $vzorec = "%" . $iskanje . "%";
    $like = je_postgres() ? "ILIKE" : "LIKE"; // brez razlikovanja velikih in malih črk
    $prompti = poizvedba(
        "SELECT id, naslov, besedilo, na_prvi_strani FROM prompti
         WHERE odobren = 1 AND (naslov $like ? OR besedilo $like ?)
         ORDER BY (naslov $like ?) DESC, na_prvi_strani DESC, naslov", [$vzorec, $vzorec, $vzorec])->fetchAll();
} else {
    $prompti = poizvedba(
        "SELECT id, naslov, besedilo, na_prvi_strani FROM prompti
         WHERE odobren = 1 ORDER BY na_prvi_strani DESC, naslov")->fetchAll();
}
$stevilo = count($prompti);
$poslano = isset($_GET["poslano"]);

$naslov_strani = "Prompti - AI Storitve";
include "glava.php";
?>

<main class="main-content">
<div class="container">

    <header class="page-head">
        <h1 class="page-title">Prompti</h1>
        <p class="page-lede">Vsi pregledani prompti na enem mestu. Poišči, kopiraj, prilepi. Klikni Prikaži vse za celoten prompt.</p>
    </header>

    <div class="prompt-tools">
        <form class="search-bar" method="get" action="prompti.php" role="search">
            <input type="search" name="q" value="<?= e($iskanje) ?>" placeholder="Išči prompte (npr. lego, upscale, minecraft)" aria-label="Išči prompte">
            <button type="submit" class="submit-btn">IŠČI</button>
        </form>
        <button type="button" class="btn btn--ghost prompt-tools__add" data-odpri-oddajo aria-haspopup="dialog">+ Predlagaj prompt</button>
    </div>

    <p class="result-count">
        <?php if ($iskanje !== ""): ?>
            Rezultati za »<?= e($iskanje) ?>«: <?= $stevilo ?> &nbsp;·&nbsp; <a href="prompti.php">Počisti iskanje</a>
        <?php else: ?>
            Vseh promptov: <?= $stevilo ?>
        <?php endif; ?>
    </p>

<?php foreach ($prompti as $prompt): ?>
    <div class="prompt-card">
        <div class="prompt-content">
            <div class="prompt-title"><?= e($prompt["naslov"]) ?><?php if ($prompt["na_prvi_strani"]): ?> <span class="prompt-badge">Izbrano</span><?php endif; ?></div>
            <div class="prompt-text" id="prompt<?= (int)$prompt["id"] ?>"><?= e($prompt["besedilo"]) ?></div>
        </div>
        <button type="button" class="copy-btn" data-kopiraj="prompt<?= (int)$prompt["id"] ?>">KOPIRAJ</button>
    </div>
<?php endforeach; ?>

<?php if ($stevilo === 0): ?>
    <p class="empty">Ni najdenih promptov. <button type="button" class="link-btn" data-odpri-oddajo>Predlagaj svojega</button>.</p>
<?php endif; ?>
</div>
</main>

<!-- Okno za oddajo prompta: odpre ga gumb "Predlagaj prompt" ali povezava prompti.php#oddaj -->
<dialog class="oddaja" id="oddaj" aria-labelledby="oddaja-naslov">
    <button type="button" class="oddaja__zapri" data-zapri-oddajo aria-label="Zapri">&times;</button>
<?php if (je_prijavljen() && !je_potrjen()): ?>
    <div class="prompt-form oddaja__form">
        <h2 class="form-title" id="oddaja-naslov">Predlagaj prompt</h2>
        <p class="form-note">Za oddajo prompta najprej potrdi svoj email. Pošljemo ti 6-mestno kodo.</p>
        <a class="submit-btn" href="potrdi-email.php?naprej=<?= urlencode("prompti.php#oddaj") ?>">Potrdi email</a>
    </div>
<?php elseif (je_prijavljen()): ?>
    <form class="prompt-form oddaja__form" id="promptForm" method="post" action="prompti.php">
        <h2 class="form-title" id="oddaja-naslov">Predlagaj prompt</h2>
        <p class="form-note">Pregledamo ga in ga dodamo med prompte.</p>
        <?= csrf_polje() ?>

        <label for="promptName">Ime prompta</label>
        <input type="text" id="promptName" name="promptName" maxlength="150" placeholder="Ime tvojega prompta" required>

        <label for="userPrompt">Prompt</label>
        <textarea id="userPrompt" name="userPrompt" rows="6" maxlength="10000" placeholder="Napiši prompt, ki ti deluje…" required></textarea>

        <button type="submit" class="submit-btn">Pošlji v pregled</button>
    </form>
<?php else: ?>
    <div class="prompt-form oddaja__form">
        <h2 class="form-title" id="oddaja-naslov">Predlagaj prompt</h2>
        <p class="form-note">Za oddajo prompta se moraš <a href="prijava.php">prijaviti</a> ali <a href="registracija.php">registrirati</a>.</p>
    </div>
<?php endif; ?>
</dialog>

<div class="popup-overlay<?= $poslano ? " show" : "" ?>" id="popup">
    <div class="popup-box">
        <p>Prompt je poslan v pregled. Hvala!</p>
        <button type="button" class="submit-btn" id="popupClose">OK</button>
    </div>
</div>

<?php include "noga.php"; ?>
