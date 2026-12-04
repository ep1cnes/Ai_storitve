<?php
include "seja.php";

// Knjižnica: vsi odobreni prompti, z iskanjem po naslovu in besedilu
$iskanje = trim($_GET["q"] ?? "");

if ($iskanje !== "") {
    $vzorec = "%" . $iskanje . "%";
    $like = je_postgres() ? "ILIKE" : "LIKE"; // iskanje brez razlikovanja velikih in malih črk
    $prompti = poizvedba(
        "SELECT id, naslov, besedilo FROM prompti
         WHERE odobren = 1 AND (naslov $like ? OR besedilo $like ?)
         ORDER BY (naslov $like ?) DESC, naslov", [$vzorec, $vzorec, $vzorec])->fetchAll();
} else {
    $prompti = poizvedba("SELECT id, naslov, besedilo FROM prompti WHERE odobren = 1 ORDER BY naslov")->fetchAll();
}
$stevilo = count($prompti);

$naslov_strani = "Knjižnica - AI Storitev";
include "glava.php";
?>

<main class="main-content">
<div class="container">
    <header class="page-head">
        <h1 class="page-title">Knjižnica promptov</h1>
        <p class="page-lede">Vsi pregledani prompti na enem mestu. Klikni naslov za celoten prompt.</p>
    </header>

    <form class="search-bar" method="get" action="knjiznica.php">
        <input type="search" name="q" value="<?= e($iskanje) ?>" placeholder="Išči prompte (npr. lego, upscale, minecraft)" aria-label="Išči prompte">
        <button type="submit" class="submit-btn">IŠČI</button>
    </form>

    <p class="result-count">
        <?php if ($iskanje !== ""): ?>
            Rezultati za »<?= e($iskanje) ?>«: <?= $stevilo ?> &nbsp;·&nbsp; <a href="knjiznica.php">Počisti iskanje</a>
        <?php else: ?>
            Vseh promptov: <?= $stevilo ?>
        <?php endif; ?>
    </p>

<?php foreach ($prompti as $prompt): ?>
    <div class="prompt-card">
        <div class="prompt-content">
            <div class="prompt-title"><?= e($prompt["naslov"]) ?></div>
            <div class="prompt-text" id="prompt<?= $prompt["id"] ?>"><?= e($prompt["besedilo"]) ?></div>
        </div>
        <button class="copy-btn" onmouseenter="resetBtn(this)" onclick="copyText('prompt<?= $prompt["id"] ?>', this)">KOPIRAJ</button>
    </div>
<?php endforeach; ?>

<?php if ($stevilo === 0): ?>
    <p class="empty">Ni najdenih promptov.</p>
<?php endif; ?>
</div>
</main>

<?php include "noga.php"; ?>
