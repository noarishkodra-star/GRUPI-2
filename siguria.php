<?php // Hap bllokun e kodit PHP

// Funksione të përbashkëta që përdoren për sigurinë e sistemit.

// Kontrollon nëse sesioni është aktiv; nëse jo, e nis atë.
if (session_status() === PHP_SESSION_NONE) session_start();

// Krijon dhe kthen token-in CSRF, i cili përdoret për të mbrojtur formularët nga kërkesat e paautorizuara.
function csrf_token(): string {
    // Kontrollon nëse token-i ekziston në sesion; nëse mungon, krijon një token të ri rastësor.
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    // Kthen token-in CSRF që ruhet në sesion.
    return $_SESSION['csrf_token'];
} // Përfundon funksionin csrf_token.

// Krijon një fushë të fshehur HTML që vendoset brenda formularëve POST për të dërguar token-in CSRF.
function csrf_fusha(): string {
    // Kthen kodin HTML të fushës së fshehur me token-in përkatës.
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
} // Përfundon funksionin csrf_fusha.

// Kontrollon nëse kërkesa POST ka një token CSRF të vlefshëm.
function csrf_kontrollo(): void {
    // Nëse kërkesa nuk është POST, funksioni përfundon pa bërë kontroll.
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;

    // Merr token-in CSRF që është dërguar nga formulari; nëse mungon, vendos vlerë të zbrazët.
    $t = $_POST['csrf_token'] ?? '';

    // Kontrollon nëse token-i është tekst dhe nëse përputhet me token-in e ruajtur në sesion.
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        // Vendos kodin HTTP 403, që tregon se kërkesa nuk lejohet.
        http_response_code(403);

        // Shfaq mesazhin e gabimit dhe ndalon ekzekutimin e mëtejshëm të programit.
        exit('Kërkesa nuk është e vlefshme. Rifresko faqen.');
    } // Përfundon kontrollin e vlefshmërisë së token-it.
} // Përfundon funksionin csrf_kontrollo.

// Merr rolin e përdoruesit nga databaza për të siguruar që përdoret roli aktual dhe jo një vlerë e vjetër nga sesioni.
function roli_aktual(mysqli $conn): string {
    // Merr ID-në e përdoruesit të kyçur nga sesioni; nëse nuk ekziston, përdor vlerën 0.
    $id = (int)($_SESSION['user_id'] ?? 0);

    // Përgatit një kërkesë SQL që merr rolin e përdoruesit sipas ID-së së tij.
    $q = $conn->prepare('SELECT roli FROM users WHERE id = ?');

    // Lidh ID-në me parametrin e kërkesës SQL si numër i plotë.
    $q->bind_param('i', $id);

    // Ekzekuton kërkesën SQL në databazë.
    $q->execute();

    // Merr të dhënat e përdoruesit nga rezultati i kërkesës në formë asociative.
    $r = $q->get_result()->fetch_assoc();

    // Mbyll kërkesën e përgatitur pasi përfundon përdorimi i saj.
    $q->close();

    // Kthen rolin pa hapësira të panevojshme dhe me shkronja të vogla.
    return strtolower(trim($r['roli'] ?? ''));
} // Përfundon funksionin roli_aktual.

// Krijon tabelën e vlerësimeve vetëm nëse ajo nuk ekziston paraprakisht në databazë.
function tabela_vleresimeve(mysqli $conn): void {
    // Ekzekuton komandën SQL për krijimin e tabelës së vlerësimeve.
    $conn->query("CREATE TABLE IF NOT EXISTS vleresimet (
        huazimi_id INT PRIMARY KEY, // ID e huazimit, e cila shërben si çelës primar i tabelës.
        user_id INT NOT NULL,       // ID e përdoruesit që ka dhënë vlerësimin.
        book_id INT NOT NULL,       // ID e librit për të cilin është dhënë vlerësimi.
        yje TINYINT NOT NULL        // Numri i yjeve që përfaqëson vlerësimin e librit.
    )");
} // Përfundon funksionin tabela_vleresimeve.
