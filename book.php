<?php
// Kontrollon nëse sesioni nuk është aktiv
// Nëse nuk është aktiv, e fillon sesionin
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Përfshin lidhjen me databazën
require_once "db.php";

/* KONTROLLI I KYÇJES */

// Kontrollon nëse përdoruesi është i kyçur
// Nëse jo, e ridrejton te faqja e kyçjes
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

/* MERR PËRDORUESIN */

// Merr ID-në e përdoruesit nga sesioni
$user_id = (int)$_SESSION["user_id"];

// Përgatit kërkesën për të marrë emrin dhe rolin e përdoruesit
$stmt = $conn->prepare("SELECT emri, roli FROM users WHERE id = ?");

// Vendos ID-në në kërkesën SQL
$stmt->bind_param("i", $user_id);

// Ekzekuton kërkesën
$stmt->execute();

// Merr të dhënat e përdoruesit
$perdoruesi = $stmt->get_result()->fetch_assoc();

// Mbyll kërkesën
$stmt->close();

// Kontrollon nëse përdoruesi ekziston
if (!$perdoruesi) {
    session_destroy();
    header("Location: login.php");
    exit;
}

// Merr emrin e përdoruesit
$emri = $perdoruesi["emri"] ?? "Përdorues";

// Merr rolin dhe e shndërron në shkronja të vogla
$roli = mb_strtolower(trim($perdoruesi["roli"] ?? ""), "UTF-8");

/* KONTROLLI I ROLEVE */

// Kontrollon nëse përdoruesi është administrator
$eshteAdmin = in_array($roli, [
    "administrator",
    "admin"
], true);

// Kontrollon nëse përdoruesi është punëtor
$eshtePunetor = in_array($roli, [
    "punetor",
    "punetor/e",
    "punëtor",
    "punëtor/e",
    "puntor",
    "puntor/e"
], true);

// Nëse nuk është administrator ose punëtor, ia ndalon qasjen
if (!$eshteAdmin && !$eshtePunetor) {
    http_response_code(403);
    exit("Nuk ke leje për të menaxhuar librat.");
}

// Variabla për mesazhet që shfaqen në faqe
$mesazhi = "";
$llojiMesazhit = "success";

/* SIGURO DOSJEN UPLOADS */

// Krijon rrugën e dosjes ku ruhen kopertinat
$dosja = __DIR__ . "/uploads/";

// Kontrollon nëse dosja ekziston
if (!is_dir($dosja)) {
    // Nëse nuk ekziston, e krijon
    mkdir($dosja, 0755, true);
}

/* SIGURIA E TEKSTIT */

// Funksion që mbron tekstin nga kodet HTML të rrezikshme
function h($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8");
}

/* SHTO LIBËR */

// Kontrollon nëse formulari është dërguar me metodën POST
// dhe nëse është shtypur butoni Shto
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["shto"])) {

    // Merr të dhënat nga formulari
    $titulli = trim($_POST["titulli"] ?? "");
    $autori = trim($_POST["autori"] ?? "");
    $kategoria = trim($_POST["kategoria"] ?? "");
    $sasia = (int)($_POST["sasia"] ?? 0);

    // Fillimisht kopertina është bosh
    $kopertina = "";

    // Kontrollon nëse fushat janë plotësuar saktë
    if (
        $titulli === "" ||
        $autori === "" ||
        $kategoria === "" ||
        $sasia < 0
    ) {
        $mesazhi = "Plotëso të gjitha fushat saktë.";
        $llojiMesazhit = "error";

    } else {

        // Tregon nëse ngarkimi i kopertinës është në rregull
        $ngarkimiOK = true;

        // Kontrollon nëse është zgjedhur një kopertinë
        if (
            isset($_FILES["kopertina"]) &&
            $_FILES["kopertina"]["error"] !== UPLOAD_ERR_NO_FILE
        ) {

            // Kontrollon nëse ka ndodhur gabim gjatë ngarkimit
            if ($_FILES["kopertina"]["error"] !== UPLOAD_ERR_OK) {
                $mesazhi = "Ngarkimi i kopertinës dështoi.";
                $llojiMesazhit = "error";
                $ngarkimiOK = false;

            } else {

                // Merr vendndodhjen e përkohshme të fotografisë
                $tmp = $_FILES["kopertina"]["tmp_name"];

                // Kontrollon nëse skedari është fotografi
                $info = getimagesize($tmp);

                // Merr formatin e fotografisë
                $mime = $info["mime"] ?? "";

                // Formatet e lejuara të fotografive
                $lejohen = [
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/webp" => "webp"
                ];

                // Kontrollon nëse formati është i lejuar
                if (!$info || !isset($lejohen[$mime])) {
                    $mesazhi = "Kopertina duhet të jetë JPG, PNG ose WEBP.";
                    $llojiMesazhit = "error";
                    $ngarkimiOK = false;

                // Kontrollon madhësinë e fotografisë (maksimumi 3 MB)
                } elseif ($_FILES["kopertina"]["size"] > 3 * 1024 * 1024) {
                    $mesazhi = "Kopertina nuk duhet të jetë më e madhe se 3 MB.";
                    $llojiMesazhit = "error";
                    $ngarkimiOK = false;

                } else {

                    // Krijon emër unik për fotografinë
                    $emriSkedarit = "libri_" .
                        bin2hex(random_bytes(8)) . "." .
                        $lejohen[$mime];

                    // E ruan fotografinë në dosjen uploads
                    if (move_uploaded_file($tmp, $dosja . $emriSkedarit)) {

                        // Ruhet rruga e fotografisë
                        $kopertina = "uploads/" . $emriSkedarit;

                    } else {
                        $mesazhi = "Nuk u ruajt kopertina.";
                        $llojiMesazhit = "error";
                        $ngarkimiOK = false;
                    }
                }
            }
        }

        // Nëse ngarkimi është në rregull, vazhdon ruajtja e librit
        if ($ngarkimiOK) {

            // Përgatit kërkesën SQL për shtimin e librit
            $stmt = $conn->prepare(
                "INSERT INTO books
                (titulli, autori, kategoria, sasia, kopertina)
                VALUES (?, ?, ?, ?, ?)"
            );

            // Kontrollon nëse kërkesa është përgatitur
            if ($stmt) {

                // Lidh të dhënat me parametrat e kërkesës
                $stmt->bind_param(
                    "sssis",
                    $titulli,
                    $autori,
                    $kategoria,
                    $sasia,
                    $kopertina
                );

                // Ekzekuton kërkesën për ruajtjen e librit
                if ($stmt->execute()) {
                    $mesazhi = "Libri u shtua me sukses!";
                } else {
                    $mesazhi = "Gabim gjatë ruajtjes: " . $stmt->error;
                    $llojiMesazhit = "error";
                }

                // Mbyll kërkesën
                $stmt->close();

            } else {
                $mesazhi = "Gabim gjatë përgatitjes së kërkesës.";
                $llojiMesazhit = "error";
            }
        }
    }
}
?>




