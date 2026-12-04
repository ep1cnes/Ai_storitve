<?php
include "seja.php";

// Oddaja novega prompta -> shrani v bazo (čaka na pregled, odobren = 0)
if ($_SERVER["REQUEST_METHOD"] === "POST" && je_prijavljen()) {
    preveri_csrf();
    $naslov   = trim($_POST["promptName"] ?? "");
    $besedilo = trim($_POST["userPrompt"] ?? "");

    if ($naslov !== "" && $besedilo !== "") {
        $stmt = mysqli_prepare($povezava, "INSERT INTO prompti (naslov, besedilo, avtor_id) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssi", $naslov, $besedilo, $_SESSION["uporabnik_id"]);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    // Preusmeritev, da osvežitev strani ne odda prompta še enkrat
    header("Location: prompti.php?poslano=1");
    exit;
}

// Na tej strani so samo odobreni prompti, ki so nastavljeni kot Primary
$rezultat = mysqli_query($povezava,
    "SELECT id, naslov, besedilo FROM prompti WHERE odobren = 1 AND na_prvi_strani = 1 ORDER BY id");
$poslano = isset($_GET["poslano"]);

$naslov_strani = "Prompti - AI Storitev";
include "glava.php";
?>

<div class="container">

    <header class="page-head">
        <h1 class="page-title">Prompti</h1>
        <p class="page-lede">Izbrani prompti, ki jih največ uporabljamo. Kopiraj, prilepi, poglej rezultat. Imaš svojega? Predlagaj ga spodaj.</p>
    </header>

<?php if (je_prijavljen()): ?>
    <form class="prompt-form" id="promptForm" method="post" action="prompti.php">
        <h2 class="form-title" id="oddaj">Predlagaj prompt</h2>
        <?= csrf_polje() ?>

        <label for="promptName">Ime prompta</label>
        <input type="text" id="promptName" name="promptName" maxlength="150" placeholder="Ime tvojega prompta" required>

        <label for="userPrompt">Prompt</label>
        <textarea id="userPrompt" name="userPrompt" rows="5" placeholder="Napiši prompt, ki ti deluje…" required></textarea>

        <button type="submit" class="submit-btn">Predlagaj prompt</button>
    </form>
<?php else: ?>
    <div class="prompt-form">
        <h2 class="form-title" id="oddaj">Predlagaj prompt</h2>
        <p class="form-note">Za oddajo prompta se moraš <a href="prijava.php">prijaviti</a> ali <a href="registracija.php">registrirati</a>.</p>
    </div>
<?php endif; ?>

<?php while ($prompt = mysqli_fetch_assoc($rezultat)): ?>
    <div class="prompt-card">
        <div class="prompt-content">
            <div class="prompt-title"><?= e($prompt["naslov"]) ?></div>
            <div class="prompt-text" id="prompt<?= $prompt["id"] ?>"><?= e($prompt["besedilo"]) ?></div>
        </div>
        <button class="copy-btn" onmouseenter="resetBtn(this)" onclick="copyText('prompt<?= $prompt["id"] ?>', this)">KOPIRAJ</button>
    </div>
<?php endwhile; ?>

    <p class="form-note center">Več promptov najdeš v <a href="knjiznica.php">knjižnici</a>.</p>
</div>

<div class="popup-overlay<?= $poslano ? " show" : "" ?>" id="popup">
    <div class="popup-box">
        <p>Prompt je poslan v pregled. Hvala!</p>
        <button type="button" class="submit-btn" id="popupClose">OK</button>
    </div>
</div>

<?php include "noga.php"; ?>
