<?php
include "seja.php";

// Samo za admina s potrjenim emailom
if (!je_admin()) {
    header("Location: prijava.php");
    exit;
}
zahtevaj_potrditev("admin.php");

$sporocila = [
    "odobri"         => "Prompt je odobren (viden na strani Prompti).",
    "odobri_primary" => "Prompt je odobren in izbran (na vrhu strani Prompti).",
    "primary_on"     => "Prompt je izbran (na vrhu strani Prompti).",
    "primary_off"    => "Prompt ni več izbran (ostane med prompti).",
    "v_pregled"      => "Prompt je vrnjen v pregled.",
    "izbrisi"        => "Prompt je izbrisan.",
    "status"         => "Status naročila je posodobljen.",
    "tiket_zapri"    => "Tiket je zaprt.",
    "tiket_odpri"    => "Tiket je ponovno odprt.",
    "tiket_izbrisi"  => "Tiket je izbrisan.",
    "nar_izbrisi"    => "Naročilo je v košu. Tam ostane 30 dni.",
    "nar_obnovi"     => "Naročilo je obnovljeno.",
    "nar_trajno"     => "Naročilo je trajno izbrisano.",
];
const DNI_V_KOSU = 30;
require_once __DIR__ . "/stripe.php";
$statusi = ["caka_placilo", "placano", "povprasevanje", "v_delu", "zakljuceno", "preklicano"];
$zavihek = in_array($_GET["z"] ?? "", ["narocila", "kos", "tiketi", "prompti"], true) ? $_GET["z"] : "narocila";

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

    $tiketi_poizvedbe = [
        "tiket_zapri"   => "UPDATE tiketi SET status = 'zaprt' WHERE id = ?",
        "tiket_odpri"   => "UPDATE tiketi SET status = 'odprt' WHERE id = ?",
        "tiket_izbrisi" => "DELETE FROM tiketi WHERE id = ?",
    ];

    $nazaj = "prompti";
    if ($id > 0 && isset($poizvedbe[$akcija])) {
        poizvedba($poizvedbe[$akcija], [$id]);
    } elseif ($id > 0 && isset($tiketi_poizvedbe[$akcija])) {
        poizvedba($tiketi_poizvedbe[$akcija], [$id]);
        $nazaj = "tiketi";
    } elseif ($id > 0 && $akcija === "nar_izbrisi") {
        poizvedba("UPDATE narocila SET izbrisano = ? WHERE id = ? AND izbrisano IS NULL", [date("Y-m-d H:i:s"), $id]);
        $nazaj = "narocila";
    } elseif ($id > 0 && $akcija === "nar_obnovi") {
        poizvedba("UPDATE narocila SET izbrisano = NULL WHERE id = ?", [$id]);
        $nazaj = "kos";
    } elseif ($id > 0 && $akcija === "nar_trajno") {
        poizvedba("DELETE FROM narocila WHERE id = ? AND izbrisano IS NOT NULL", [$id]);
        $nazaj = "kos";
    } elseif ($id > 0 && $akcija === "status" && in_array($_POST["status"] ?? "", $statusi, true)) {
        poizvedba("UPDATE narocila SET status = ? WHERE id = ?", [$_POST["status"], $id]);
        $nazaj = "narocila";
    }

    header("Location: admin.php?z=" . $nazaj . "&ok=" . urlencode($akcija));
    exit;
}

$sql = "SELECT p.id, p.naslov, p.besedilo, p.na_prvi_strani, p.ustvarjen, u.ime AS avtor
        FROM prompti p LEFT JOIN uporabniki u ON u.id = p.avtor_id
        WHERE p.odobren = %d ORDER BY %s";
$cakajoci = poizvedba(sprintf($sql, 0, "p.ustvarjen"))->fetchAll();
$odobreni = poizvedba(sprintf($sql, 1, "p.na_prvi_strani DESC, p.naslov"))->fetchAll();

// Naročila in tiketi (če tabel še ni, npr. na Neonu pred prenosom, sta seznama prazna)
try {
    // naročila, ki so v košu dlje kot 30 dni, se trajno izbrišejo
    poizvedba("DELETE FROM narocila WHERE izbrisano IS NOT NULL AND izbrisano < ?", [date("Y-m-d H:i:s", time() - DNI_V_KOSU * 86400)]);
    $vsa = poizvedba("SELECT * FROM narocila ORDER BY ustvarjeno DESC, id DESC")->fetchAll();
} catch (PDOException $e) { $vsa = []; }
$narocila = array_values(array_filter($vsa, fn($n) => $n["izbrisano"] === null));
$kos      = array_values(array_filter($vsa, fn($n) => $n["izbrisano"] !== null));
try {
    $tiketi = poizvedba("SELECT * FROM tiketi ORDER BY CASE WHEN status = 'odprt' THEN 0 ELSE 1 END, ustvarjen DESC")->fetchAll();
} catch (PDOException $e) { $tiketi = []; }
$odprti_tiketi = count(array_filter($tiketi, fn($t) => $t["status"] === "odprt"));
$nova_narocila = count(array_filter($narocila, fn($n) => in_array($n["status"], ["placano", "povprasevanje"], true)));

// Gumb z akcijo (mali obrazec)
function datum($cas) {
    return date("d. m. Y H:i", strtotime($cas));
}

function gumb($id, $akcija, $napis, $razred = "", $potrdi = "") {
    $onsubmit = $potrdi ? ' data-potrdi="' . e($potrdi) . '"' : ""; // vpraša obrazci.js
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
        <p class="page-lede">Naročila, tiketi s strani Podpora in pregled oddanih promptov.</p>
    </header>

    <nav class="admin-tabs" aria-label="Admin">
        <a href="admin.php?z=narocila"<?= $zavihek === "narocila" ? ' aria-current="page"' : "" ?>>Naročila <span><?= count($narocila) ?></span></a>
        <a href="admin.php?z=kos"<?= $zavihek === "kos" ? ' aria-current="page"' : "" ?>>Koš <span><?= count($kos) ?></span></a>
        <a href="admin.php?z=tiketi"<?= $zavihek === "tiketi" ? ' aria-current="page"' : "" ?>>Tiketi <span<?= $odprti_tiketi ? ' class="is-new"' : "" ?>><?= $odprti_tiketi ?> odprtih</span></a>
        <a href="admin.php?z=prompti"<?= $zavihek === "prompti" ? ' aria-current="page"' : "" ?>>Prompti <span<?= $cakajoci ? ' class="is-new"' : "" ?>><?= count($cakajoci) ?> v pregledu</span></a>
    </nav>

    <?php if (isset($_GET["ok"], $sporocila[$_GET["ok"]])): ?>
        <div class="alert alert-ok"><?= e($sporocila[$_GET["ok"]]) ?></div>
    <?php endif; ?>

<?php if ($zavihek === "narocila"): ?>
    <?php if (!$narocila): ?><p class="empty">Ni še naročil.</p><?php endif; ?>
    <?php foreach ($narocila as $n): ?>
    <article class="admin-item">
        <header class="admin-item__head">
            <h2 class="admin-item__title">#<?= (int)$n["id"] ?> · <?= e($n["storitev"]) ?></h2>
            <span class="status status--<?= e($n["status"]) ?>"><?= e(status_narocila($n["status"])) ?></span>
        </header>
        <p class="admin-item__meta"><?= e($n["paket"]) ?> · <strong><?= e($n["cena"]) ?></strong><?= $n["mesecno"] ? " (naročnina)" : "" ?> · <?= datum($n["ustvarjeno"]) ?></p>
        <p class="admin-item__meta"><?= e($n["ime"]) ?> · <a href="mailto:<?= e($n["email"]) ?>?subject=<?= rawurlencode("Naročilo #" . $n["id"] . ": " . $n["storitev"]) ?>"><?= e($n["email"]) ?></a></p>
        <p class="admin-item__text"><?= e($n["opis"]) ?></p>
        <form class="admin-item__form" method="post" action="admin.php">
            <?= csrf_polje() ?>
            <input type="hidden" name="id" value="<?= (int)$n["id"] ?>">
            <input type="hidden" name="akcija" value="status">
            <label class="sr-only" for="status<?= (int)$n["id"] ?>">Status</label>
            <select id="status<?= (int)$n["id"] ?>" name="status">
                <?php foreach ($statusi as $st): ?><option value="<?= $st ?>"<?= $st === $n["status"] ? " selected" : "" ?>><?= e(status_narocila($st)) ?></option><?php endforeach; ?>
            </select>
            <button type="submit" class="admin-btn btn-ok">SHRANI</button>
        </form>
        <div class="admin-actions admin-actions--flat">
            <?= gumb($n["id"], "nar_izbrisi", "IZBRIŠI", "btn-danger") ?>
        </div>
    </article>
    <?php endforeach; ?>

<?php elseif ($zavihek === "kos"): ?>
    <p class="result-count">Izbrisana naročila ostanejo v košu <?= DNI_V_KOSU ?> dni, nato se samodejno trajno izbrišejo.</p>
    <?php if (!$kos): ?><p class="empty">Koš je prazen.</p><?php endif; ?>
    <?php foreach ($kos as $n):
        $ostane = max(0, DNI_V_KOSU - (int)floor((time() - strtotime($n["izbrisano"])) / 86400)); ?>
    <article class="admin-item is-closed">
        <header class="admin-item__head">
            <h2 class="admin-item__title">#<?= (int)$n["id"] ?> · <?= e($n["storitev"]) ?></h2>
            <span class="status status--preklicano">Še <?= $ostane ?> <?= $ostane === 1 ? "dan" : ($ostane === 2 ? "dneva" : ($ostane === 3 || $ostane === 4 ? "dnevi" : "dni")) ?></span>
        </header>
        <p class="admin-item__meta"><?= e($n["paket"]) ?> · <strong><?= e($n["cena"]) ?></strong> · <?= e(status_narocila($n["status"])) ?> · izbrisano <?= datum($n["izbrisano"]) ?></p>
        <p class="admin-item__meta"><?= e($n["ime"]) ?> · <?= e($n["email"]) ?></p>
        <p class="admin-item__text"><?= e($n["opis"]) ?></p>
        <div class="admin-actions">
            <?= gumb($n["id"], "nar_obnovi", "OBNOVI", "btn-ok") ?>
            <?= gumb($n["id"], "nar_trajno", "TRAJNO IZBRIŠI", "btn-danger", "Naročilo bo izbrisano za vedno. Nadaljujem?") ?>
        </div>
    </article>
    <?php endforeach; ?>

<?php elseif ($zavihek === "tiketi"): ?>
    <?php if (!$tiketi): ?><p class="empty">Ni še tiketov.</p><?php endif; ?>
    <?php foreach ($tiketi as $t): ?>
    <article class="admin-item<?= $t["status"] === "zaprt" ? " is-closed" : "" ?>">
        <header class="admin-item__head">
            <h2 class="admin-item__title">#<?= (int)$t["id"] ?> · <?= e($t["zadeva"]) ?></h2>
            <span class="status status--<?= $t["status"] === "odprt" ? "povprasevanje" : "zakljuceno" ?>"><?= $t["status"] === "odprt" ? "Odprt" : "Zaprt" ?></span>
        </header>
        <p class="admin-item__meta"><?= e($t["ime"]) ?> · <a href="mailto:<?= e($t["email"]) ?>?subject=<?= rawurlencode("Re: " . $t["zadeva"] . " (tiket #" . $t["id"] . ")") ?>"><?= e($t["email"]) ?></a> · <?= datum($t["ustvarjen"]) ?></p>
        <p class="admin-item__text"><?= e($t["sporocilo"]) ?></p>
        <div class="admin-actions">
            <?php if ($t["status"] === "odprt"): ?>
                <?= gumb($t["id"], "tiket_zapri", "ZAPRI", "btn-ok") ?>
            <?php else: ?>
                <?= gumb($t["id"], "tiket_odpri", "PONOVNO ODPRI", "btn-muted") ?>
            <?php endif; ?>
            <?= gumb($t["id"], "tiket_izbrisi", "IZBRIŠI", "btn-danger", "Res izbrišem ta tiket?") ?>
        </div>
    </article>
    <?php endforeach; ?>

<?php else: ?>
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
            <?= gumb($p["id"], "odobri", "ODOBRI", "btn-ok") ?>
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
<?php endif; ?>
</div>
</main>

<?php include "noga.php"; ?>
