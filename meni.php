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
        <?php if (!je_potrjen()): ?><a class="bar__link bar__link--potrdi" href="potrdi-email.php"<?= $tr("potrdi-email.php") ?>>Potrdi email</a><?php endif; ?>
        <?php if (je_admin()): ?><a class="bar__link" href="admin.php"<?= $tr("admin.php") ?>>Admin meni</a><?php endif; ?>
        <a class="bar__link" href="<?= e(odjava_url()) ?>">Odjava</a>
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
                        <li><a href="storitve.php#<?= e($kljuc) ?>"><span><?= e($k["naslov"]) ?></span><small>od <?= e(kategorija_od($k)) ?></small></a></li>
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
                <?php if (!je_potrjen()): ?><a class="meni__link meni__link--potrdi" href="potrdi-email.php">Potrdi email</a><?php endif; ?>
                <?php if (je_admin()): ?><a class="meni__link" href="admin.php"<?= $tr("admin.php") ?>>Admin meni</a><?php endif; ?>
                <a class="meni__link" href="<?= e(odjava_url()) ?>">Odjava</a>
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

// Spodnja vrstica (noga) v stolpcih. Ista na začetni strani in podstraneh.
function spodnja_vrstica() {
    $kategorije = storitve();
    ob_start(); ?>
<footer class="site-foot">
    <div class="site-foot__in">
        <div class="site-foot__brand">
            <a class="site-foot__mark" href="index.php">AI Storitve</a>
            <p>Slike, videi in avtomatizacija z AI ter preizkušeni prompti, orodja in tutoriali. V slovenščini.</p>
            <a class="site-foot__cta" href="storitve.php">Poglej storitve</a>
        </div>

        <nav class="site-foot__col" aria-label="Storitve">
            <h2>Storitve</h2>
            <ul>
                <?php foreach ($kategorije as $kljuc => $k): ?>
                    <li><a href="storitve.php#<?= e($kljuc) ?>"><?= e($k["naslov"]) ?></a></li>
                <?php endforeach; ?>
                <li><a href="storitve.php">Vse storitve in cene</a></li>
            </ul>
        </nav>

        <nav class="site-foot__col" aria-label="Raziskuj">
            <h2>Raziskuj</h2>
            <ul>
                <li><a href="prompti.php">Prompti</a></li>
                <li><a href="prompti.php#oddaj">Predlagaj prompt</a></li>
                <li><a href="orodja.php">Orodja</a></li>
                <li><a href="tutorials.php">Tutoriali</a></li>
            </ul>
        </nav>

        <nav class="site-foot__col" aria-label="Pomoč">
            <h2>Pomoč</h2>
            <ul>
                <li><a href="podpora.php">Podpora</a></li>
                <li><a href="mailto:info@aistoritve.eu">info@aistoritve.eu</a></li>
                <?php if (je_prijavljen()): ?>
                    <?php if (je_admin()): ?><li><a href="admin.php">Admin meni</a></li><?php endif; ?>
                    <li><a href="<?= e(odjava_url()) ?>">Odjava</a></li>
                <?php else: ?>
                    <li><a href="prijava.php">Prijava</a></li>
                    <li><a href="registracija.php">Registracija</a></li>
                <?php endif; ?>
            </ul>
        </nav>

        <nav class="site-foot__col" aria-label="Družbena omrežja">
            <h2>Sledi nam</h2>
            <ul>
                <li><a href="#">Facebook</a></li>
                <li><a href="#">Instagram</a></li>
                <li><a href="#">TikTok</a></li>
            </ul>
        </nav>
    </div>

    <div class="site-foot__bottom">
        <p>© <?= date("Y") ?> AI Storitve</p>
        <nav aria-label="Pravno">
            <a href="zasebnost.php">Politika zasebnosti</a>
            <a href="pogoji.php">Pogoji uporabe</a>
        </nav>
    </div>
</footer>
<?php
    return ob_get_clean();
}
