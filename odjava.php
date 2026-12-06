<?php
// Odjava. Povezava nosi žeton seje (odjava_url), zato te tuja stran ne more odjaviti.
include "seja.php";
if (hash_equals($_SESSION["csrf"], (string)($_GET["t"] ?? ""))) {
    $_SESSION = [];
    $p = session_get_cookie_params();
    setcookie(session_name(), "", ["expires" => time() - 3600, "path" => $p["path"], "secure" => $p["secure"], "httponly" => true, "samesite" => "Lax"]);
    session_destroy();
}
header("Location: index.php");
exit;
