```php
<?php
// Përfshin lidhjen me databazën
require_once "db.php";

// Kontrollon nëse sesioni është aktiv dhe e nis nëse nuk është
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Kontrollon nëse përdoruesi është i kyçur në sistem
// Nëse nuk është i kyçur, ridrejtohet te login.php
if (!isset($_SESSION["user_id"]) && !isset($_SESSION["id"])) {
    header("Location: login.php");
    exit;
}

// Merr ID-në e përdoruesit nga sesioni
$userId = $_SESSION["user_id"] ?? $_SESSION["id"];

// Merr rolin e përdoruesit nga sesioni
$role = $_SESSION["roli"] ?? $_SESSION["role"] ?? "";

// Kontrollon nëse përdoruesi është administrator
// Nëse jo, ia ndalon qasjen në këtë faqe
if ($role !== "administrator") {
    http_response_code(403);
    exit("Nuk keni leje për të hyrë në këtë faqe.");
}

// Aktivizon raportimin e gabimeve të MySQL dhe i trajton si përjashtime
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Variablat për mesazhet e suksesit dhe gabimeve
$message = "";
$error = "";

// Krijon tokenin CSRF nëse ende nuk ekziston
// Ky token ndihmon në mbrojtjen e formularëve nga kërkesat e paautorizuara
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Funksion që pastron dhe siguron tekstin para shfaqjes në HTML
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// Funksion që e ridrejton administratorin te faqja kryesore e administrimit
function redirectAdmin() {
    header("Location: admin.php");
    exit;
}

// Kontrollon nëse faqja është dërguar përmes metodës POST
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    try {

        // Kontrollon nëse tokeni CSRF është dërguar dhe është i vlefshëm
        if (
            !isset($_POST["csrf_token"]) ||
            !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
        ) {
            throw new Exception("Kërkesa nuk është e vlefshme. Rifresko faqen.");
        }

        // Merr veprimin që administratori dëshiron ta kryejë
        $action = $_POST["action"] ?? "";

        // Switch përdoret për të zgjedhur veprimin përkatës
        switch ($action) {

            // ==========================================
            // RASTI 1: SHTIMI I NJË LIBRI TË RI
            // ==========================================
            case "add_book":

                // Merr të dhënat e librit nga formulari dhe largon hapësirat e panevojshme
                $title = trim($_POST["titulli"] ?? "");
                $author = trim($_POST["autori"] ?? "");
                $category = trim($_POST["kategoria"] ?? "");

                // Kontrollon nëse sasia është numër i plotë
                $quantity = filter_var(
                    $_POST["sasia"] ?? null,
                    FILTER_VALIDATE_INT
                );

                // Kontrollon nëse fushat kryesore janë plotësuar
                if ($title === "" || $author === "" || $category === "") {
                    throw new Exception("Plotëso të gjitha fushat e librit.");
                }

                // Kontrollon nëse sasia është numër i vlefshëm dhe së paku 1
                if ($quantity === false || $quantity < 1) {
                    throw new Exception("Sasia duhet të jetë së paku 1.");
                }

                // Përgatit komandën SQL për shtimin e librit në databazë
                $stmt = $conn->prepare(
                    "INSERT INTO books (titulli, autori, kategoria, sasia)
                     VALUES (?, ?, ?, ?)"
                );

                // Lidh vlerat me parametrat e komandës SQL
                // s = string, i = integer
                $stmt->bind_param("sssi", $title, $author, $category, $quantity);

                // Ekzekuton komandën për shtimin e librit
                $stmt->execute();

                // Mbyll deklaratën SQL
                $stmt->close();

                // Ruajnë mesazhin e suksesit në sesion
                $_SESSION["admin_message"] = "Libri u shtua me sukses.";

                // Kthehet te faqja e administrimit
                redirectAdmin();


            // ==========================================
            // RASTI 2: FSHIRJA E NJË LIBRI
            // ==========================================
            case "delete_book":

                // Merr ID-në e librit dhe kontrollon nëse është numër i plotë
                $bookId = filter_var(
                    $_POST["book_id"] ?? null,
                    FILTER_VALIDATE_INT
                );

                // Kontrollon nëse ID-ja është e vlefshme
                if (!$bookId || $bookId < 1) {
                    throw new Exception("Libri i zgjedhur nuk është i vlefshëm.");
                }

                // Kontrollon nëse libri ka histori huazimesh
                $stmt = $conn->prepare(
                    "SELECT COUNT(*) AS total
                     FROM borrowings
                     WHERE book_id = ?"
                );

                // Lidh ID-në e librit me pyetjen SQL
                $stmt->bind_param("i", $bookId);

                // Ekzekuton kontrollin
                $stmt->execute();

                // Merr numrin e huazimeve të këtij libri
                $count = $stmt->get_result()->fetch_assoc()["total"];

                // Mbyll deklaratën SQL
                $stmt->close();

                // Nëse libri ka huazime, nuk lejo
