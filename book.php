<?php
// Kontrollon nëse sesioni është aktiv; nëse jo, e nis atë.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Lidh këtë faqe me databazën përmes skedarit db.php.
require_once "db.php";

/* KONTROLLO KYÇJEN: vetëm përdoruesit e kyçur mund ta hapin këtë faqe. */
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

/* MERR PËRDORUESIN: merret ID-ja nga sesioni dhe kërkohet roli i tij në databazë. */
$user_id = (int)$_SESSION["user_id"];

$stmt = $conn->prepare("SELECT emri, roli FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$perdoruesi = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$perdoruesi) {
    session_destroy();
    header("Location: login.php");
    exit;
}

$emri = $perdoruesi["emri"] ?? "Përdorues";
$roli = mb_strtolower(trim($perdoruesi["roli"] ?? ""), "UTF-8");

/* KONTROLLI I ROLEVE: përcaktohet nëse përdoruesi është administrator apo punëtor. */
$eshteAdmin = in_array($roli, [
    "administrator",
    "admin"
], true);

$eshtePunetor = in_array($roli, [
    "punetor",
    "punetor/e",
    "punëtor",
    "punëtor/e",
    "puntor",
    "puntor/e"
], true);

if (!$eshteAdmin && !$eshtePunetor) {
    http_response_code(403);
    exit("Nuk ke leje për të menaxhuar librat.");
}

$mesazhi = "";
$llojiMesazhit = "success";

/* SIGURO DOSJEN UPLOADS: krijohet dosja ku ruhen kopertinat, nëse ende nuk ekziston. */
$dosja = __DIR__ . "/uploads/kopertina/";

if (!is_dir($dosja)) {
    mkdir($dosja, 0755, true);
}

/* SIGURIA E TEKSTIT: funksioni h() i pastron tekstet para se të shfaqen në HTML. */
function h($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8");
}

/* SHTO LIBËR: përpunon formularin, kontrollon të dhënat dhe ruan librin e ri. */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["shto"])) {

    $titulli = trim($_POST["titulli"] ?? "");
    $autori = trim($_POST["autori"] ?? "");
    $kategoria = trim($_POST["kategoria"] ?? "");
    $sasia = (int)($_POST["sasia"] ?? 0);
    $kopertina = "";

    if (
        $titulli === "" ||
        $autori === "" ||
        $kategoria === "" ||
        $sasia < 0
    ) {
        $mesazhi = "Plotëso të gjitha fushat saktë.";
        $llojiMesazhit = "error";
    } else {

        $ngarkimiOK = true;

        if (
            isset($_FILES["kopertina"]) &&
            $_FILES["kopertina"]["error"] !== UPLOAD_ERR_NO_FILE
        ) {
            if ($_FILES["kopertina"]["error"] !== UPLOAD_ERR_OK) {
                $mesazhi = "Ngarkimi i kopertinës dështoi.";
                $llojiMesazhit = "error";
                $ngarkimiOK = false;
            } else {
                        // Merr skedarin e përkohshëm dhe kontrollon nëse është vërtet imazh.
                $tmp = $_FILES["kopertina"]["tmp_name"];
                $info = getimagesize($tmp);

                $mime = $info["mime"] ?? "";

                // Lejohen vetëm këto formate imazhesh.
                $lejohen = [
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/webp" => "webp"
                ];

                if (!$info || !isset($lejohen[$mime])) {
                    $mesazhi = "Kopertina duhet të jetë JPG, PNG ose WEBP.";
                    $llojiMesazhit = "error";
                    $ngarkimiOK = false;

                } elseif ($_FILES["kopertina"]["size"] > 3 * 1024 * 1024) {
                    $mesazhi = "Kopertina nuk duhet të jetë më e madhe se 3 MB.";
                    $llojiMesazhit = "error";
                    $ngarkimiOK = false;

                } else {
                    // Gjeneron emër unik që të mos mbishkruhen kopertinat e tjera.
                    $emriSkedarit = "libri_" .
                        bin2hex(random_bytes(8)) . "." .
                        $lejohen[$mime];

                    if (move_uploaded_file($tmp, $dosja . $emriSkedarit)) {
                        $kopertina = "uploads/kopertina/" . $emriSkedarit;
                    } else {
                        $mesazhi = "Nuk u ruajt kopertina.";
                        $llojiMesazhit = "error";
                        $ngarkimiOK = false;
                    }
                }
            }
        }

        if ($ngarkimiOK) {
            // Ruajtja e të dhënave të librit në tabelën books.
            $stmt = $conn->prepare(
                "INSERT INTO books
                (titulli, autori, kategoria, sasia, kopertina)
                VALUES (?, ?, ?, ?, ?)"
            );

            if ($stmt) {
                $stmt->bind_param(
                    "sssis",
                    $titulli,
                    $autori,
                    $kategoria,
                    $sasia,
                    $kopertina
                );

                if ($stmt->execute()) {
                    $mesazhi = "Libri u shtua me sukses!";
                } else {
                    $mesazhi = "Gabim gjatë ruajtjes: " . $stmt->error;
                    $llojiMesazhit = "error";
                }

                $stmt->close();
            } else {
                $mesazhi = "Gabim gjatë përgatitjes së kërkesës.";
                $llojiMesazhit = "error";
            }
        }
    }
}

/* NDRYSHO LIBËR: merr të dhënat e ndryshuara dhe përditëson librin sipas ID-së. */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["ndrysho"])) {

    $id = (int)($_POST["id"] ?? 0);
    $titulli = trim($_POST["titulli"] ?? "");
    $autori = trim($_POST["autori"] ?? "");
    $kategoria = trim($_POST["kategoria"] ?? "");
    $sasia = (int)($_POST["sasia"] ?? 0);

    if (
        $id <= 0 ||
        $titulli === "" ||
        $autori === "" ||
        $kategoria === "" ||
        $sasia < 0
    ) {
        $mesazhi = "Të dhënat e librit nuk janë të sakta.";
        $llojiMesazhit = "error";
    } else {
        // Përditëson titullin, autorin, kategorinë dhe sasinë e librit.
        $stmt = $conn->prepare(
            "UPDATE books
             SET titulli = ?, autori = ?, kategoria = ?, sasia = ?
             WHERE id = ?"
        );

        $stmt->bind_param(
            "sssii",
            $titulli,
            $autori,
            $kategoria,
            $sasia,
            $id
        );

        if ($stmt->execute() && $stmt->affected_rows >= 0) {
            $mesazhi = "Libri u ndryshua me sukses!";
        } else {
            $mesazhi = "Gabim gjatë ndryshimit të librit.";
            $llojiMesazhit = "error";
        }

        $stmt->close();
    }
}

/* FSHI LIBËR - VETËM ADMINISTRATORI: kontrollon lejet, huazimet aktive dhe pastaj e fshin librin. */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["fshij"])) {

    if (!$eshteAdmin) {
        http_response_code(403);
        exit("Vetëm administratori mund të fshijë libra.");
    }

    $id = (int)($_POST["id"] ?? 0);

    if ($id > 0) {
        $stmt = $conn->prepare(
            "SELECT kopertina FROM books WHERE id = ?"
        );

        $stmt->bind_param("i", $id);
        $stmt->execute();
        $libri = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($libri) {
            // Kontrollon nëse libri ka huazime që ende nuk janë kthyer.
            $stmt = $conn->prepare(
                "SELECT COUNT(*) AS total
                 FROM borrowings
                 WHERE book_id = ? AND statusi <> 'kthyer'"
            );

            $stmt->bind_param("i", $id);
            $stmt->execute();

            $aktiv = (int)(
                $stmt->get_result()->fetch_assoc()["total"] ?? 0
            );

            $stmt->close();

            if ($aktiv > 0) {
                $mesazhi = "Ky libër ka huazime aktive dhe nuk mund të fshihet.";
                $llojiMesazhit = "error";
            } else {
                // Nëse nuk ka huazime aktive, fshihet regjistrimi i librit.
                $stmt = $conn->prepare(
                    "DELETE FROM books WHERE id = ?"
                );

                $stmt->bind_param("i", $id);

                if ($stmt->execute() && $stmt->affected_rows > 0) {
                    if (!empty($libri["kopertina"])) {
                        $rruga = __DIR__ . "/" . $libri["kopertina"];

                        if (is_file($rruga)) {
                            unlink($rruga);
                        }
                    }

                    $mesazhi = "Libri u fshi me sukses!";
                } else {
                    $mesazhi = "Libri nuk mund të fshihet.";
                    $llojiMesazhit = "error";
                }

                $stmt->close();
            }
        } else {
            $mesazhi = "Libri nuk u gjet.";
            $llojiMesazhit = "error";
        }
    }
}


/* SHTO KOLEKSIONIN FILLESTAR: shton librat që mungojnë dhe nuk krijon kopje të dyfishta. */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["shto_koleksion"])) {
    if (!$eshteAdmin) {
        http_response_code(403);
        exit("Vetëm administratori mund të shtojë koleksionin fillestar.");
    }
    // Lista fillestare e librave: çdo rresht përmban titullin, autorin, kategorinë, sasinë dhe kopertinën.
    $koleksioni = [
        ["Kronikë në gur","Ismail Kadare","Roman",2,"uploads/kopertina/koleksion_01.svg"],
        ["Prilli i thyer","Ismail Kadare","Roman",2,"uploads/kopertina/koleksion_02.svg"],
        ["Gjenerali i ushtrisë së vdekur","Ismail Kadare","Roman",2,"uploads/kopertina/koleksion_03.svg"],
        ["Lahuta e Malcis","Gjergj Fishta","Klasikë",2,"uploads/kopertina/koleksion_04.svg"],
        ["Bagëti e Bujqësi","Naim Frashëri","Poezi",2,"uploads/kopertina/koleksion_05.svg"],
        ["The Little Prince","Antoine de Saint-Exupéry","Fantazi",2,"uploads/kopertina/koleksion_06.svg"],
        ["Harry Potter and the Philosopher's Stone","J. K. Rowling","Fantazi",3,"uploads/kopertina/koleksion_07.svg"],
        ["The Hobbit","J. R. R. Tolkien","Fantazi",2,"uploads/kopertina/koleksion_08.svg"],
        ["Pride and Prejudice","Jane Austen","Romantikë",2,"uploads/kopertina/koleksion_09.svg"],
        ["Jane Eyre","Charlotte Brontë","Romantikë",2,"uploads/kopertina/koleksion_10.svg"],
        ["Romeo and Juliet","William Shakespeare","Romantikë",2,"uploads/kopertina/koleksion_11.svg"],
        ["The Alchemist","Paulo Coelho","Roman",2,"uploads/kopertina/koleksion_12.svg"],
        ["Atomic Habits","James Clear","Zhvillim personal",2,"uploads/kopertina/koleksion_13.svg"],
        ["The 7 Habits of Highly Effective People","Stephen R. Covey","Zhvillim personal",1,"uploads/kopertina/koleksion_14.svg"],
        ["A Brief History of Time","Stephen Hawking","Shkencë",1,"uploads/kopertina/koleksion_15.svg"],
        ["The Diary of a Young Girl","Anne Frank","Biografi",2,"uploads/kopertina/koleksion_16.svg"],
        ["Momo","Michael Ende","Fantazi",2,"uploads/kopertina/koleksion_17.svg"],
        ["Emil und die Detektive","Erich Kästner","Aventurë",1,"uploads/kopertina/koleksion_18.svg"],
        ["Pallati i ëndrrave","Ismail Kadare","Roman",2,"uploads/kopertina/koleksion_19.svg"],
        ["Kështjella","Ismail Kadare","Roman",2,"uploads/kopertina/koleksion_20.svg"],
        ["Sikur t'isha djalë","Haki Stërmilli","Roman",2,"uploads/kopertina/koleksion_21.svg"],
        ["Lumi i vdekur","Jakov Xoxa","Roman",2,"uploads/kopertina/koleksion_22.svg"],
        ["Njeriu me top","Dritëro Agolli","Roman",2,"uploads/kopertina/koleksion_23.svg"],
        ["Andrra e jetës","Ndre Mjeda","Poezi",2,"uploads/kopertina/koleksion_24.svg"],
        ["Vargjet e lira","Migjeni","Poezi",2,"uploads/kopertina/koleksion_25.svg"],
        ["To Kill a Mockingbird","Harper Lee","Klasikë",2,"uploads/kopertina/koleksion_26.svg"],
        ["1984","George Orwell","Klasikë",2,"uploads/kopertina/koleksion_27.svg"],
        ["Animal Farm","George Orwell","Klasikë",2,"uploads/kopertina/koleksion_28.svg"],
        ["The Great Gatsby","F. Scott Fitzgerald","Klasikë",2,"uploads/kopertina/koleksion_29.svg"],
        ["Wuthering Heights","Emily Brontë","Romantikë",2,"uploads/kopertina/koleksion_30.svg"],
        ["Emma","Jane Austen","Romantikë",2,"uploads/kopertina/koleksion_31.svg"],
        ["The Lion, the Witch and the Wardrobe","C. S. Lewis","Fantazi",2,"uploads/kopertina/koleksion_32.svg"],
        ["Alice's Adventures in Wonderland","Lewis Carroll","Fantazi",2,"uploads/kopertina/koleksion_33.svg"],
        ["Treasure Island","Robert Louis Stevenson","Aventurë",2,"uploads/kopertina/koleksion_34.svg"],
        ["Robinson Crusoe","Daniel Defoe","Aventurë",2,"uploads/kopertina/koleksion_35.svg"],
        ["The Adventures of Tom Sawyer","Mark Twain","Aventurë",2,"uploads/kopertina/koleksion_36.svg"],
        ["Around the World in Eighty Days","Jules Verne","Aventurë",2,"uploads/kopertina/koleksion_37.svg"],
        ["Cosmos","Carl Sagan","Shkencë",2,"uploads/kopertina/koleksion_38.svg"],
        ["The Selfish Gene","Richard Dawkins","Shkencë",2,"uploads/kopertina/koleksion_39.svg"],
        ["Long Walk to Freedom","Nelson Mandela","Biografi",2,"uploads/kopertina/koleksion_40.svg"],
        ["Steve Jobs","Walter Isaacson","Biografi",2,"uploads/kopertina/koleksion_41.svg"],
        ["Mindset","Carol S. Dweck","Zhvillim personal",2,"uploads/kopertina/koleksion_42.svg"],
        ["Die Verwandlung","Franz Kafka","Klasikë",2,"uploads/kopertina/koleksion_43.svg"],
        ["Faust","Johann Wolfgang von Goethe","Klasikë",2,"uploads/kopertina/koleksion_44.svg"],
        ["Die unendliche Geschichte","Michael Ende","Fantazi",2,"uploads/kopertina/koleksion_45.svg"],
        ["Tintenherz","Cornelia Funke","Fantazi",2,"uploads/kopertina/koleksion_46.svg"],
        ["Siddhartha","Hermann Hesse","Roman",2,"uploads/kopertina/koleksion_47.svg"],
        ["Der Vorleser","Bernhard Schlink","Roman",2,"uploads/kopertina/koleksion_48.svg"],
        ["Das fliegende Klassenzimmer","Erich Kästner","Aventurë",2,"uploads/kopertina/koleksion_49.svg"],
        ["Die Leiden des jungen Werthers","Johann Wolfgang von Goethe","Romantikë",2,"uploads/kopertina/koleksion_50.svg"],
        ["Kush e solli Doruntinën","Ismail Kadare","Roman",2,"uploads/kopertina/koleksion_51.svg"],
        ["Persuasion","Jane Austen","Romantikë",2,"uploads/kopertina/koleksion_52.svg"],
        ["Eragon","Christopher Paolini","Fantazi",2,"uploads/kopertina/koleksion_53.svg"],
        ["The Call of the Wild","Jack London","Aventurë",2,"uploads/kopertina/koleksion_54.svg"],
        ["Don Quixote","Miguel de Cervantes","Klasikë",2,"uploads/kopertina/koleksion_55.svg"],
        ["Lulet e verës","Naim Frashëri","Poezi",2,"uploads/kopertina/koleksion_56.svg"],
        ["On the Origin of Species","Charles Darwin","Shkencë",2,"uploads/kopertina/koleksion_57.svg"],
        ["Becoming","Michelle Obama","Biografi",2,"uploads/kopertina/koleksion_58.svg"],
        ["How to Win Friends and Influence People","Dale Carnegie","Zhvillim personal",2,"uploads/kopertina/koleksion_59.svg"]
    ];
    $shtuar = 0;
    try {
        $kontrollo = $conn->prepare("SELECT id FROM books WHERE titulli = ? LIMIT 1");
        $shto = $conn->prepare("INSERT INTO books (titulli, autori, kategoria, sasia, kopertina) VALUES (?, ?, ?, ?, ?)");
        // Kontrollon secilin titull dhe e shton vetëm nëse nuk gjendet në databazë.
        foreach ($koleksioni as $item) {
            [$titulliSeed,$autoriSeed,$kategoriSeed,$sasiaSeed,$coverSeed] = $item;
            $kontrollo->bind_param("s", $titulliSeed);
            $kontrollo->execute();
            if ($kontrollo->get_result()->num_rows === 0) {
                $shto->bind_param("sssis", $titulliSeed, $autoriSeed, $kategoriSeed, $sasiaSeed, $coverSeed);
                if ($shto->execute()) $shtuar++;
            }
        }
        // Plotëson kopertinat për librat ekzistues kur fusha e kopertinës është bosh ose ka URL të vjetër.
        $ndrysho = $conn->prepare("UPDATE books SET kopertina = ? WHERE titulli = ? AND (kopertina IS NULL OR kopertina = '' OR kopertina LIKE 'https://covers.openlibrary.org/%')");
        foreach ($koleksioni as $item) {
            $ndrysho->bind_param("ss", $item[4], $item[0]);
            $ndrysho->execute();
        }
        $ndrysho->close();
        $kontrollo->close();
        $shto->close();
        $mesazhi = "Koleksioni u kontrollua. U shtuan $shtuar libra të rinj; titujt ekzistues u ruajtën.";
    } catch (Throwable $e) {
        $mesazhi = "Nuk u shtua koleksioni. Kontrollo strukturën e tabelës books.";
        $llojiMesazhit = "error";
    }
}

/* KËRKIMI: kërkon libra sipas titullit, autorit ose kategorisë. */
$kerko = trim($_GET["kerko"] ?? "");

if ($kerko !== "") {
    $like = "%" . $kerko . "%";

    $stmt = $conn->prepare(
        "SELECT id, titulli, autori, kategoria, sasia, kopertina
         FROM books
         WHERE titulli LIKE ?
         OR autori LIKE ?
         OR kategoria LIKE ?
         ORDER BY id DESC"
    );

    $stmt->bind_param("sss", $like, $like, $like);

} else {
    $stmt = $conn->prepare(
        "SELECT id, titulli, autori, kategoria, sasia, kopertina
         FROM books
         ORDER BY id DESC"
    );
}

$stmt->execute();
$librat = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="sq">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Menaxho librat | Biblioteka Ime</title>

<style>
/* CSS: rregullat e paraqitjes për faqen, formularët, kartelat dhe butonat. */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f3f6fb;
    color: #102442;
}

header {
    background: linear-gradient(120deg, #102442, #173f70);
    padding: 18px 5%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    border-bottom: 4px solid #d8b66a;
}

.logo {
    color: white;
    font-size: 23px;
    font-weight: bold;
}

.logo span {
    color: #d8b66a;
}

nav {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

nav a {
    color: #102442;
    background: #d8b66a;
    text-decoration: none;
    padding: 10px 15px;
    border-radius: 8px;
    font-weight: bold;
}

nav a:hover {
    background: #f0d58b;
}

.container {
    width: 92%;
    max-width: 1200px;
    margin: 35px auto;
}

.heading {
    margin-bottom: 25px;
}

.heading h1 {
    font-size: 29px;
    margin-bottom: 8px;
}

.heading p {
    color: #68778a;
}

.panel {
    background: white;
    padding: 25px;
    border-radius: 15px;
    box-shadow: 0 5px 20px rgba(0,0,0,.06);
    margin-bottom: 30px;
}

.panel h2 {
    margin-bottom: 20px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 16px;
}

.field {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.field label {
    font-weight: bold;
    font-size: 14px;
}

.field input {
    width: 100%;
    padding: 12px;
    border: 1px solid #d5deea;
    border-radius: 8px;
    outline: none;
}

.field input:focus {
    border-color: #28649b;
}

.full {
    grid-column: 1 / -1;
}

.btn {
    display: inline-block;
    border: none;
    border-radius: 8px;
    padding: 11px 17px;
    font-weight: bold;
    cursor: pointer;
    text-decoration: none;
    transition: .2s;
}

.btn-gold {
    background: #d8b66a;
    color: #102442;
}

.btn-gold:hover {
    background: #c6a04b;
}

.btn-blue {
    background: #173f70;
    color: white;
}

.btn-blue:hover {
    background: #28649b;
}

.btn-red {
    background: #c83e4d;
    color: white;
}

.btn-red:hover {
    background: #a92e3b;
}

.message {
    padding: 14px 17px;
    border-radius: 9px;
    margin-bottom: 22px;
    font-weight: bold;
}

.success {
    background: #e4f7eb;
    color: #176536;
}

.error {
    background: #fde8e8;
    color: #a32626;
}

.search {
    display: flex;
    gap: 10px;
    margin-bottom: 22px;
}

.search input {
    flex: 1;
    min-width: 0;
    padding: 12px;
    border: 1px solid #d5deea;
    border-radius: 8px;
}

.books {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
    gap: 20px;
}

.book {
    background: white;
    border: 1px solid #e1e7ef;
    border-radius: 14px;
    overflow: hidden;
    box-shadow: 0 5px 17px rgba(0,0,0,.05);
}

.cover {
    height: 230px;
    background: #eaf0f7;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

.cover img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.no-cover {
    color: #718096;
    font-size: 45px;
}

.book-info {
    padding: 18px;
}

.book-info h3 {
    margin-bottom: 9px;
    font-size: 18px;
}

.book-info p {
    color: #68778a;
    font-size: 14px;
    margin-bottom: 7px;
}

.book-actions {
    display: flex;
    gap: 8px;
    margin-top: 15px;
    flex-wrap: wrap;
}

.book-actions form {
    margin: 0;
}

.empty {
    background: white;
    padding: 30px;
    border-radius: 12px;
    text-align: center;
    color: #68778a;
    grid-column: 1 / -1;
}

@media(max-width: 650px) {
    header {
        justify-content: center;
        text-align: center;
    }

    nav {
        justify-content: center;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .full {
        grid-column: auto;
    }

    .search {
        flex-direction: column;
    }

    .heading h1 {
        font-size: 24px;
    }
}

/* Pamja përfundimtare: këto rregulla mbishkruajnë disa stile më sipër për dizajn të unifikuar. */
body{font-family:Inter,'DM Sans',Arial,sans-serif!important;background:#f5f3ed!important;color:#172235!important;line-height:1.6}
header{background:rgba(21,28,44,.98)!important;border:0!important;border-bottom:1px solid rgba(201,180,122,.35)!important;padding:14px clamp(20px,6vw,90px)!important;min-height:82px;box-shadow:0 8px 28px rgba(0,0,0,.12)}
.logo{color:#c9b47a!important;font-size:15px!important;letter-spacing:.14em}
.logo span{color:#f4f1e9!important}
nav a{background:transparent!important;color:#e8e8e4!important;border:1px solid transparent;border-radius:4px!important;font-size:12px;padding:10px 13px!important}
nav a:hover{color:#c9b47a!important;background:rgba(255,255,255,.06)!important;border-color:rgba(201,180,122,.25)}
.container{max-width:1240px;margin:48px auto!important}
.heading{padding:36px 40px;border-radius:8px;background:linear-gradient(115deg,#151c2c,#203b4a);color:#f4f1e9;box-shadow:0 18px 45px rgba(18,31,48,.12)}
.heading h1{font-family:'Playfair Display',Georgia,serif;font-size:clamp(30px,4vw,46px);color:#f4f1e9}
.heading p{color:#c0c9d1}
.panel{border:1px solid #e5e2d9!important;border-radius:8px!important;box-shadow:0 12px 35px rgba(18,31,48,.06)!important;padding:28px!important}
.panel h2{font-family:'Playfair Display',Georgia,serif;color:#172235}
.field label{font-size:12px;letter-spacing:.04em;color:#465266}
.field input,.search input{border:1px solid #d9d8d1!important;border-radius:4px!important;background:#fff;padding:13px!important}
.field input:focus,.search input:focus{border-color:#1fa8a8!important;outline:2px solid rgba(31,168,168,.12)}
.btn{border-radius:4px!important;padding:12px 18px!important}
.btn-gold{background:#c9b47a!important;color:#172235!important}
.btn-gold:hover{background:#ddc994!important}
.btn-blue{background:#1fa8a8!important;color:#102331!important}
.btn-blue:hover{background:#53c7c4!important}
.btn-red{background:#a9444e!important}
.books{grid-template-columns:repeat(auto-fit,minmax(220px,1fr))!important;gap:18px!important}
.book{border:1px solid #e5e2d9!important;border-radius:7px!important;box-shadow:0 10px 28px rgba(18,31,48,.06)!important}
.cover{height:250px!important;background:#eeece5!important}
.cover img{object-fit:contain!important;padding:10px}
.book-info h3{font-family:'Playfair Display',Georgia,serif}
.seed-panel{display:flex;align-items:center;justify-content:space-between;gap:20px;flex-wrap:wrap;background:#202d42!important;color:#f4f1e9}
.seed-panel h2{color:#f4f1e9}
.seed-panel p{color:#bdc5ce;font-size:13px}
.message{border-radius:5px}
@media(max-width:650px){.heading{padding:25px 22px}.container{margin:25px auto!important}header{justify-content:space-between!important}}

</style>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="theme.css?v=1">
</head>

<body>

<!-- HEADER: logoja e bibliotekës dhe lidhjet kryesore të navigimit. -->
<header>
    <div class="logo">📚 Biblioteka <span>Ime</span></div>

    <nav>
        <a href="dashboard.php">Paneli</a>
        <a href="explorimilibrat.php">Eksploro librat</a>
        <a href="logout.php">Dil</a>
    </nav>
</header>

<!-- MAIN: përmbajtja kryesore e faqes së menaxhimit të librave. -->
<main class="container">

    <div class="heading">
        <h1>📚 Menaxhimi i librave</h1>
        <p>
            Përshëndetje, <?= h($emri) ?>!
            Këtu mund t'i menaxhosh librat e bibliotekës.
        </p>
        <p>
            Roli: <?= $eshteAdmin ? "Administrator" : "Punëtor" ?>
        </p>
    </div>

    <?php if ($mesazhi !== ""): ?>
        <div class="message <?= $llojiMesazhit === "error" ? "error" : "success" ?>">
            <?= h($mesazhi) ?>
        </div>
    <?php endif; ?>

    <!-- Formulari për shtimin e një libri të ri në databazë. -->
    <section class="panel">
        <h2>➕ Shto libër të ri</h2>

        <form method="POST" enctype="multipart/form-data">
            <div class="form-grid">

                <div class="field">
                    <label>Titulli i librit</label>
                    <input type="text" name="titulli" required maxlength="255">
                </div>

                <div class="field">
                    <label>Autori</label>
                    <input type="text" name="autori" required maxlength="255">
                </div>

                <div class="field">
                    <label>Kategoria</label>
                    <input type="text" name="kategoria" required maxlength="150">
                </div>

                <div class="field">
                    <label>Sasia</label>
                    <input type="number" name="sasia" min="0" value="1" required>
                </div>

                <div class="field full">
                    <label>Kopertina (JPG, PNG ose WEBP)</label>
                    <input type="file" name="kopertina" accept=".jpg,.jpeg,.png,.webp">
                </div>

                <div class="full">
                    <button type="submit" name="shto" class="btn btn-gold">
                        + Shto librin
                    </button>
                </div>

            </div>
        </form>
    </section>

    <?php if ($eshteAdmin): ?>
    <section class="panel seed-panel">
        <div><h2>✦ Koleksioni fillestar</h2><p>Shto libra shqip, anglisht dhe gjermanisht me kopertina. Titujt që ekzistojnë nuk dublikohen.</p></div>
        <form method="POST" onsubmit="return confirm('Të shtohen librat e koleksionit fillestar?');">
            <button type="submit" name="shto_koleksion" class="btn btn-gold">+ Shto 59 libra</button>
        </form>
    </section>
    <?php endif; ?>

    <!-- Lista e librave: këtu shfaqen rezultatet e kërkimit ose të gjithë librat. -->
    <section class="panel">
        <h2>📖 Librat e bibliotekës</h2>

        <form method="GET" class="search">
            <input
                type="text"
                name="kerko"
                placeholder="Kërko sipas titullit, autorit ose kategorisë..."
                value="<?= h($kerko) ?>"
            >

            <button type="submit" class="btn btn-blue">Kërko</button>
            <a href="book.php" class="btn btn-gold">Pastro</a>
        </form>

        <div class="books">

            <?php if ($librat->num_rows > 0): ?>

                <?php while ($libri = $librat->fetch_assoc()): ?>

                    <article class="book">

                        <div class="cover">
                            <?php
                            // Kontrollon rrugën e kopertinës dhe nëse ajo është URL apo skedar lokal.
                            $kop = trim($libri["kopertina"] ?? "");
                            $kopPath = __DIR__ . "/" . $kop;
                            $kopEshteUrl = filter_var($kop, FILTER_VALIDATE_URL) && in_array(parse_url($kop, PHP_URL_SCHEME), ["http", "https"], true);
                            ?>

                            <?php if ($kop !== "" && ($kopEshteUrl || is_file($kopPath))): ?>
                                <img src="<?= h($kop) ?>" alt="Kopertina e librit" onerror="this.style.display='none';">
                            <?php else: ?>
                                <div class="no-cover">📚</div>
                            <?php endif; ?>
                        </div>

                        <div class="book-info">
                            <h3><?= h($libri["titulli"]) ?></h3>

                            <p>
                                <strong>Autori:</strong>
                                <?= h($libri["autori"]) ?>
                            </p>

                            <p>
                                <strong>Kategoria:</strong>
                                <?= h($libri["kategoria"]) ?>
                            </p>

                            <p>
                                <strong>Sasia:</strong>
                                <?= (int)$libri["sasia"] ?>
                            </p>

                            <div class="book-actions">

                                <button
                                    type="button"
                                    class="btn btn-blue"
                                    onclick='hapNdryshimin(
                                        <?= (int)$libri["id"] ?>,
                                        <?= json_encode($libri["titulli"], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>,
                                        <?= json_encode($libri["autori"], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>,
                                        <?= json_encode($libri["kategoria"], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>,
                                        <?= (int)$libri["sasia"] ?>
                                    )'
                                >
                                    Ndrysho
                                </button>

                                <?php if ($eshteAdmin): ?>
                                    <form
                                        method="POST"
                                        onsubmit="return confirm('A je i sigurt që dëshiron ta fshish këtë libër?');"
                                    >
                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int)$libri["id"] ?>"
                                        >

                                        <button
                                            type="submit"
                                            name="fshij"
                                            class="btn btn-red"
                                        >
                                            Fshij
                                        </button>
                                    </form>
                                <?php endif; ?>

                            </div>
                        </div>

                    </article>

                <?php endwhile; ?>

            <?php else: ?>

                <div class="empty">
                    Nuk u gjet asnjë libër.
                </div>

            <?php endif; ?>

        </div>
    </section>

</main>

<!-- MODALI: dritarja që hapet kur përdoruesi dëshiron të ndryshojë një libër. -->
<div id="editModal" style="
    display:none;
    position:fixed;
    inset:0;
    background:rgba(0,0,0,.65);
    z-index:999;
    padding:20px;
    overflow:auto;
">
    <div style="
        background:white;
        max-width:550px;
        margin:40px auto;
        padding:25px;
        border-radius:15px;
    ">
        <h2 style="margin-bottom:20px;">✏️ Ndrysho librin</h2>

        <form method="POST">
            <input type="hidden" name="id" id="edit_id">

            <div class="field" style="margin-bottom:14px;">
                <label>Titulli</label>
                <input type="text" name="titulli" id="edit_titulli" required>
            </div>

            <div class="field" style="margin-bottom:14px;">
                <label>Autori</label>
                <input type="text" name="autori" id="edit_autori" required>
            </div>

            <div class="field" style="margin-bottom:14px;">
                <label>Kategoria</label>
                <input type="text" name="kategoria" id="edit_kategoria" required>
            </div>

            <div class="field" style="margin-bottom:20px;">
                <label>Sasia</label>
                <input type="number" name="sasia" id="edit_sasia" min="0" required>
            </div>

            <button type="submit" name="ndrysho" class="btn btn-gold">
                Ruaj ndryshimet
            </button>

            <button
                type="button"
                class="btn btn-red"
                onclick="mbyllNdryshimin()"
            >
                Mbyll
            </button>
        </form>
    </div>
</div>

<script>
// JAVASCRIPT: funksionet që kontrollojnë hapjen dhe mbylljen e dritares së ndryshimit.
// Mbush fushat e formularit me të dhënat e librit të zgjedhur dhe e hap modalin.
function hapNdryshimin(id, titulli, autori, kategoria, sasia) {
    document.getElementById("edit_id").value = id;
    document.getElementById("edit_titulli").value = titulli;
    document.getElementById("edit_autori").value = autori;
    document.getElementById("edit_kategoria").value = kategoria;
    document.getElementById("edit_sasia").value = sasia;

    document.getElementById("editModal").style.display = "block";
}

// E fsheh dritaren e ndryshimit.
function mbyllNdryshimin() {
    document.getElementById("editModal").style.display = "none";
}

// Nëse klikohet jashtë kutisë së modalit, dritarja mbyllet.
window.addEventListener("click", function(event) {
    const modal = document.getElementById("editModal");

    if (event.target === modal) {
        mbyllNdryshimin();
    }
});
</script>

<!-- Burimi i kopertinave dhe skedari JavaScript që i plotëson ato. -->
<p style="text-align:center;font-size:12px">Kopertinat: <a href="https://openlibrary.org">Open Library</a></p>
<script src="covers.js?v=1"></script>
</body>
</html>

<?php
$stmt->close();
?>
