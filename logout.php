
<?php
// Fillon ekzekutimi i kodit PHP

// Kontrollon nëse sesioni nuk është ende aktiv
// Nëse nuk është aktiv, e nis atë
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Fshin të gjitha të dhënat e ruajtura në sesion
$_SESSION = [];

// Kontrollon nëse sesioni përdor cookie
if (ini_get("session.use_cookies")) {

    // Merr parametrat e cookie-t aktual të sesionit
    $params = session_get_cookie_params();

    // Vendos datë skadimi në të kaluarën
    // Kjo bën që shfletuesi ta fshijë cookie-n e sesionit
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

// Shkatërron sesionin aktual
session_destroy();

// Ridrejton përdoruesin te faqja e kyçjes
header("Location: login.php");

// Ndalon ekzekutimin e mëtejshëm të kodit
exit;
?>
