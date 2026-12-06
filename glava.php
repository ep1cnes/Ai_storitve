<?php
require_once __DIR__ . "/meni.php";
// Skupna glava in meni (isti slog kot začetna stran). Pred vključitvijo nastavi $naslov_strani.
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
    <link rel="stylesheet" href="<?= v("style-v3.css") ?>">
    <link rel="stylesheet" href="<?= v("meni.css") ?>">
    <script src="<?= v("meni.js") ?>" defer></script>
    <script src="<?= v("prompti.js") ?>"></script>
    <script src="<?= v("obrazci.js") ?>" defer></script>
</head>
<?php
$_ozadja = ["prompti" => "hero-far", "storitve" => "bg-lib", "orodja" => "bg-tools", "tutorials" => "bg-tut", "admin" => "bg-users"];
$_ozadje = $_ozadja[basename($_SERVER["SCRIPT_NAME"], ".php")] ?? "bg-close";
?>
<body>
<div class="page-plate page-plate--<?= $_ozadje ?>" aria-hidden="true"><img src="landing/img/<?= $_ozadje ?>.webp" alt="" decoding="async"></div>

<?= zgornja_vrstica() ?>
