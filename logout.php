<?php // fillon PHP
if (session_status() === PHP_SESSION_NONE) session_start(); // nise sesionin nëse duhet
$_SESSION = []; // fshij të gjitha të dhënat e sesionit
if (ini_get("session.use_cookies")) { // nëse sesioni përdor cookie
    $params = session_get_cookie_params(); // merr cilësimet e cookie-t
    setcookie(session_name(), "", time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]); // skado cookie-n që shfletuesi ta fshijë
} // mbyll kushtin
// Mbyll sesionin
session_destroy(); // asgjëso sesionin
header("Location: login.php"); // kthehu te kyçja
exit; // ndalo skriptin
?> <!-- tekst ose element i faqes -->
