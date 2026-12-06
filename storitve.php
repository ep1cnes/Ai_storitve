<?php
include "seja.php";
$naslov_strani = "Storitve in cene - AI Storitve";
require_once __DIR__ . "/stripe.php";
include "glava.php";
$kategorije = storitve();
?>

<main class="main-content">
    <div class="container container--wide">
        <header class="page-head">
            <h1 class="page-title">Storitve</h1>
            <p class="page-lede">Slike, videi in avtomatizacija z AI. <?= stripe_omogocen() ? "Izberi paket, klikni Naroči in plačaj s kartico. Pri cenah z »od« ti najprej pošljemo ponudbo." : "Izberi paket in klikni Naroči. Pošlješ povpraševanje, mi pa ti odgovorimo po emailu." ?></p>
            <nav class="cat-jump" aria-label="Kategorije storitev">
                <?php foreach ($kategorije as $kljuc => $k): ?>
                    <a href="#<?= e($kljuc) ?>"><?= e($k["naslov"]) ?></a>
                <?php endforeach; ?>
            </nav>
        </header>

        <?php if (!$kategorije): ?>
            <p class="empty">Storitve bodo kmalu na voljo. Piši nam na <a href="mailto:info@aistoritve.eu">info@aistoritve.eu</a>.</p>
        <?php endif; ?>

        <?php foreach ($kategorije as $kljuc => $k): ?>
        <section class="cat" id="<?= e($kljuc) ?>" aria-labelledby="<?= e($kljuc) ?>-naslov">
            <header class="cat__head">
                <h2 class="cat__title" id="<?= e($kljuc) ?>-naslov"><?= e($k["naslov"]) ?></h2>
                <p class="cat__lede"><?= e($k["opis"]) ?></p>
            </header>

            <?php foreach ($k["storitve"] as $s): ?>
            <article class="service">
                <div class="service__info">
                    <h3 class="service__name"><?= e($s["ime"]) ?></h3>
                    <p class="service__desc"><?= e($s["opis"]) ?></p>
                    <?php if (!empty($s["opomba"])): ?><p class="service__note"><?= e($s["opomba"]) ?></p><?php endif; ?>
                </div>
                <ul class="tiers">
                    <?php foreach ($s["paketi"] as $p): ?>
                    <li class="tier<?= $p["priporocen"] ? " tier--best" : "" ?>">
                        <?php if ($p["priporocen"]): ?><span class="tier__badge">Najbolj priljubljeno</span><?php endif; ?>
                        <span class="tier__qty"><?= e($p["kolicina"]) ?></span>
                        <span class="tier__price"><?= e($p["cena"]) ?></span>
                        <span class="tier__unit"><?= $p["enota"] !== "" ? e($p["enota"]) : "&nbsp;" ?></span>
                        <a class="tier__cta" href="narocilo.php?paket=<?= (int)$p["id"] ?>">Naroči</a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </article>
            <?php endforeach; ?>
        </section>
        <?php endforeach; ?>

        <p class="cat-foot">Potrebuješ kaj, česar ni na seznamu? Piši na <a href="mailto:info@aistoritve.eu">info@aistoritve.eu</a> in pripravimo ponudbo.</p>
    </div>
</main>

<?php include "noga.php"; ?>
