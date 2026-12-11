<?php

// Kontrollon nëse sesioni nuk është aktiv dhe e fillon atë.
if (session_status() === PHP_SESSION_NONE) session_start();

// Zbraz të gjitha të dhënat e ruajtura në sesion.
// Kjo largon informacionin e përdoruesit të kyçur.
$_SESSION = [];

// Kontrollon nëse sesionet përdorin cookies.
if (ini_get("session.use_cookies")) {

    // Merr parametrat e cookie-t aktuale të sesionit.
    $params = session_get_cookie_params();

    // Fshin cookie-n e sesionit duke vendosur kohën e skadimit në të kaluarën.
    // Përdor të njëjtët parametra si cookie-ja origjinale.
    setcookie(
        session_name(),
        "",
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Shkatërron sesionin aktual dhe përfundon sesionin e përdoruesit.
session_destroy();

// Ridrejton përdoruesin te faqja e kyçjes.
header("Location: login.php");

// Ndalon ekzekutimin e mëtejshëm të kodit.
exit;

?>
