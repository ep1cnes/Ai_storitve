<?php
// Scroll landing za AI Storitve. Gradnja: scrollcraft/builds/ai-storitve/BRIEF.md
include "seja.php";
require_once __DIR__ . "/meni.php";

// Knjižnica (vrhunec strani): pravi odobreni prompti iz baze
$prompti = poizvedba(
    "SELECT id, naslov, besedilo FROM prompti WHERE odobren = 1 ORDER BY na_prvi_strani DESC, id LIMIT 5")->fetchAll();
$st_vseh = (int) poizvedba("SELECT COUNT(*) FROM prompti WHERE odobren = 1")->fetchColumn();

$prijavljen = je_prijavljen();
// Generirana ozadja (kie.ai) so neobvezna: stran deluje tudi brez njih
$far_plate = file_exists(__DIR__ . "/landing/img/hero-far.webp");

function odlomek($t, $n = 360) {
    $t = preg_replace('/\s+/u', ' ', trim($t));
    return mb_strlen($t) > $n ? mb_substr($t, 0, $n) . "…" : $t;
}

$orodja = [
    ["ChatGPT",    "chatgpt",    "Pogovor, besedilo, ideje",      "https://chatgpt.com"],
    ["Gemini",     "gemini",     "Pogovor in slike",              "https://gemini.google.com"],
    ["Lovable",    "lovable",    "Spletne aplikacije iz opisa",   "https://lovable.dev"],
    ["Higgsfield", "higgsfield", "Video in učinki",               "https://higgsfield.ai"],
    ["Weavy",      "weavy",      "Delovni tokovi za slike",       "https://www.weavy.ai/"],
    ["Kling",      "kling",      "Video iz slike ali besedila",   "https://klingai.com"],
    ["Veo",        "veo",        "Video iz besedila",             "https://deepmind.google/models/veo/"],
    ["Sora",       "sora",       "Video iz besedila",             "https://openai.com/sora"],
];

// DRAFT: osnutki zahval, napisani na željo naročnika. Pred objavo zamenjaj s pravimi sporočili članov.
// Imena so namenoma zabrisana: v DOM gre samo začetnica, preostanek je nevtralno polnilo.
$zahvale = [
    ["E", "Hvala, res ste mi pomagali."],
    ["S", "Super stran, vse najdem na enem mestu. Hvala!"],
    ["J", "Hvala za pomoč, zelo ste bili ustrežljivi."],
    ["J", "Odlično, točno to sem iskal. Hvala vam."],
    ["N", "Hvala za hiter odziv in jasna navodila."],
];
$polnila = ["lanka", "ašo", "ernej", "ure", "ika"];
?>
<!doctype html>
<html lang="sl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>AI Storitve · prompti, orodja in tutoriali</title>
<meta name="description" content="Preizkušeni prompti, izbrana AI orodja in kratki tutoriali. Predlagaj svoj prompt.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400..700&family=Geist:wght@400..600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= v("landing/scrollcraft.css") ?>">
<link rel="stylesheet" href="<?= v("landing/landing.css") ?>">
<link rel="stylesheet" href="<?= v("meni.css") ?>">
<script src="<?= v("meni.js") ?>" defer></script>
</head>
<body>

<div class="sc-grain" aria-hidden="true"></div>

<?= zgornja_vrstica() ?>

<main>

  <!-- HERO · pin + parallax planes. Calm curiosity. -->
  <section id="zacetek" class="hero" data-sc-act="pin" data-sc-span="1.3" data-sector="zacetek">
    <div data-sc-stage class="hero__stage">
      <div class="hero__far" aria-hidden="true">
        <?php if ($far_plate): ?>
          <picture>
            <source media="(max-width: 860px)" srcset="landing/img/hero-far-m.webp">
            <img src="landing/img/hero-far.webp" alt="">
          </picture>
        <?php endif; ?>
      </div>

      <figure class="print print--back" aria-hidden="true">
        <img src="landing/img/work-3-s.webp" width="560" height="695" alt="">
      </figure>

      <div class="hero__copy" data-sc-cue="0 0.8 0">
        <h1 class="hero__title">Prompti, ki delujejo. Orodja, ki jih rabiš.</h1>
        <p class="hero__sub">Preizkušeni prompti, izbrana AI orodja in kratki tutoriali. Vse na enem mestu, v slovenščini.</p>
        <div class="hero__actions">
          <a class="btn btn--accent" href="prompti.php#oddaj">Predlagaj prompt</a>
          <a class="btn btn--ghost" href="prompti.php">Poglej prompte</a>
        </div>
      </div>

      <figure class="print print--mid">
        <img src="landing/img/work-2.webp" width="1000" height="1241" alt="Visok koktajl s peno in sivko na rdečem žametu">
      </figure>

      <figure class="print print--near" aria-hidden="true">
        <img src="landing/img/work-1-s.webp" width="560" height="695" alt="">
      </figure>

      <p class="hero__credit" data-sc-cue="0.42 1 0.2 0.08">Delo za House of Magic Cocktails</p>
    </div>
  </section>

  <!-- STORITVE · flow. First thing after the hero: what we do and what it costs. -->
  <?php if (storitve()): ?>
  <section id="storitve" class="sector sector--storitve sc-section" data-sc-act="flow" data-sector="storitve">
    <div class="plate plate--storitve" aria-hidden="true"><img src="landing/img/bg-close.webp" alt="" loading="lazy" decoding="async"></div>
    <div class="sc-wrap">
      <div class="svc-head" data-sc-in>
        <h2 class="h2">Naše storitve.</h2>
        <p class="body">Slike, videi in avtomatizacija z AI. Cene so znane vnaprej, začneš lahko že z enim kosom.</p>
      </div>
      <div class="svc-grid" data-sc-in data-sc-stagger="90">
        <?php foreach (storitve() as $kljuc => $k): ?>
          <a class="svc" href="storitve.php#<?= $kljuc ?>">
            <h3 class="svc__title"><?= e($k["naslov"]) ?></h3>
            <p class="svc__desc"><?= e($k["opis"]) ?></p>
            <ul class="svc__list">
              <?php foreach ($k["storitve"] as $st): ?>
                <li><span><?= e($st["ime"]) ?></span><span class="svc__od">od <?= e(storitev_od($st)) ?></span></li>
              <?php endforeach; ?>
            </ul>
            <span class="svc__more">Cene in paketi</span>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- ORODJA · flow + bespoke orbit: the tool marks circle slowly, scroll turns the ring further. -->
  <section id="orodja" class="sector sector--orodja sc-section" data-sc-act="flow" data-sector="orodja">
    <div class="plate plate--tools" aria-hidden="true"><img src="landing/img/bg-tools.webp" alt="" loading="lazy" decoding="async"></div>
    <div class="sc-wrap orbit-sec">
      <div class="orbit-sec__copy" data-sc-in>
        <h2 class="h2">Orodja, ki jih uporabljamo vsak dan.</h2>
        <p class="body">Osem orodij za besedilo, slike in video. Za vsako veš, čemu je namenjeno.</p>
        <a class="more" href="orodja.php">Vsa orodja</a>
      </div>
      <div class="orbit" data-orbit>
        <div class="orbit__ring" aria-hidden="true"></div>
        <div class="orbit__center" aria-hidden="true">
          <p class="orbit__name" data-orbit-name><?= $orodja[0][0] ?></p>
          <p class="orbit__label" data-orbit-label><?= $orodja[0][2] ?></p>
        </div>
        <ul class="orbit__list">
          <?php foreach ($orodja as $n => $o): ?>
            <li class="orbit__item" style="--a: <?= $n * 45 ?>deg" data-name="<?= $o[0] ?>" data-label="<?= $o[2] ?>">
              <a class="orbit__mark" href="<?= $o[3] ?>" target="_blank" rel="noopener" aria-label="<?= $o[0] ?>: <?= $o[2] ?> (nov zavihek)">
                <img src="landing/img/tool-<?= $o[1] ?>.webp" alt="" loading="lazy">
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
  </section>

  <!-- TUTORIALI · flow + reveal. Ease. -->
  <section id="tutoriali" class="sector sector--tut sc-section" data-sc-act="flow" data-sector="tutoriali">
    <div class="plate plate--tut" aria-hidden="true"><img src="landing/img/bg-tut.webp" alt="" loading="lazy" decoding="async"></div>
    <div class="sc-wrap tut">
      <div class="tut__head" data-sc-in>
        <h2 class="h2">Kratko, praktično, brez nastavljanja.</h2>
        <p class="body">Posnetki naših članov. En trik na posnetek, da ga lahko preizkusiš takoj.</p>
        <a class="more" href="tutorials.php">Vsi tutoriali</a>
      </div>
      <div class="tut__list" data-sc-reveal="left" data-sc-reveal-at="0.12 0.42">
        <a class="tut__row" href="https://www.loom.com/share/788fb7984018464cbac70e3babeb598a" target="_blank" rel="noopener">
          <span class="tut__who">Milo</span><span class="tut__what">Character swap</span><span class="tut__where">Loom</span>
        </a>
        <a class="tut__row" href="https://www.instagram.com/reels/DTLVD_MDM8O/" target="_blank" rel="noopener">
          <span class="tut__who">Steven</span><span class="tut__what">Minecraft prompt</span><span class="tut__where">Instagram</span>
        </a>
        <a class="tut__row" href="https://www.instagram.com/p/DROiRUUjJG0/" target="_blank" rel="noopener">
          <span class="tut__who">Steven</span><span class="tut__what">Transition</span><span class="tut__where">Instagram</span>
        </a>
        <a class="tut__row" href="https://www.instagram.com/p/DU2wYMRiGKV/" target="_blank" rel="noopener">
          <span class="tut__who">Georgy</span><span class="tut__what">Lighting</span><span class="tut__where">Instagram</span>
        </a>
      </div>
    </div>
  </section>

  <!-- KNJIŽNICA · PEAK. flow: the shelf with every prompt and the reserved slot, revealed as it enters. -->
  <section id="knjiznica" class="sector sector--lib lib" data-sc-act="flow" data-sector="knjiznica">
    <div class="lib__stage">
      <div class="plate plate--lib" aria-hidden="true"><picture><source media="(max-width: 860px)" srcset="landing/img/bg-lib.webp" sizes="100vw"><img src="landing/img/bg-lib.webp" alt="" loading="lazy" decoding="async"></picture></div>
      <div class="lib__copy">
        <div class="lib__intro" data-sc-in>
          <h2 class="h2">Knjižnica promptov</h2>
          <p class="body">Vsak prompt je pregledan, preden pride sem. Kopiraj ga, prilepi in poglej, kaj naredi.</p>
          <a class="more" href="prompti.php">Vseh <?= $st_vseh ?> promptov</a>
        </div>
        <div class="lib__invite" data-sc-in>
          <h2 class="h2">Na polici je še eno mesto.</h2>
          <p class="body">Imaš prompt, ki ti deluje? Napiši ga v prazno kartico. Pregledamo ga in ga dodamo v knjižnico.</p>
        </div>
      </div>

      <div class="deck" data-deck data-sc-in data-sc-stagger="70">
        <?php foreach ($prompti as $i => $p): ?>
          <article class="card" data-card style="--i: <?= $i ?>">
            <div class="card__body">
              <h3 class="card__title"><?= e($p["naslov"]) ?></h3>
              <p class="card__line"><?= e(odlomek($p["besedilo"], 140)) ?></p>
            </div>
            <button type="button" class="card__copy" data-copy="<?= e($p["besedilo"]) ?>" aria-label="Kopiraj prompt <?= e($p["naslov"]) ?>">Kopiraj</button>
          </article>
        <?php endforeach; ?>

        <form class="card slot" id="predlagaj" data-slot method="post" action="prompti.php" style="--i: <?= count($prompti) ?>">
          <?= csrf_polje() ?>
          <p class="slot__status"><span class="slot__dot" aria-hidden="true"></span>Tvoje mesto · čaka na pregled</p>
          <label class="sr" for="slotName">Ime prompta</label>
          <input class="card__title slot__name" id="slotName" name="promptName" maxlength="150" placeholder="Ime tvojega prompta" required autocomplete="off">
          <label class="sr" for="slotText">Prompt</label>
          <textarea class="card__text slot__text" id="slotText" name="userPrompt" rows="5" placeholder="Napiši prompt, ki ti deluje…" required></textarea>
          <div class="slot__foot">
            <?php if ($prijavljen): ?>
              <button type="submit" class="btn btn--accent">Predlagaj prompt</button>
              <span class="slot__note">Pošlje se v pregled. Ko je odobren, je v knjižnici.</span>
            <?php else: ?>
              <a class="btn btn--accent" href="prijava.php" data-save-draft>Prijavi se in pošlji</a>
              <span class="slot__note">Osnutek ostane shranjen, ko se vrneš po prijavi.</span>
            <?php endif; ?>
          </div>
        </form>
      </div>
    </div>
  </section>

  <!-- UPORABNIKI · flow + rotating thanks. Warmth. -->
  <section id="uporabniki" class="sector sector--users sc-section" data-sc-act="flow" data-sector="uporabniki">
    <div class="plate plate--users" aria-hidden="true"><picture><source media="(max-width: 860px)" srcset="landing/img/bg-users.webp" sizes="100vw"><img src="landing/img/bg-users.webp" alt="" loading="lazy" decoding="async"></picture></div>
    <div class="sc-wrap users">
      <div class="users__head" data-sc-in>
        <h2 class="h2">Kar nam pišejo člani.</h2>
        <p class="body">Med zadovoljnimi naročniki je tudi House of Magic Cocktails. Imena članov so zabrisana, ker njihova sporočila ostanejo njihova.</p>
      </div>
      <div class="thanks" data-thanks aria-label="Zahvale članov">
        <!-- DRAFT: osnutki zahval. Zamenjaj s pravimi sporočili pred objavo. -->
        <?php foreach ($zahvale as $k => $z): ?>
          <figure class="thanks__item<?= $k === 0 ? " is-on" : "" ?>" data-thank >
            <blockquote class="thanks__quote"><p><?= e($z[1]) ?></p></blockquote>
            <figcaption class="thanks__who">
              <span class="thanks__name"><span class="thanks__init"><?= $z[0] ?></span><span class="thanks__blur" aria-hidden="true"><?= $polnila[$k] ?></span><span class="sr">., ime zabrisano</span></span>
              <span class="thanks__role">član skupnosti</span>
            </figcaption>
          </figure>
        <?php endforeach; ?>
        <div class="thanks__ctrl" aria-hidden="true">
          <span class="thanks__bars"><?php foreach ($zahvale as $k => $z): ?><i class="<?= $k === 0 ? "is-on" : "" ?>"></i><?php endforeach; ?></span>
        </div>
      </div>
    </div>
  </section>

  <!-- CLOSE · flow, everything visible at once. The switchboard: every sector one click away. -->
  <section id="naprej" class="sector sector--close" data-sc-act="flow" data-sector="naprej">
    <div class="close__stage">
      <div class="plate plate--close" aria-hidden="true"><picture><source media="(max-width: 860px)" srcset="landing/img/bg-close.webp" sizes="100vw"><img src="landing/img/bg-close.webp" alt="" loading="lazy" decoding="async"></picture></div>
      <div class="sc-wrap close">
        <h2 class="close__title">Kam naprej?</h2>
        <ul class="board">
          <li style="--k:0"><a class="board__row" href="storitve.php"><span class="board__name">Storitve</span><span class="board__what">Slike, videi in avtomatizacija z AI, s cenami</span></a></li>
          <li style="--k:1"><a class="board__row" href="prompti.php"><span class="board__name">Prompti</span><span class="board__what">Vsi prompti z iskanjem in oddaja svojega</span></a></li>
          <li style="--k:2"><a class="board__row" href="orodja.php"><span class="board__name">Orodja</span><span class="board__what">Osem orodij za besedilo, slike in video</span></a></li>
          <li style="--k:3"><a class="board__row" href="tutorials.php"><span class="board__name">Tutoriali</span><span class="board__what">Kratki posnetki naših članov</span></a></li>
        </ul>
        <div class="close__act">
          <a class="btn btn--accent" href="prompti.php#oddaj">Predlagaj prompt</a>
          <?php if (!$prijavljen): ?><a class="bar__link" href="registracija.php">Registracija</a><?php endif; ?>
          <a class="bar__link" href="#zacetek">Na začetek</a>
        </div>
        <footer class="foot">
          <span>AI Storitve</span>
          <a href="zasebnost.php">Zasebnost</a>
          <a href="pogoji.php">Pogoji uporabe</a>
          <a href="podpora.php">Podpora</a>
          <?php if ($prijavljen): ?><a href="odjava.php">Odjava</a><?php endif; ?>
          <?php if (je_admin()): ?><a href="admin.php">Admin meni</a><?php endif; ?>
        </footer>
      </div>
    </div>
  </section>

</main>

<script>
  // Reduced motion: a shorter hero hold.
  if (matchMedia('(prefers-reduced-motion: reduce)').matches) {
    var hero = document.getElementById('zacetek');
    hero.setAttribute('data-sc-span', '1.2');
  }
</script>
<script src="<?= v("landing/scrollcraft.js") ?>"></script>
<script>ScrollCraft.mount(document.body);</script>
<script src="<?= v("landing/landing.js") ?>"></script>
</body>
</html>
