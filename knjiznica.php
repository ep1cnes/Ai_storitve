<?php
// Knjižnica je združena s stranjo Prompti. Stare povezave (tudi z iskanjem) vodijo tja.
$q = trim($_GET["q"] ?? "");
header("Location: prompti.php" . ($q !== "" ? "?q=" . rawurlencode($q) : ""), true, 301);
exit;
