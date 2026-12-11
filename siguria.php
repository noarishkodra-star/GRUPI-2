<?php // fillon PHP
// Funksione të përbashkëta sigurie
if (session_status() === PHP_SESSION_NONE) session_start(); // nis sesionin nëse s'është nisur

// Krijon (një herë) dhe kthen token-in CSRF të sesionit
function csrf_token(): string { // funksioni csrf_token
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); // nëse s’ka token, krijo një të rastësishëm
    return $_SESSION['csrf_token']; // kthe token-in
} // mbyll funksionin

// Fusha e fshehur që shtohet në çdo formular POST
function csrf_fusha(): string { // funksioni csrf_fusha
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">'; // HTML-ja e fushës me token-in brenda
} // mbyll funksionin

// Ndalon kërkesat POST që s'vijnë nga formularët e faqes
function csrf_kontrollo(): void { // funksioni csrf_kontrollo
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return; // GET nuk kontrollohet
    $t = $_POST['csrf_token'] ?? ''; // token-i që erdhi me formularin
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) { // refuzo nëse mungon ose s’përputhet
        http_response_code(403); // kodi 403: e ndaluar
        exit('Kërkesa nuk është e vlefshme. Rifresko faqen.'); // shfaq arsyen dhe ndalo
    } // mbyll kushtin
} // mbyll funksionin

// Lexon rolin aktual nga databaza (jo nga sesioni, që mund të jetë i vjetër)
function roli_aktual(mysqli $conn): string { // funksioni roli_aktual
    $id = (int)($_SESSION['user_id'] ?? 0); // ID e përdoruesit të kyçur, ose 0
    $q = $conn->prepare('SELECT roli FROM users WHERE id = ?'); // kërko rolin sipas ID-së
    $q->bind_param('i', $id); // lidh ID-në si numër
    $q->execute(); // ekzekuto kërkesën
    $r = $q->get_result()->fetch_assoc(); // merr rreshtin
    $q->close(); // mbyll kërkesën
    return strtolower(trim($r['roli'] ?? '')); // kthe rolin me shkronja të vogla
} // mbyll funksionin

// Krijon tabelën e vlerësimeve nëse mungon (nuk prek tabelat ekzistuese)
function tabela_vleresimeve(mysqli $conn): void { // merr lidhjen me databazën
    $conn->query("CREATE TABLE IF NOT EXISTS vleresimet (
        huazimi_id INT PRIMARY KEY,
        user_id INT NOT NULL,
        book_id INT NOT NULL,
        yje TINYINT NOT NULL
    )");
} // mbyll funksionin
