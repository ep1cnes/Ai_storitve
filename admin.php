<?php
include "seja.php";

// Samo za admina
if (!je_admin()) {
    header("Location: prijava.php");
    exit;
}

$sporocila = [
    "odobri"         => "Prompt je odobren (viden v knjižnici).",
    "odobri_primary" => "Prompt je odobren in nastavljen kot Primary.",
    "primary_on"     => "Prompt je nastavljen kot Primary.",
    "primary_off"    => "Prompt ni več Primary (ostane v knjižnici).",
    "v_pregled"      => "Prompt je vrnjen v pregled.",
    "izbrisi"        => "Prompt je izbrisan.",
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    preveri_csrf();
    $id = (int)($_POST["id"] ?? 0);
    $akcija = $_POST["akcija"] ?? "";

    $poizvedbe = [
        "odobri"         => "UPDATE prompti SET odobren = 1, na_prvi_strani = 0 WHERE id = ?",
        "odobri_primary" => "UPDATE prompti SET odobren = 1, na_prvi_strani = 1 WHERE id = ?",
        "primary_on"     => "UPDATE prompti SET na_prvi_strani = 1 WHERE id = ? AND odobren = 1",
        "primary_off"    => "UPDATE prompti SET na_prvi_strani = 0 WHERE id = ?",
        "v_pregled"      => "UPDATE prompti SET odobren = 0, na_prvi_strani = 0 WHERE id = ?",
        "izbrisi"        => "DELETE FROM prompti WHERE id = ?",
    ];

    if ($id > 0 && isset($poizvedbe[$akcija])) {
        $stmt = mysqli_prepare($povezava, $poizvedbe[$akcija]);
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    header("Location: admin.php?ok=" . urlencode($akcija));
    exit;
}

$sql = "SELECT p.id, p.naslov, p.besedilo, p.na_prvi_strani, p.ustvarjen, u.ime AS avtor
        FROM prompti p LEFT JOIN uporabniki u ON u.id = p.avtor_id
        WHERE p.odobren = %d ORDER BY %s";
$cakajoci = mysqli_fetch_all(mysqli_query($povezava, sprintf($sql, 0, "p.ustvarjen")), MYSQLI_ASSOC);
$odobreni = mysqli_fetch_all(mysqli_query($povezava, sprintf($sql, 1, "p.na_prvi_strani DESC, p.naslov")), MYSQLI_ASSOC);

// Gumb z akcijo (mali obrazec)
function gumb($id, $akcija, $napis, $razred = "", $potrdi = "") {
    $onsubmit = $potrdi ? ' onsubmit="return confirm(\'' . e($potrdi) . '\')"' : "";
    return '<form method="post" action="admin.php"' . $onsubmit . '>'
         . csrf_polje()
         . '<input type="hidden" name="id" value="' . (int)$id . '">'
         . '<input type="hidden" name="akcija" value="' . e($akcija) . '">'
         . '<button type="submit" class="admin-btn ' . $razred . '">' . e($napis) . '</button>'
         . '</form>';
}

function meta($p) {
    $avtor = $p["avtor"] ? e($p["avtor"]) : "neznan";
    return "Avtor: $avtor · " . date("d. m. Y H:i", strtotime($p["ustvarjen"]));
}

$naslov_strani = "Admin meni - AI Storitev";
include "glava.php";
?>

<main class="main-content">
<div class="container">
    <header class="page-head">
        <h1 class="page-title">Admin meni</h1>
        <p class="page-lede">Pregled oddanih promptov in urejanje knjižnice.</p>
    </header>

    <?php if (isset($_GET["ok"], $sporocila[$_GET["ok"]])): ?>
        <div class="alert alert-ok"><?= e($sporocila[$_GET["ok"]]) ?></div>
    <?php endif; ?>

    <h2 class="section-title">Čakajo na pregled (<?= count($cakajoci) ?>)</h2>

    <?php if (!$cakajoci): ?>
        <p class="empty">Ni promptov za pregled.</p>
    <?php endif; ?>

    <?php foreach ($cakajoci as $p): ?>
    <div class="prompt-card admin-card">
        <div class="prompt-content">
            <div class="prompt-title"><?= e($p["naslov"]) ?></div>
            <div class="prompt-meta"><?= meta($p) ?></div>
            <div class="prompt-text" id="prompt<?= $p["id"] ?>"><?= e($p["besedilo"]) ?></div>
        </div>
        <div class="admin-actions">
            <?= gumb($p["id"], "odobri_primary", "ODOBRI + PRIMARY", "btn-primary") ?>
            <?= gumb($p["id"], "odobri", "ODOBRI (samo knjižnica)", "btn-ok") ?>
            <?= gumb($p["id"], "izbrisi", "ZAVRNI", "btn-danger", "Res zavrnem in izbrišem ta prompt?") ?>
        </div>
    </div>
    <?php endforeach; ?>

    <h2 class="section-title admin-gap">Odobreni prompti (<?= count($odobreni) ?>)</h2>

    <?php foreach ($odobreni as $p): ?>
    <div class="prompt-card admin-card">
        <div class="prompt-content">
            <div class="prompt-title">
                <?= e($p["naslov"]) ?>
                <?php if ($p["na_prvi_strani"]): ?><span class="badge">PRIMARY</span><?php endif; ?>
            </div>
            <div class="prompt-meta"><?= meta($p) ?></div>
            <div class="prompt-text" id="prompt<?= $p["id"] ?>"><?= e($p["besedilo"]) ?></div>
        </div>
        <div class="admin-actions">
            <?php if ($p["na_prvi_strani"]): ?>
                <?= gumb($p["id"], "primary_off", "ODSTRANI PRIMARY", "btn-ok") ?>
            <?php else: ?>
                <?= gumb($p["id"], "primary_on", "NASTAVI PRIMARY", "btn-primary") ?>
            <?php endif; ?>
            <?= gumb($p["id"], "v_pregled", "VRNI V PREGLED", "btn-muted") ?>
            <?= gumb($p["id"], "izbrisi", "IZBRIŠI", "btn-danger", "Res izbrišem ta prompt?") ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>
</main>

<?php include "noga.php"; ?>
