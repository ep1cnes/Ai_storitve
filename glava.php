<?php
// Skupna glava in meni (isti slog kot začetna stran). Pred vključitvijo nastavi $naslov_strani.
$trenutna = basename($_SERVER["PHP_SELF"]);
function zavihek($datoteka, $napis, $trenutna) {
    $aktiven = $datoteka === $trenutna ? ' aria-current="page"' : "";
    return '<a class="tabs__tab" href="' . $datoteka . '"' . $aktiven . '>' . $napis . '</a>';
}
?>
<!DOCTYPE html>
<html lang="sl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($naslov_strani ?? "AI Storitve") ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400..700&family=Geist:wght@400..600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style-v3.css">
    <script src="prompti.js"></script>
</head>
<?php
$_ozadja = ["prompti" => "hero-far", "knjiznica" => "bg-lib", "orodja" => "bg-tools", "tutorials" => "bg-tut", "admin" => "bg-users"];
$_ozadje = $_ozadja[basename($_SERVER["SCRIPT_NAME"], ".php")] ?? "bg-close";
?>
<body>
<div class="page-plate page-plate--<?= $_ozadje ?>" aria-hidden="true"><img src="landing/img/<?= $_ozadje ?>.webp" alt="" decoding="async"></div>

<header class="bar">
    <a class="bar__mark" href="index.php">AI Storitve</a>
    <nav class="tabs" aria-label="Glavni meni">
        <?= zavihek("prompti.php", "Prompti", $trenutna) ?>
        <?= zavihek("knjiznica.php", "Knjižnica", $trenutna) ?>
        <?= zavihek("orodja.php", "Orodja", $trenutna) ?>
        <?= zavihek("tutorials.php", "Tutoriali", $trenutna) ?>
        <?php if (je_prijavljen()): ?>
            <?php if (je_admin()): ?><?= str_replace('tabs__tab"', 'tabs__tab tabs__tab--m"', zavihek("admin.php", "Admin", $trenutna)) ?><?php endif; ?>
            <a class="tabs__tab tabs__tab--m" href="odjava.php">Odjava</a>
        <?php else: ?>
            <?= str_replace('tabs__tab"', 'tabs__tab tabs__tab--m"', zavihek("prijava.php", "Prijava", $trenutna)) ?>
            <?= str_replace('tabs__tab"', 'tabs__tab tabs__tab--m"', zavihek("registracija.php", "Registracija", $trenutna)) ?>
        <?php endif; ?>
    </nav>
    <div class="bar__end">
    <?php if (je_prijavljen()): ?>
        <span class="bar__user"><?= e($_SESSION["ime"]) ?><?= je_admin() ? ' <span class="badge">ADMIN</span>' : "" ?></span>
        <?php if (je_admin()): ?>
            <a class="bar__link" href="admin.php"<?= $trenutna === "admin.php" ? ' aria-current="page"' : "" ?>>Admin meni</a>
        <?php endif; ?>
        <a class="bar__link" href="odjava.php">Odjava</a>
    <?php else: ?>
        <a class="bar__link" href="prijava.php"<?= $trenutna === "prijava.php" ? ' aria-current="page"' : "" ?>>Prijava</a>
        <a class="bar__link" href="registracija.php"<?= $trenutna === "registracija.php" ? ' aria-current="page"' : "" ?>>Registracija</a>
    <?php endif; ?>
        <a class="btn btn--accent btn--sm bar__cta" href="prompti.php#oddaj">Predlagaj prompt</a>
    </div>
</header>
