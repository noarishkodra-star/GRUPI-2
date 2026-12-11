
<?php
// Lidhja me databazen
require_once "db.php";

// Nisja e sesionit nese nuk eshte aktiv
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Kontrolli nese perdoruesi eshte i kycur
if (!isset($_SESSION["user_id"]) && !isset($_SESSION["id"])) {
    header("Location: login.php");
    exit;
}

// Marrja e ID-se dhe rolit nga sesioni
$userId = $_SESSION["user_id"] ?? $_SESSION["id"];
$role = $_SESSION["roli"] ?? $_SESSION["role"] ?? "";

// Lejohet qasja vetem per administratorin
if ($role !== "administrator") {
    http_response_code(403);
    exit("Nuk keni leje për të hyrë në këtë faqe.");
}

// Aktivizimi i raportimit te gabimeve te MySQL
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Variablat per mesazhet
$message = "";
$error = "";

// Krijimi i tokenit CSRF per mbrojtjen e formularit
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Funksioni per sigurimin e tekstit ne HTML
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// Funksioni per kthimin ne faqen e administrimit
function redirectAdmin() {
    header("Location: admin.php");
    exit;
}

// Kontrolli i kerkeses POST
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    try {

        // Verifikimi i tokenit CSRF
        if (
            !isset($_POST["csrf_token"]) ||
            !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
        ) {
            throw new Exception("Kërkesa nuk është e vlefshme. Rifresko faqen.");
        }

        // Marrja e veprimit nga formulari
        $action = $_POST["action"] ?? "";

        // Zgjedhja e veprimit sipas rastit
        switch ($action) {

            // ==========================================
            // RASTI 1: SHTIMI I LIBRIT
            // ==========================================
            case "add_book":

                // Marrja e te dhenave dhe largimi i hapesirave
                $title = trim($_POST["titulli"] ?? "");
                $author = trim($_POST["autori"] ?? "");
                $category = trim($_POST["kategoria"] ?? "");

                // Kontrolli i sasise si numer i plote
                $quantity = filter_var(
                    $_POST["sasia"] ?? null,
                    FILTER_VALIDATE_INT
                );

                // Kontrolli i fushave te detyrueshme
                if ($title === "" || $author === "" || $category === "") {
                    throw new Exception("Plotëso të gjitha fushat e librit.");
                }

                // Kontrolli i sasise
                if ($quantity === false || $quantity < 1) {
                    throw new Exception("Sasia duhet të jetë së paku 1.");
                }

                // Pergatitja e komandes SQL per shtimin e librit
                $stmt = $conn->prepare(
                    "INSERT INTO books (titulli, autori, kategoria, sasia)
                     VALUES (?, ?, ?, ?)"
                );

                // Lidhja e parametrave me vlerat
                $stmt->bind_param("sssi", $title, $author, $category, $quantity);

                // Ekzekutimi i komandes SQL
                $stmt->execute();

                // Mbyllja e deklarates
                $stmt->close();

                // Ruajtja e mesazhit te suksesit ne sesion
                $_SESSION["admin_message"] = "Libri u shtua me sukses.";

                // Ridrejtimi ne faqen e administrimit
                redirectAdmin();


            // ==========================================
            // RASTI 2: FSHIRJA E LIBRIT
            // ==========================================
            case "delete_book":

                // Marrja dhe validimi i ID-se se librit
                $bookId = filter_var(
                    $_POST["book_id"] ?? null,
                    FILTER_VALIDATE_INT
                );

                // Kontrolli i vlefshmerise se ID-se
                if (!$bookId || $bookId < 1) {
                    throw new Exception("Libri i zgjedhur nuk është i vlefshëm.");
                }

                // Kontrolli nese libri ka histori huazimesh
                $stmt = $conn->prepare(
                    "SELECT COUNT(*) AS total
                     FROM borrowings
                     WHERE book_id = ?"
                );

                // Lidhja e ID-se me komanden SQL
                $stmt->bind_param("i", $bookId);

                // Ekzekutimi i kontrollit
                $stmt->execute();

                // Marrja e numrit te huazimeve
                $count = $stmt->get_result()->fetch_assoc()["total"];

                // Mbyllja e deklarates
                $stmt->close();

                // Kontrolli nese libri mund te fshihet
                // Pjesa e mbetur e ketij kushti mungon ne kodin e derguar
