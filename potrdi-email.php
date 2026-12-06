<?php
// Potrditev emaila s 6-mestno kodo, ki jo uporabnik dobi po emailu.
// Brez potrditve lahko stran bere, za dejanja s prijavo (oddaja prompta, admin meni) mora email potrditi.
// Koda velja 15 minut, dovoljenih je 5 poskusov, nova koda se lahko pošlje enkrat na minuto.
// V bazi je samo hash kode, ne koda sama.
include "seja.php";
require_once __DIR__ . "/posta.php";

const KODA_MINUT    = 15;
const KODA_POSKUSOV = 5;
const KODA_PONOVNO  = 60; // sekund med dvema kodama

if (!je_prijavljen()) {
    header("Location: prijava.php");
    exit;
}

// Kam po potrditvi (samo poti na tej strani)
if (isset($_GET["naprej"]) && varna_pot($_GET["naprej"]) !== "") {
    $_SESSION["naprej"] = $_GET["naprej"];
}
$naprej = varna_pot($_SESSION["naprej"] ?? "") ?: (je_admin() ? "admin.php" : "prompti.php");

function uporabnik_za_potrditev() {
    return poizvedba("SELECT id, ime, email, email_potrjen, koda_hash, koda_velja, koda_poskusi, koda_poslana
                      FROM uporabniki WHERE id = ?", [(int)$_SESSION["uporabnik_id"]])->fetch();
}

// Ustvari novo kodo, shrani njen hash in jo pošlje. Vrne "" ali opis napake.
function poslji_kodo(array $u) {
    if ($u["koda_poslana"] && time() - strtotime($u["koda_poslana"]) < KODA_PONOVNO) {
        $se = KODA_PONOVNO - (time() - strtotime($u["koda_poslana"]));
        return "Novo kodo lahko pošlješ čez $se s.";
    }
    $koda = str_pad((string)random_int(0, 999999), 6, "0", STR_PAD_LEFT);
    poizvedba("UPDATE uporabniki SET koda_hash = ?, koda_velja = ?, koda_poskusi = 0, koda_poslana = ? WHERE id = ?", [
        password_hash($koda, PASSWORD_DEFAULT),
        date("Y-m-d H:i:s", time() + KODA_MINUT * 60),
        date("Y-m-d H:i:s"),
        (int)$u["id"],
    ]);
    $html = '<div style="font-family:system-ui,sans-serif;font-size:15px;color:#111;line-height:1.5">'
          . '<p>Pozdravljen/a ' . e($u["ime"]) . ',</p>'
          . '<p>tvoja koda za potrditev emaila na AI Storitve:</p>'
          . '<p style="font-size:32px;font-weight:700;letter-spacing:8px;margin:16px 0">' . $koda . '</p>'
          . '<p>Koda velja ' . KODA_MINUT . ' minut. Če se nisi registriral/a ti, to sporočilo prezri.</p></div>';
    if (!poslji_email($u["email"], "Koda za potrditev: " . $koda, $html)) {
        return "Kode nismo mogli poslati. Poskusi znova čez minuto ali nam piši na info@aistoritve.eu.";
    }
    return "";
}

$u = uporabnik_za_potrditev();
if (!$u) { // račun ne obstaja več
    $_SESSION = [];
    header("Location: prijava.php");
    exit;
}
if ($u["email_potrjen"]) $_SESSION["potrjen"] = true;

$napaka = "";
$poslana = false;

if ($_SERVER["REQUEST_METHOD"] === "POST" && !$u["email_potrjen"]) {
    preveri_csrf();
    if (($_POST["akcija"] ?? "") === "poslji") {
        $napaka = poslji_kodo($u);
        $poslana = $napaka === "";
    } else {
        $koda = preg_replace('/\D/', "", (string)($_POST["koda"] ?? ""));
        if (!$u["koda_hash"] || strtotime($u["koda_velja"]) < time()) {
            $napaka = "Koda je potekla. Pošlji novo kodo.";
        } elseif ((int)$u["koda_poskusi"] >= KODA_POSKUSOV) {
            $napaka = "Preveč napačnih poskusov. Pošlji novo kodo.";
        } elseif (strlen($koda) === 6 && password_verify($koda, $u["koda_hash"])) {
            poizvedba("UPDATE uporabniki SET email_potrjen = 1, koda_hash = NULL, koda_velja = NULL, koda_poskusi = 0 WHERE id = ?", [(int)$u["id"]]);
            $_SESSION["potrjen"] = true;
            header("Location: potrdi-email.php", true, 303);
            exit;
        } else {
            poizvedba("UPDATE uporabniki SET koda_poskusi = koda_poskusi + 1 WHERE id = ?", [(int)$u["id"]]);
            $ostane = KODA_POSKUSOV - (int)$u["koda_poskusi"] - 1;
            $napaka = $ostane > 0 ? "Koda ni pravilna. Preostali poskusi: $ostane." : "Koda ni pravilna. Pošlji novo kodo.";
        }
    }
} elseif (!$u["email_potrjen"] && (!$u["koda_hash"] || strtotime($u["koda_velja"]) < time())) {
    // Prvi obisk (ali je stara koda potekla): kodo pošljemo sami
    $napaka = poslji_kodo($u);
    $poslana = $napaka === "";
    if (!$poslana && str_starts_with($napaka, "Novo kodo")) $napaka = ""; // koda je bila pravkar poslana
}

$naslov_strani = "Potrdi email - AI Storitve";
include "glava.php";
?>

<main class="main-content">
<div class="container narrow">
<?php if ($u["email_potrjen"]): ?>
    <div class="prompt-form">
        <h1 class="form-title">Email je potrjen.</h1>
        <p class="form-note">Zdaj lahko oddajaš prompte in uporabljaš vse, za kar je potrebna prijava.</p>
        <a class="submit-btn" href="<?= e($naprej) ?>">Nadaljuj</a>
    </div>
    <?php unset($_SESSION["naprej"]); ?>
<?php else: ?>
    <form class="prompt-form" method="post" action="potrdi-email.php">
        <h1 class="form-title">Potrdi svoj email</h1>
        <p class="form-note form-note--top">Na <strong><?= e($u["email"]) ?></strong> smo poslali 6-mestno kodo. Vpiši jo spodaj. Koda velja <?= KODA_MINUT ?> minut.</p>

        <?php if ($napaka): ?><div class="alert alert-error"><?= e($napaka) ?></div><?php endif; ?>
        <?php if ($poslana && $_SERVER["REQUEST_METHOD"] === "POST"): ?><div class="alert alert-ok">Nova koda je poslana.</div><?php endif; ?>

        <?= csrf_polje() ?>
        <label for="koda">Koda iz emaila</label>
        <input class="koda-vnos" type="text" id="koda" name="koda" inputmode="numeric" autocomplete="one-time-code"
               maxlength="7" placeholder="000000" required autofocus>

        <button type="submit" class="submit-btn">Potrdi</button>
    </form>

    <form class="koda-ponovno" method="post" action="potrdi-email.php">
        <?= csrf_polje() ?>
        <input type="hidden" name="akcija" value="poslji">
        <p class="form-note">Ni emaila? Preveri vsiljeno pošto ali
            <button type="submit" class="link-btn">pošlji novo kodo</button>.</p>
        <p class="form-note">Strani lahko pregleduješ tudi brez potrditve. <a href="index.php">Potrdim kasneje</a></p>
    </form>
<?php endif; ?>
</div>
</main>

<?php include "noga.php"; ?>
