<?php // fillon kodi PHP
// Funksione të përbashkëta sigurie
if (session_status() === PHP_SESSION_NONE) session_start(); // nis sesionin nëse s'është nisur

// Krijon (një herë) dhe kthen token-in CSRF të sesionit
function csrf_token(): string { // funksioni csrf_token
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); // kontrollon kushtin
    return $_SESSION['csrf_token']; // kthen rezultatin
} // mbyll bllokun

// Fusha e fshehur që shtohet në çdo formular POST
function csrf_fusha(): string { // funksioni csrf_fusha
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">'; // kthen rezultatin
} // mbyll bllokun

// Ndalon kërkesat POST që s'vijnë nga formularët e faqes
function csrf_kontrollo(): void { // funksioni csrf_kontrollo
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return; // kontrollon kushtin
    $t = $_POST['csrf_token'] ?? ''; // vendos vlerën e t
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) { // kontrollon kushtin
        http_response_code(403); // instruksion PHP
        exit('Kërkesa nuk është e vlefshme. Rifresko faqen.'); // ndalon skriptin
    } // mbyll bllokun
} // mbyll bllokun

// Lexon rolin aktual nga databaza (jo nga sesioni, që mund të jetë i vjetër)
function roli_aktual(mysqli $conn): string { // funksioni roli_aktual
    $id = (int)($_SESSION['user_id'] ?? 0); // vendos vlerën e id
    $q = $conn->prepare('SELECT roli FROM users WHERE id = ?'); // përgatit kërkesën SQL
    $q->bind_param('i', $id); // lidh vlerat me kërkesën
    $q->execute(); // ekzekuton kërkesën
    $r = $q->get_result()->fetch_assoc(); // lexon rreshtin nga rezultati
    $q->close(); // mbyll kërkesën
    return strtolower(trim($r['roli'] ?? '')); // kthen rezultatin
} // mbyll bllokun
