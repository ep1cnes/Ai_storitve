<?php
// Naročilo storitve: obrazec -> zapis v bazo -> plačilo prek Stripe (ali povpraševanje, če cena ni fiksna).
// ?paket=ID       obrazec
// ?uspeh=ID&seja= vrnitev s Stripe po plačilu
// ?preklic=ID     vrnitev s Stripe brez plačila
include "seja.php";
require_once __DIR__ . "/storitve-podatki.php";
require_once __DIR__ . "/stripe.php";

$napake = [];
$stanje = "obrazec";

if (isset($_GET["uspeh"])) {
    $stanje = preveri_placilo((int)$_GET["uspeh"], (string)($_GET["seja"] ?? "")) ? "placano" : "preverjanje";
} elseif (isset($_GET["preklic"])) {
    $stanje = "preklic";
} elseif (isset($_GET["povprasevanje"])) {
    $stanje = "povprasevanje";
}

$paket = $stanje === "obrazec" ? najdi_paket($_GET["paket"] ?? $_POST["paket"] ?? 0) : null;
if ($stanje === "obrazec" && !$paket) {
    header("Location: storitve.php");
    exit;
}

$ime   = trim($_POST["ime"] ?? ($_SESSION["ime"] ?? ""));
$email = trim($_POST["email"] ?? "");
$opis  = trim($_POST["opis"] ?? "");
if ($email === "" && je_prijavljen()) {
    $email = (string)poizvedba("SELECT email FROM uporabniki WHERE id = ?", [(int)$_SESSION["uporabnik_id"]])->fetchColumn();
}

if ($stanje === "obrazec" && $_SERVER["REQUEST_METHOD"] === "POST") {
    preveri_csrf();
    if (($_POST["spletna_stran"] ?? "") !== "") exit; // past za robote (skrito polje)
    if (mb_strlen($ime) < 2) $napake[] = "Vpiši ime.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $napake[] = "Vpiši veljaven email.";
    if (mb_strlen($opis) < 5) $napake[] = "Na kratko opiši, kaj potrebuješ.";
    if (!$napake && prehitro("narocilo", 20)) $napake[] = "Počakaj nekaj sekund in poskusi znova.";

    if (!$napake) {
        $placljivo = $paket["cena_centi"] !== null && stripe_omogocen();
        poizvedba(
            "INSERT INTO narocila (paket_id, storitev, paket, cena, cena_centi, mesecno, uporabnik_id, ime, email, opis, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [$paket["id"], $paket["storitev"], $paket["kolicina"], $paket["cena"], $paket["cena_centi"], (int)$paket["mesecno"],
             je_prijavljen() ? (int)$_SESSION["uporabnik_id"] : null,
             mb_substr($ime, 0, 100), mb_substr($email, 0, 255), mb_substr($opis, 0, 5000),
             $placljivo ? "caka_placilo" : "povprasevanje"]);
        $nar = poizvedba("SELECT * FROM narocila WHERE id = ?", [(int)db()->lastInsertId()])->fetch();

        if ($placljivo) {
            $url = stripe_placilo($nar);
            if ($url) {
                header("Location: " . $url, true, 303);
                exit;
            }
            // Stripe ni dosegljiv: naročilo ostane kot povpraševanje, da se ne izgubi
            poizvedba("UPDATE narocila SET status = 'povprasevanje' WHERE id = ?", [$nar["id"]]);
            $nar["status"] = "povprasevanje";
        }
        obvesti_o_narocilu($nar);
        header("Location: narocilo.php?povprasevanje=1", true, 303);
        exit;
    }
}

$naslov_strani = "Naročilo - AI Storitve";
include "glava.php";
?>

<main class="main-content">
<div class="container container--form">

<?php if ($stanje === "obrazec"): ?>
    <form class="prompt-form order-form" method="post" action="narocilo.php">
        <h1 class="form-title">Naročilo</h1>
        <div class="order-sum">
            <div>
                <p class="order-sum__name"><?= e($paket["storitev"]) ?></p>
                <p class="order-sum__pkg"><?= e($paket["kolicina"]) ?><?= $paket["enota"] !== "" ? " · " . e($paket["enota"]) : "" ?></p>
            </div>
            <p class="order-sum__price"><?= e($paket["cena"]) ?></p>
        </div>

        <?php foreach ($napake as $n): ?><div class="alert alert-error"><?= e($n) ?></div><?php endforeach; ?>

        <?= csrf_polje() ?>
        <input type="hidden" name="paket" value="<?= (int)$paket["id"] ?>">
        <div class="hp" aria-hidden="true"><label>Spletna stran <input type="text" name="spletna_stran" tabindex="-1" autocomplete="off"></label></div>

        <div class="field-row">
            <div class="field">
                <label for="ime">Ime in priimek ali podjetje</label>
                <input type="text" id="ime" name="ime" maxlength="100" value="<?= e($ime) ?>" required>
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" maxlength="255" value="<?= e($email) ?>" required>
            </div>
        </div>

        <label for="opis">Kaj potrebuješ?</label>
        <textarea id="opis" name="opis" rows="5" maxlength="5000" placeholder="Opiši izdelek, slog, namen ali povezavo do primera. Slike nam lahko pošlješ kasneje po emailu." required><?= e($opis) ?></textarea>

        <?php if ($paket["cena_centi"] !== null && stripe_omogocen()): ?>
            <button type="submit" class="submit-btn">Na plačilo · <?= e($paket["cena"]) ?></button>
            <p class="form-note">Plačaš varno s kartico prek Stripe<?= $paket["mesecno"] ? ". Naročnino lahko kadar koli prekličeš" : "" ?>.</p>
        <?php else: ?>
            <button type="submit" class="submit-btn">Pošlji povpraševanje</button>
            <p class="form-note"><?= $paket["cena_centi"] === null ? "Cena je odvisna od obsega. Pošljemo ti ponudbo po emailu." : "Odgovorimo ti po emailu s podatki za plačilo." ?></p>
        <?php endif; ?>
        <p class="form-legal">Z naročilom se strinjaš s <a href="pogoji.php">Pogoji uporabe</a> in <a href="zasebnost.php">Politiko zasebnosti</a>.</p>
    </form>

<?php else: ?>
    <div class="prompt-form order-done">
    <?php if ($stanje === "placano"): ?>
        <h1 class="form-title">Hvala, plačilo je uspelo.</h1>
        <p class="form-note">Naročilo smo prejeli in se ti oglasimo po emailu.</p>
    <?php elseif ($stanje === "preverjanje"): ?>
        <h1 class="form-title">Hvala za naročilo.</h1>
        <p class="form-note">Plačilo še preverjamo. Ko ga Stripe potrdi, se ti oglasimo po emailu.</p>
    <?php elseif ($stanje === "povprasevanje"): ?>
        <h1 class="form-title">Povpraševanje je poslano.</h1>
        <p class="form-note">Odgovorimo ti po emailu.</p>
    <?php else: ?>
        <h1 class="form-title">Plačilo je preklicano.</h1>
        <p class="form-note">Nič ni bilo zaračunano. Paket lahko izbereš znova.</p>
    <?php endif; ?>
        <p class="form-note"><a href="storitve.php">Nazaj na storitve</a></p>
    </div>
<?php endif; ?>

</div>
</main>

<?php include "noga.php"; ?>
