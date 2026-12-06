<?php
// Skupna zgornja vrstica za začetno stran in podstrani.
// Levo ob robu: gumb s tremi črticami (meni z vsemi stranmi), nato ime. Sredina: glavne strani. Desno: prijava.
require_once __DIR__ . "/storitve-podatki.php";

function zgornja_vrstica() {
    $trenutna = basename($_SERVER["SCRIPT_NAME"]);
    $kategorije = storitve();
    $tr = function ($datoteka) use ($trenutna) {
        return $datoteka === $trenutna ? ' aria-current="page"' : "";
    };
    ob_start(); ?>
<header class="bar">
    <div class="bar__start">
        <button class="burger" type="button" aria-expanded="false" aria-controls="meni" aria-label="Odpri meni">
            <span class="burger__lines" aria-hidden="true"></span>
        </button>
        <a class="bar__mark" href="index.php">AI Storitve</a>
    </div>

    <nav class="tabs" aria-label="Glavne strani">
        <a class="tabs__tab" href="storitve.php"<?= $tr("storitve.php") ?>>Storitve</a>
        <a class="tabs__tab" href="prompti.php"<?= $tr("prompti.php") ?>>Prompti</a>
        <a class="tabs__tab" href="orodja.php"<?= $tr("orodja.php") ?>>Orodja</a>
        <a class="tabs__tab" href="tutorials.php"<?= $tr("tutorials.php") ?>>Tutoriali</a>
    </nav>

    <div class="bar__end">
    <?php if (je_prijavljen()): ?>
        <span class="bar__user"><?= e($_SESSION["ime"]) ?><?= je_admin() ? ' <span class="badge">ADMIN</span>' : "" ?></span>
        <?php if (je_admin()): ?><a class="bar__link" href="admin.php"<?= $tr("admin.php") ?>>Admin meni</a><?php endif; ?>
        <a class="bar__link" href="odjava.php">Odjava</a>
    <?php else: ?>
        <a class="bar__link" href="prijava.php"<?= $tr("prijava.php") ?>>Prijava</a>
        <a class="bar__link" href="registracija.php"<?= $tr("registracija.php") ?>>Registracija</a>
    <?php endif; ?>
    </div>

    <div class="meni" id="meni" hidden>
        <nav class="meni__in" aria-label="Glavni meni">
            <details class="meni__skupina">
                <summary class="meni__link">Storitve</summary>
                <ul class="meni__pod">
                    <?php foreach ($kategorije as $kljuc => $k): ?>
                        <li><a href="storitve.php#<?= $kljuc ?>"><span><?= e($k["naslov"]) ?></span><small>od <?= e(kategorija_od($k)) ?></small></a></li>
                    <?php endforeach; ?>
                    <li><a href="storitve.php"><span>Vse storitve in cene</span></a></li>
                </ul>
            </details>
            <a class="meni__link" href="prompti.php"<?= $tr("prompti.php") ?>>Prompti</a>
            <a class="meni__link" href="orodja.php"<?= $tr("orodja.php") ?>>Orodja</a>
            <a class="meni__link" href="tutorials.php"<?= $tr("tutorials.php") ?>>Tutoriali</a>
            <a class="meni__link" href="prompti.php#oddaj">Predlagaj prompt</a>
            <a class="meni__link" href="podpora.php"<?= $tr("podpora.php") ?>>Podpora</a>
            <div class="meni__racun">
            <?php if (je_prijavljen()): ?>
                <?php if (je_admin()): ?><a class="meni__link" href="admin.php"<?= $tr("admin.php") ?>>Admin meni</a><?php endif; ?>
                <a class="meni__link" href="odjava.php">Odjava</a>
            <?php else: ?>
                <a class="meni__link" href="prijava.php"<?= $tr("prijava.php") ?>>Prijava</a>
                <a class="meni__link" href="registracija.php"<?= $tr("registracija.php") ?>>Registracija</a>
            <?php endif; ?>
            </div>
        </nav>
    </div>
</header>
<?php
    return ob_get_clean();
}
