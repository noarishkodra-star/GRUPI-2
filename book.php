
<?php // fillon kodi PHP
if (session_status() === PHP_SESSION_NONE) { // menaxhon sesionin e përdoruesit
    session_start(); // menaxhon sesionin e përdoruesit
} // mbyll bllokun

// Lidhja me databazën
require_once "db.php"; // përfshin skedarin e nevojshëm
require_once "siguria.php"; // përfshin skedarin e nevojshëm
csrf_kontrollo(); // mbrojtje CSRF për çdo POST

/* KONTROLLO KYÇJEN */
if (!isset($_SESSION["user_id"])) { // kontrollon kushtin
    header("Location: login.php"); // ridrejton te faqja tjetër
    exit; // ndalon skriptin
} // mbyll bllokun

/* MERR PËRDORUESIN */
$user_id = (int)$_SESSION["user_id"]; // vendos vlerën e user_id

// Merr emrin dhe rolin e përdoruesit
$stmt = $conn->prepare("SELECT emri, roli FROM users WHERE id = ?"); // përgatit kërkesën SQL
$stmt->bind_param("i", $user_id); // lidh vlerat me kërkesën
$stmt->execute(); // ekzekuton kërkesën
$perdoruesi = $stmt->get_result()->fetch_assoc(); // lexon rreshtin nga rezultati
$stmt->close(); // mbyll kërkesën

if (!$perdoruesi) { // kontrollon kushtin
    // Mbyll sesionin
    session_destroy(); // menaxhon sesionin e përdoruesit
    header("Location: login.php"); // ridrejton te faqja tjetër
    exit; // ndalon skriptin
} // mbyll bllokun

$emri = $perdoruesi["emri"] ?? "Përdorues"; // vendos vlerën e emri
$roli = mb_strtolower(trim($perdoruesi["roli"] ?? ""), "UTF-8"); // vendos vlerën e roli

/* KONTROLLI I ROLEVE */
$eshteAdmin = in_array($roli, [ // vendos vlerën e eshteAdmin
    "administrator", // instruksion PHP
    "admin" // instruksion PHP
], true); // instruksion PHP

$eshtePunetor = in_array($roli, [ // vendos vlerën e eshtePunetor
    "punetor", // instruksion PHP
    "punetor/e", // instruksion PHP
    "punëtor", // instruksion PHP
    "punëtor/e", // instruksion PHP
    "puntor", // instruksion PHP
    "puntor/e" // instruksion PHP
], true); // instruksion PHP

if (!$eshteAdmin && !$eshtePunetor) { // kontrollon kushtin
    http_response_code(403); // instruksion PHP
    exit("Nuk ke leje për të menaxhuar librat."); // ndalon skriptin
} // mbyll bllokun

$mesazhi = ""; // vendos vlerën e mesazhi
$llojiMesazhit = "success"; // vendos vlerën e llojiMesazhit

/* SIGURO DOSJEN UPLOADS */
$dosja = __DIR__ . "/uploads/kopertina/"; // vendos vlerën e dosja

if (!is_dir($dosja)) { // kontrollon kushtin
    mkdir($dosja, 0755, true); // instruksion PHP
} // mbyll bllokun

/* SIGURIA E TEKSTIT */
function h($v) { // funksioni h
    return htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8"); // kthen rezultatin
} // mbyll bllokun

/* SHTO LIBËR */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["shto"])) { // kontrollon kushtin

    $titulli = trim($_POST["titulli"] ?? ""); // vendos vlerën e titulli
    $autori = trim($_POST["autori"] ?? ""); // vendos vlerën e autori
    $kategoria = trim($_POST["kategoria"] ?? ""); // vendos vlerën e kategoria
    $sasia = (int)($_POST["sasia"] ?? 0); // vendos vlerën e sasia
    $kopertina = ""; // vendos vlerën e kopertina

    if ( // kontrollon kushtin
        $titulli === "" || // vendos vlerën e titulli
        $autori === "" || // vendos vlerën e autori
        $kategoria === "" || // vendos vlerën e kategoria
        $sasia < 0 // instruksion PHP
    ) { // instruksion PHP
        $mesazhi = "Plotëso të gjitha fushat saktë."; // vendos vlerën e mesazhi
        $llojiMesazhit = "error"; // vendos vlerën e llojiMesazhit
    } else { // rasti përndryshe

        $ngarkimiOK = true; // vendos vlerën e ngarkimiOK

        if ( // kontrollon kushtin
            isset($_FILES["kopertina"]) && // instruksion PHP
            $_FILES["kopertina"]["error"] !== UPLOAD_ERR_NO_FILE // instruksion PHP
        ) { // instruksion PHP
            if ($_FILES["kopertina"]["error"] !== UPLOAD_ERR_OK) { // kontrollon kushtin
                $mesazhi = "Ngarkimi i kopertinës dështoi."; // vendos vlerën e mesazhi
                $llojiMesazhit = "error"; // vendos vlerën e llojiMesazhit
                $ngarkimiOK = false; // vendos vlerën e ngarkimiOK
            } else { // rasti përndryshe
                $tmp = $_FILES["kopertina"]["tmp_name"]; // vendos vlerën e tmp
                $info = getimagesize($tmp); // vendos vlerën e info

                $mime = $info["mime"] ?? ""; // vendos vlerën e mime

                $lejohen = [ // vendos vlerën e lejohen
                    "image/jpeg" => "jpg", // çift çelës dhe vlerë
                    "image/png" => "png", // çift çelës dhe vlerë
                    "image/webp" => "webp" // çift çelës dhe vlerë
                ]; // mbyll bllokun

                if (!$info || !isset($lejohen[$mime])) { // kontrollon kushtin
                    $mesazhi = "Kopertina duhet të jetë JPG, PNG ose WEBP."; // vendos vlerën e mesazhi
                    $llojiMesazhit = "error"; // vendos vlerën e llojiMesazhit
                    $ngarkimiOK = false; // vendos vlerën e ngarkimiOK

                } elseif ($_FILES["kopertina"]["size"] > 3 * 1024 * 1024) { // kontrollon kushtin tjetër
                    $mesazhi = "Kopertina nuk duhet të jetë më e madhe se 3 MB."; // vendos vlerën e mesazhi
                    $llojiMesazhit = "error"; // vendos vlerën e llojiMesazhit
                    $ngarkimiOK = false; // vendos vlerën e ngarkimiOK

                } else { // rasti përndryshe
                    $emriSkedarit = "libri_" . // vendos vlerën e emriSkedarit
                        bin2hex(random_bytes(8)) . "." . // instruksion PHP
                        $lejohen[$mime]; // instruksion PHP

                    // Ruaj kopertinën në server
                    if (move_uploaded_file($tmp, $dosja . $emriSkedarit)) { // kontrollon kushtin
                        $kopertina = "uploads/kopertina/" . $emriSkedarit; // vendos vlerën e kopertina
                    } else { // rasti përndryshe
                        $mesazhi = "Nuk u ruajt kopertina."; // vendos vlerën e mesazhi
                        $llojiMesazhit = "error"; // vendos vlerën e llojiMesazhit
                        $ngarkimiOK = false; // vendos vlerën e ngarkimiOK
                    } // mbyll bllokun
                } // mbyll bllokun
            } // mbyll bllokun
        } // mbyll bllokun

        if ($ngarkimiOK) { // kontrollon kushtin
            $stmt = $conn->prepare( // përgatit kërkesën SQL
                "INSERT INTO books
                (titulli, autori, kategoria, sasia, kopertina)
                VALUES (?, ?, ?, ?, ?)" // instruksion PHP
            ); // mbyll bllokun

            if ($stmt) { // kontrollon kushtin
                $stmt->bind_param( // lidh vlerat me kërkesën
                    "sssis", // instruksion PHP
                    $titulli, // instruksion PHP
                    $autori, // instruksion PHP
                    $kategoria, // instruksion PHP
                    $sasia, // instruksion PHP
                    $kopertina // instruksion PHP
                ); // mbyll bllokun

                if ($stmt->execute()) { // ekzekuton kërkesën
                    $mesazhi = "Libri u shtua me sukses!"; // vendos vlerën e mesazhi
                } else { // rasti përndryshe
                    $mesazhi = "Gabim gjatë ruajtjes: " . $stmt->error; // vendos vlerën e mesazhi
                    $llojiMesazhit = "error"; // vendos vlerën e llojiMesazhit
                } // mbyll bllokun

                $stmt->close(); // mbyll kërkesën
            } else { // rasti përndryshe
                $mesazhi = "Gabim gjatë përgatitjes së kërkesës."; // vendos vlerën e mesazhi
                $llojiMesazhit = "error"; // vendos vlerën e llojiMesazhit
            } // mbyll bllokun
        } // mbyll bllokun
    } // mbyll bllokun
} // mbyll bllokun

/* NDRYSHO LIBËR */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["ndrysho"])) { // kontrollon kushtin

    $id = (int)($_POST["id"] ?? 0); // vendos vlerën e id
    $titulli = trim($_POST["titulli"] ?? ""); // vendos vlerën e titulli
    $autori = trim($_POST["autori"] ?? ""); // vendos vlerën e autori
    $kategoria = trim($_POST["kategoria"] ?? ""); // vendos vlerën e kategoria
    $sasia = (int)($_POST["sasia"] ?? 0); // vendos vlerën e sasia

    if ( // kontrollon kushtin
        $id <= 0 || // instruksion PHP
        $titulli === "" || // vendos vlerën e titulli
        $autori === "" || // vendos vlerën e autori
        $kategoria === "" || // vendos vlerën e kategoria
        $sasia < 0 // instruksion PHP
    ) { // instruksion PHP
        $mesazhi = "Të dhënat e librit nuk janë të sakta."; // vendos vlerën e mesazhi
        $llojiMesazhit = "error"; // vendos vlerën e llojiMesazhit
    } else { // rasti përndryshe
        $stmt = $conn->prepare( // përgatit kërkesën SQL
            "UPDATE books
             SET titulli = ?, autori = ?, kategoria = ?, sasia = ?
             WHERE id = ?" // kushti i filtrimit
        ); // mbyll bllokun

        $stmt->bind_param( // lidh vlerat me kërkesën
            "sssii", // instruksion PHP
            $titulli, // instruksion PHP
            $autori, // instruksion PHP
            $kategoria, // instruksion PHP
            $sasia, // instruksion PHP
            $id // instruksion PHP
        ); // mbyll bllokun

        if ($stmt->execute() && $stmt->affected_rows >= 0) { // ekzekuton kërkesën
            $mesazhi = "Libri u ndryshua me sukses!"; // vendos vlerën e mesazhi
        } else { // rasti përndryshe
            $mesazhi = "Gabim gjatë ndryshimit të librit."; // vendos vlerën e mesazhi
            $llojiMesazhit = "error"; // vendos vlerën e llojiMesazhit
        } // mbyll bllokun

        $stmt->close(); // mbyll kërkesën

        // Kopertina e re (opsionale)
        $skedari = $_FILES["kopertina_re"] ?? null; // fotografia e zgjedhur
        if ($skedari && $skedari["error"] !== UPLOAD_ERR_NO_FILE) { // a u zgjodh fotografi
            $info = $skedari["error"] === UPLOAD_ERR_OK ? getimagesize($skedari["tmp_name"]) : false; // kontrollo që është foto
            $llojet = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"]; // formatet e lejuara
            $tipi = $info["mime"] ?? ""; // formati i skedarit
            $emriRi = "uploads/kopertina/libri_" . bin2hex(random_bytes(8)) . "." . ($llojet[$tipi] ?? ""); // emër unik

            if (isset($llojet[$tipi]) && $skedari["size"] <= 3 * 1024 * 1024
                && move_uploaded_file($skedari["tmp_name"], __DIR__ . "/" . $emriRi)) { // ruaj foton
                $q = $conn->prepare("SELECT kopertina FROM books WHERE id = ?"); // gjej kopertinën e vjetër
                $q->bind_param("i", $id);
                $q->execute();
                $vjeter = $q->get_result()->fetch_assoc()["kopertina"] ?? "";
                $q = $conn->prepare("UPDATE books SET kopertina = ? WHERE id = ?"); // ruaj kopertinën e re
                $q->bind_param("si", $emriRi, $id);
                $q->execute();
                // fshij vetëm fotot e ngarkuara më parë, jo ato të koleksionit
                if (strpos($vjeter, "uploads/kopertina/libri_") === 0 && is_file(__DIR__ . "/" . $vjeter)) unlink(__DIR__ . "/" . $vjeter);
            } else { // fotoja nuk pranohet
                $mesazhi = "Kopertina nuk u ndryshua: lejohet JPG, PNG ose WEBP deri në 3 MB.";
                $llojiMesazhit = "error";
            }
        }
    } // mbyll bllokun
} // mbyll bllokun

/* FSHI LIBËR - VETËM ADMINISTRATORI */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["fshij"])) { // kontrollon kushtin

    if (!$eshteAdmin) { // kontrollon kushtin
        http_response_code(403); // instruksion PHP
        exit("Vetëm administratori mund të fshijë libra."); // ndalon skriptin
    } // mbyll bllokun

    $id = (int)($_POST["id"] ?? 0); // vendos vlerën e id

    if ($id > 0) { // kontrollon kushtin
        $stmt = $conn->prepare( // përgatit kërkesën SQL
            "SELECT kopertina FROM books WHERE id = ?" // lexon të dhëna nga databaza
        ); // mbyll bllokun

        $stmt->bind_param("i", $id); // lidh vlerat me kërkesën
        $stmt->execute(); // ekzekuton kërkesën
        $libri = $stmt->get_result()->fetch_assoc(); // lexon rreshtin nga rezultati
        $stmt->close(); // mbyll kërkesën

        if ($libri) { // kontrollon kushtin
            $stmt = $conn->prepare( // përgatit kërkesën SQL
                "SELECT COUNT(*) AS total
                 FROM borrowings
                 WHERE book_id = ? AND statusi <> 'kthyer'" // kushti i filtrimit
            ); // mbyll bllokun

            $stmt->bind_param("i", $id); // lidh vlerat me kërkesën
            $stmt->execute(); // ekzekuton kërkesën

            $aktiv = (int)( // vendos vlerën e aktiv
                $stmt->get_result()->fetch_assoc()["total"] ?? 0 // lexon rreshtin nga rezultati
            ); // mbyll bllokun

            $stmt->close(); // mbyll kërkesën

            if ($aktiv > 0) { // kontrollon kushtin
                $mesazhi = "Ky libër ka huazime aktive dhe nuk mund të fshihet."; // vendos vlerën e mesazhi
                $llojiMesazhit = "error"; // vendos vlerën e llojiMesazhit
            } else { // rasti përndryshe
                $stmt = $conn->prepare( // përgatit kërkesën SQL
                    "DELETE FROM books WHERE id = ?" // fshin të dhëna
                ); // mbyll bllokun

                $stmt->bind_param("i", $id); // lidh vlerat me kërkesën

                // Databaza mund ta refuzojë fshirjen kur libri ka histori huazimesh
                try { $uFshi = $stmt->execute() && $stmt->affected_rows > 0; } // ekzekuton kërkesën
                catch (mysqli_sql_exception $e) { $uFshi = false; } // kap gabimin

                if ($uFshi) { // kontrollon kushtin
                    if (!empty($libri["kopertina"])) { // kontrollon kushtin
                        $rruga = __DIR__ . "/" . $libri["kopertina"]; // vendos vlerën e rruga

                        if (is_file($rruga)) { // kontrollon kushtin
                            unlink($rruga); // instruksion PHP
                        } // mbyll bllokun
                    } // mbyll bllokun

                    $mesazhi = "Libri u fshi me sukses!"; // vendos vlerën e mesazhi
                } else { // rasti përndryshe
                    $mesazhi = "Libri nuk mund të fshihet."; // vendos vlerën e mesazhi
                    $llojiMesazhit = "error"; // vendos vlerën e llojiMesazhit
                } // mbyll bllokun

                $stmt->close(); // mbyll kërkesën
            } // mbyll bllokun
        } else { // rasti përndryshe
            $mesazhi = "Libri nuk u gjet."; // vendos vlerën e mesazhi
            $llojiMesazhit = "error"; // vendos vlerën e llojiMesazhit
        } // mbyll bllokun
    } // mbyll bllokun
} // mbyll bllokun


/* SHTO KOLEKSIONIN FILLESTAR - ekzekutohet vetëm për titujt që mungojnë */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["shto_koleksion"])) { // kontrollon kushtin
    if (!$eshteAdmin) { // kontrollon kushtin
        http_response_code(403); // instruksion PHP
        exit("Vetëm administratori mund të shtojë koleksionin fillestar."); // ndalon skriptin
    } // mbyll bllokun
    // Koleksioni fillestar i librave
    $koleksioni = [ // vendos vlerën e koleksioni
        ["Kronikë në gur","Ismail Kadare","Roman",2,"uploads/kopertina/koleksion_01.svg"], // element i listës
        ["Prilli i thyer","Ismail Kadare","Roman",2,"uploads/kopertina/koleksion_02.svg"], // element i listës
        ["Gjenerali i ushtrisë së vdekur","Ismail Kadare","Roman",2,"uploads/kopertina/koleksion_03.svg"], // element i listës
        ["Lahuta e Malcis","Gjergj Fishta","Klasikë",2,"uploads/kopertina/koleksion_04.svg"], // element i listës
        ["Bagëti e Bujqësi","Naim Frashëri","Poezi",2,"uploads/kopertina/koleksion_05.svg"], // element i listës
        ["The Little Prince","Antoine de Saint-Exupéry","Fantazi",2,"uploads/kopertina/koleksion_06.svg"], // element i listës
        ["Harry Potter and the Philosopher's Stone","J. K. Rowling","Fantazi",3,"uploads/kopertina/koleksion_07.svg"], // element i listës
        ["The Hobbit","J. R. R. Tolkien","Fantazi",2,"uploads/kopertina/koleksion_08.svg"], // element i listës
        ["Pride and Prejudice","Jane Austen","Romantikë",2,"uploads/kopertina/koleksion_09.svg"], // element i listës
        ["Jane Eyre","Charlotte Brontë","Romantikë",2,"uploads/kopertina/koleksion_10.svg"], // element i listës
        ["Romeo and Juliet","William Shakespeare","Romantikë",2,"uploads/kopertina/koleksion_11.svg"], // element i listës
        ["The Alchemist","Paulo Coelho","Roman",2,"uploads/kopertina/koleksion_12.svg"], // element i listës
        ["Atomic Habits","James Clear","Zhvillim personal",2,"uploads/kopertina/koleksion_13.svg"], // element i listës
        ["The 7 Habits of Highly Effective People","Stephen R. Covey","Zhvillim personal",1,"uploads/kopertina/koleksion_14.svg"], // element i listës
        ["A Brief History of Time","Stephen Hawking","Shkencë",1,"uploads/kopertina/koleksion_15.svg"], // element i listës
        ["The Diary of a Young Girl","Anne Frank","Biografi",2,"uploads/kopertina/koleksion_16.svg"], // element i listës
        ["Momo","Michael Ende","Fantazi",2,"uploads/kopertina/koleksion_17.svg"], // element i listës
        ["Emil und die Detektive","Erich Kästner","Aventurë",1,"uploads/kopertina/koleksion_18.svg"], // element i listës
        ["Pallati i ëndrrave","Ismail Kadare","Roman",2,"uploads/kopertina/koleksion_19.svg"], // element i listës
        ["Kështjella","Ismail Kadare","Roman",2,"uploads/kopertina/koleksion_20.svg"], // element i listës
        ["Sikur t'isha djalë","Haki Stërmilli","Roman",2,"uploads/kopertina/koleksion_21.svg"], // element i listës
        ["Lumi i vdekur","Jakov Xoxa","Roman",2,"uploads/kopertina/koleksion_22.svg"], // element i listës
        ["Njeriu me top","Dritëro Agolli","Roman",2,"uploads/kopertina/koleksion_23.svg"], // element i listës
        ["Andrra e jetës","Ndre Mjeda","Poezi",2,"uploads/kopertina/koleksion_24.svg"], // element i listës
        ["Vargjet e lira","Migjeni","Poezi",2,"uploads/kopertina/koleksion_25.svg"], // element i listës
        ["To Kill a Mockingbird","Harper Lee","Klasikë",2,"uploads/kopertina/koleksion_26.svg"], // element i listës
        ["1984","George Orwell","Klasikë",2,"uploads/kopertina/koleksion_27.svg"], // element i listës
        ["Animal Farm","George Orwell","Klasikë",2,"uploads/kopertina/koleksion_28.svg"], // element i listës
        ["The Great Gatsby","F. Scott Fitzgerald","Klasikë",2,"uploads/kopertina/koleksion_29.svg"], // element i listës
        ["Wuthering Heights","Emily Brontë","Romantikë",2,"uploads/kopertina/koleksion_30.svg"], // element i listës
        ["Emma","Jane Austen","Romantikë",2,"uploads/kopertina/koleksion_31.svg"], // element i listës
        ["The Lion, the Witch and the Wardrobe","C. S. Lewis","Fantazi",2,"uploads/kopertina/koleksion_32.svg"], // element i listës
        ["Alice's Adventures in Wonderland","Lewis Carroll","Fantazi",2,"uploads/kopertina/koleksion_33.svg"], // element i listës
        ["Treasure Island","Robert Louis Stevenson","Aventurë",2,"uploads/kopertina/koleksion_34.svg"], // element i listës
        ["Robinson Crusoe","Daniel Defoe","Aventurë",2,"uploads/kopertina/koleksion_35.svg"], // element i listës
        ["The Adventures of Tom Sawyer","Mark Twain","Aventurë",2,"uploads/kopertina/koleksion_36.svg"], // element i listës
        ["Around the World in Eighty Days","Jules Verne","Aventurë",2,"uploads/kopertina/koleksion_37.svg"], // element i listës
        ["Cosmos","Carl Sagan","Shkencë",2,"uploads/kopertina/koleksion_38.svg"], // element i listës
        ["The Selfish Gene","Richard Dawkins","Shkencë",2,"uploads/kopertina/koleksion_39.svg"], // element i listës
        ["Long Walk to Freedom","Nelson Mandela","Biografi",2,"uploads/kopertina/koleksion_40.svg"], // element i listës
        ["Steve Jobs","Walter Isaacson","Biografi",2,"uploads/kopertina/koleksion_41.svg"], // element i listës
        ["Mindset","Carol S. Dweck","Zhvillim personal",2,"uploads/kopertina/koleksion_42.svg"], // element i listës
        ["Die Verwandlung","Franz Kafka","Klasikë",2,"uploads/kopertina/koleksion_43.svg"], // element i listës
        ["Faust","Johann Wolfgang von Goethe","Klasikë",2,"uploads/kopertina/koleksion_44.svg"], // element i listës
        ["Die unendliche Geschichte","Michael Ende","Fantazi",2,"uploads/kopertina/koleksion_45.svg"], // element i listës
        ["Tintenherz","Cornelia Funke","Fantazi",2,"uploads/kopertina/koleksion_46.svg"], // element i listës
        ["Siddhartha","Hermann Hesse","Roman",2,"uploads/kopertina/koleksion_47.svg"], // element i listës
        ["Der Vorleser","Bernhard Schlink","Roman",2,"uploads/kopertina/koleksion_48.svg"], // element i listës
        ["Das fliegende Klassenzimmer","Erich Kästner","Aventurë",2,"uploads/kopertina/koleksion_49.svg"], // element i listës
        ["Die Leiden des jungen Werthers","Johann Wolfgang von Goethe","Romantikë",2,"uploads/kopertina/koleksion_50.svg"], // element i listës
        ["Kush e solli Doruntinën","Ismail Kadare","Roman",2,"uploads/kopertina/koleksion_51.svg"], // element i listës
        ["Persuasion","Jane Austen","Romantikë",2,"uploads/kopertina/koleksion_52.svg"], // element i listës
        ["Eragon","Christopher Paolini","Fantazi",2,"uploads/kopertina/koleksion_53.svg"], // element i listës
        ["The Call of the Wild","Jack London","Aventurë",2,"uploads/kopertina/koleksion_54.svg"], // element i listës
        ["Don Quixote","Miguel de Cervantes","Klasikë",2,"uploads/kopertina/koleksion_55.svg"], // element i listës
        ["Lulet e verës","Naim Frashëri","Poezi",2,"uploads/kopertina/koleksion_56.svg"], // element i listës
        ["On the Origin of Species","Charles Darwin","Shkencë",2,"uploads/kopertina/koleksion_57.svg"], // element i listës
        ["Becoming","Michelle Obama","Biografi",2,"uploads/kopertina/koleksion_58.svg"], // element i listës
        ["How to Win Friends and Influence People","Dale Carnegie","Zhvillim personal",2,"uploads/kopertina/koleksion_59.svg"] // element i listës
    ]; // mbyll bllokun
    $shtuar = 0; // vendos vlerën e shtuar
    try { // provon veprimin
        $kontrollo = $conn->prepare("SELECT id FROM books WHERE titulli = ? LIMIT 1"); // përgatit kërkesën SQL
        $shto = $conn->prepare("INSERT INTO books (titulli, autori, kategoria, sasia, kopertina) VALUES (?, ?, ?, ?, ?)"); // përgatit kërkesën SQL
        foreach ($koleksioni as $item) { // përsërit për çdo element
            [$titulliSeed,$autoriSeed,$kategoriSeed,$sasiaSeed,$coverSeed] = $item; // element i listës
            $kontrollo->bind_param("s", $titulliSeed); // lidh vlerat me kërkesën
            $kontrollo->execute(); // ekzekuton kërkesën
            if ($kontrollo->get_result()->num_rows === 0) { // kontrollon kushtin
                $shto->bind_param("sssis", $titulliSeed, $autoriSeed, $kategoriSeed, $sasiaSeed, $coverSeed); // lidh vlerat me kërkesën
                if ($shto->execute()) $shtuar++; // ekzekuton kërkesën
            } // mbyll bllokun
        } // mbyll bllokun
        $ndrysho = $conn->prepare("UPDATE books SET kopertina = ? WHERE titulli = ? AND (kopertina IS NULL OR kopertina = '' OR kopertina LIKE 'https://covers.openlibrary.org/%')"); // përgatit kërkesën SQL
        foreach ($koleksioni as $item) { // përsërit për çdo element
            $ndrysho->bind_param("ss", $item[4], $item[0]); // lidh vlerat me kërkesën
            $ndrysho->execute(); // ekzekuton kërkesën
        } // mbyll bllokun
        $ndrysho->close(); // mbyll kërkesën
        $kontrollo->close(); // mbyll kërkesën
        $shto->close(); // mbyll kërkesën
        $mesazhi = "Koleksioni u kontrollua. U shtuan $shtuar libra të rinj; titujt ekzistues u ruajtën."; // vendos vlerën e mesazhi
    } catch (Throwable $e) { // kap gabimin
        $mesazhi = "Nuk u shtua koleksioni. Kontrollo strukturën e tabelës books."; // vendos vlerën e mesazhi
        $llojiMesazhit = "error"; // vendos vlerën e llojiMesazhit
    } // mbyll bllokun
} // mbyll bllokun

/* KËRKIMI */
$kerko = trim($_GET["kerko"] ?? ""); // vendos vlerën e kerko

if ($kerko !== "") { // kontrollon kushtin
    $like = "%" . $kerko . "%"; // vendos vlerën e like

    $stmt = $conn->prepare( // përgatit kërkesën SQL
        "SELECT id, titulli, autori, kategoria, sasia, kopertina
         FROM books
         WHERE titulli LIKE ?
         OR autori LIKE ?
         OR kategoria LIKE ?
         ORDER BY id DESC" // renditja
    ); // mbyll bllokun

    $stmt->bind_param("sss", $like, $like, $like); // lidh vlerat me kërkesën

} else { // rasti përndryshe
    $stmt = $conn->prepare( // përgatit kërkesën SQL
        "SELECT id, titulli, autori, kategoria, sasia, kopertina
         FROM books
         ORDER BY id DESC" // renditja
    ); // mbyll bllokun
} // mbyll bllokun

$stmt->execute(); // ekzekuton kërkesën
$librat = $stmt->get_result(); // vendos vlerën e librat
?> <!-- tekst ose element i faqes -->

<!DOCTYPE html> <!-- dokument HTML5 -->
<html lang="sq"> <!-- tekst ose element i faqes -->
<head> <!-- koka e dokumentit -->
<meta charset="UTF-8"> <!-- të dhëna për shfletuesin -->
<meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- të dhëna për shfletuesin -->
<title>Menaxho librat | Biblioteka Ime</title> <!-- titulli i skedës -->

<style> /* fillojnë stilet */
* { /* stil për * */
    margin: 0; /* hapësira jashtë */
    padding: 0; /* hapësira brenda */
    box-sizing: border-box; /* veti e stilit */
    font-family: Arial, sans-serif; /* shkronjat */
} /* mbyll rregullin */

body { /* stil për body */
    background: #f3f6fb; /* sfondi */
    color: #102442; /* ngjyra e tekstit */
} /* mbyll rregullin */

header { /* stil për header */
    background: linear-gradient(120deg, #102442, #173f70); /* sfondi */
    padding: 18px 5%; /* hapësira brenda */
    display: flex; /* mënyra e shfaqjes */
    justify-content: space-between; /* veti e stilit */
    align-items: center; /* veti e stilit */
    flex-wrap: wrap; /* rreshtimi */
    gap: 15px; /* veti e stilit */
    border-bottom: 4px solid #d8b66a; /* korniza */
} /* mbyll rregullin */

.logo { /* stil për .logo */
    color: white; /* ngjyra e tekstit */
    font-size: 23px; /* shkronjat */
    font-weight: bold; /* shkronjat */
} /* mbyll rregullin */

.logo span { /* stil për .logo span */
    color: #d8b66a; /* ngjyra e tekstit */
} /* mbyll rregullin */

nav { /* stil për nav */
    display: flex; /* mënyra e shfaqjes */
    gap: 10px; /* veti e stilit */
    flex-wrap: wrap; /* rreshtimi */
} /* mbyll rregullin */

nav a { /* stil për nav a */
    color: #102442; /* ngjyra e tekstit */
    background: #d8b66a; /* sfondi */
    text-decoration: none; /* stili i tekstit */
    padding: 10px 15px; /* hapësira brenda */
    border-radius: 8px; /* korniza */
    font-weight: bold; /* shkronjat */
} /* mbyll rregullin */

nav a:hover { /* stil për nav a:hover */
    background: #f0d58b; /* sfondi */
} /* mbyll rregullin */

.container { /* stil për .container */
    width: 92%; /* gjerësia */
    max-width: 1200px; /* veti e stilit */
    margin: 35px auto; /* hapësira jashtë */
} /* mbyll rregullin */

.heading { /* stil për .heading */
    margin-bottom: 25px; /* hapësira jashtë */
} /* mbyll rregullin */

.heading h1 { /* stil për .heading h1 */
    font-size: 29px; /* shkronjat */
    margin-bottom: 8px; /* hapësira jashtë */
} /* mbyll rregullin */

.heading p { /* stil për .heading p */
    color: #68778a; /* ngjyra e tekstit */
} /* mbyll rregullin */

.panel { /* stil për .panel */
    background: white; /* sfondi */
    padding: 25px; /* hapësira brenda */
    border-radius: 15px; /* korniza */
    box-shadow: 0 5px 20px rgba(0,0,0,.06); /* hija */
    margin-bottom: 30px; /* hapësira jashtë */
} /* mbyll rregullin */

.panel h2 { /* stil për .panel h2 */
    margin-bottom: 20px; /* hapësira jashtë */
} /* mbyll rregullin */

.form-grid { /* stil për .form-grid */
    display: grid; /* mënyra e shfaqjes */
    grid-template-columns: repeat(2, 1fr); /* rrjeta */
    gap: 16px; /* veti e stilit */
} /* mbyll rregullin */

.field { /* stil për .field */
    display: flex; /* mënyra e shfaqjes */
    flex-direction: column; /* rreshtimi */
    gap: 8px; /* veti e stilit */
} /* mbyll rregullin */

.field label { /* stil për .field label */
    font-weight: bold; /* shkronjat */
    font-size: 14px; /* shkronjat */
} /* mbyll rregullin */

.field input { /* stil për .field input */
    width: 100%; /* gjerësia */
    padding: 12px; /* hapësira brenda */
    border: 1px solid #d5deea; /* korniza */
    border-radius: 8px; /* korniza */
    outline: none; /* veti e stilit */
} /* mbyll rregullin */

.field input:focus { /* stil për .field input:focus */
    border-color: #28649b; /* korniza */
} /* mbyll rregullin */

.full { /* stil për .full */
    grid-column: 1 / -1; /* rrjeta */
} /* mbyll rregullin */

.btn { /* stil për .btn */
    display: inline-block; /* mënyra e shfaqjes */
    border: none; /* korniza */
    border-radius: 8px; /* korniza */
    padding: 11px 17px; /* hapësira brenda */
    font-weight: bold; /* shkronjat */
    cursor: pointer; /* veti e stilit */
    text-decoration: none; /* stili i tekstit */
    transition: .2s; /* animimi */
} /* mbyll rregullin */

.btn-gold { /* stil për .btn-gold */
    background: #d8b66a; /* sfondi */
    color: #102442; /* ngjyra e tekstit */
} /* mbyll rregullin */

.btn-gold:hover { /* stil për .btn-gold:hover */
    background: #c6a04b; /* sfondi */
} /* mbyll rregullin */

.btn-blue { /* stil për .btn-blue */
    background: #173f70; /* sfondi */
    color: white; /* ngjyra e tekstit */
} /* mbyll rregullin */

.btn-blue:hover { /* stil për .btn-blue:hover */
    background: #28649b; /* sfondi */
} /* mbyll rregullin */

.btn-red { /* stil për .btn-red */
    background: #c83e4d; /* sfondi */
    color: white; /* ngjyra e tekstit */
} /* mbyll rregullin */

.btn-red:hover { /* stil për .btn-red:hover */
    background: #a92e3b; /* sfondi */
} /* mbyll rregullin */

.message { /* stil për .message */
    padding: 14px 17px; /* hapësira brenda */
    border-radius: 9px; /* korniza */
    margin-bottom: 22px; /* hapësira jashtë */
    font-weight: bold; /* shkronjat */
} /* mbyll rregullin */

.success { /* stil për .success */
    background: #e4f7eb; /* sfondi */
    color: #176536; /* ngjyra e tekstit */
} /* mbyll rregullin */

.error { /* stil për .error */
    background: #fde8e8; /* sfondi */
    color: #a32626; /* ngjyra e tekstit */
} /* mbyll rregullin */

.search { /* stil për .search */
    display: flex; /* mënyra e shfaqjes */
    gap: 10px; /* veti e stilit */
    margin-bottom: 22px; /* hapësira jashtë */
} /* mbyll rregullin */

.search input { /* stil për .search input */
    flex: 1; /* rreshtimi */
    min-width: 0; /* veti e stilit */
    padding: 12px; /* hapësira brenda */
    border: 1px solid #d5deea; /* korniza */
    border-radius: 8px; /* korniza */
} /* mbyll rregullin */

.books { /* stil për .books */
    display: grid; /* mënyra e shfaqjes */
    grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); /* rrjeta */
    gap: 20px; /* veti e stilit */
} /* mbyll rregullin */

.book { /* stil për .book */
    background: white; /* sfondi */
    border: 1px solid #e1e7ef; /* korniza */
    border-radius: 14px; /* korniza */
    overflow: hidden; /* veti e stilit */
    box-shadow: 0 5px 17px rgba(0,0,0,.05); /* hija */
} /* mbyll rregullin */

.cover { /* stil për .cover */
    height: 230px; /* lartësia */
    background: #eaf0f7; /* sfondi */
    display: flex; /* mënyra e shfaqjes */
    align-items: center; /* veti e stilit */
    justify-content: center; /* veti e stilit */
    overflow: hidden; /* veti e stilit */
} /* mbyll rregullin */

.cover img { /* stil për .cover img */
    width: 100%; /* gjerësia */
    height: 100%; /* lartësia */
    object-fit: contain; /* veti e stilit */
} /* mbyll rregullin */

.no-cover { /* stil për .no-cover */
    color: #718096; /* ngjyra e tekstit */
    font-size: 45px; /* shkronjat */
} /* mbyll rregullin */

.book-info { /* stil për .book-info */
    padding: 18px; /* hapësira brenda */
} /* mbyll rregullin */

.book-info h3 { /* stil për .book-info h3 */
    margin-bottom: 9px; /* hapësira jashtë */
    font-size: 18px; /* shkronjat */
} /* mbyll rregullin */

.book-info p { /* stil për .book-info p */
    color: #68778a; /* ngjyra e tekstit */
    font-size: 14px; /* shkronjat */
    margin-bottom: 7px; /* hapësira jashtë */
} /* mbyll rregullin */

.book-actions { /* stil për .book-actions */
    display: flex; /* mënyra e shfaqjes */
    gap: 8px; /* veti e stilit */
    margin-top: 15px; /* hapësira jashtë */
    flex-wrap: wrap; /* rreshtimi */
} /* mbyll rregullin */

.book-actions form { /* stil për .book-actions form */
    margin: 0; /* hapësira jashtë */
} /* mbyll rregullin */

.empty { /* stil për .empty */
    background: white; /* sfondi */
    padding: 30px; /* hapësira brenda */
    border-radius: 12px; /* korniza */
    text-align: center; /* stili i tekstit */
    color: #68778a; /* ngjyra e tekstit */
    grid-column: 1 / -1; /* rrjeta */
} /* mbyll rregullin */

@media(max-width: 650px) { /* stile sipas madhësisë së ekranit */
    header { /* stil për header */
        justify-content: center; /* veti e stilit */
        text-align: center; /* stili i tekstit */
    } /* mbyll rregullin */

    nav { /* stil për nav */
        justify-content: center; /* veti e stilit */
    } /* mbyll rregullin */

    .form-grid { /* stil për .form-grid */
        grid-template-columns: 1fr; /* rrjeta */
    } /* mbyll rregullin */

    .full { /* stil për .full */
        grid-column: auto; /* rrjeta */
    } /* mbyll rregullin */

    .search { /* stil për .search */
        flex-direction: column; /* rreshtimi */
    } /* mbyll rregullin */

    .heading h1 { /* stil për .heading h1 */
        font-size: 24px; /* shkronjat */
    } /* mbyll rregullin */
} /* mbyll rregullin */

/* Biblioteka Ime — pamje e unifikuar */
body{font-family:Inter,'DM Sans',Arial,sans-serif!important;background:#f5f3ed!important;color:#172235!important;line-height:1.6} /* stil për body */
header{background:rgba(21,28,44,.98)!important;border:0!important;border-bottom:1px solid rgba(201,180,122,.35)!important;padding:14px clamp(20px,6vw,90px)!important;min-height:82px;box-shadow:0 8px 28px rgba(0,0,0,.12)} /* stil për header */
.logo{color:#c9b47a!important;font-size:15px!important;letter-spacing:.14em} /* stil për .logo */
.logo span{color:#f4f1e9!important} /* stil për .logo span */
nav a{background:transparent!important;color:#e8e8e4!important;border:1px solid transparent;border-radius:4px!important;font-size:12px;padding:10px 13px!important} /* stil për nav a */
nav a:hover{color:#c9b47a!important;background:rgba(255,255,255,.06)!important;border-color:rgba(201,180,122,.25)} /* stil për nav a:hover */
.container{max-width:1240px;margin:48px auto!important} /* stil për .container */
.heading{padding:36px 40px;border-radius:8px;background:linear-gradient(115deg,#151c2c,#203b4a);color:#f4f1e9;box-shadow:0 18px 45px rgba(18,31,48,.12)} /* stil për .heading */
.heading h1{font-family:'Playfair Display',Georgia,serif;font-size:clamp(30px,4vw,46px);color:#f4f1e9} /* stil për .heading h1 */
.heading p{color:#c0c9d1} /* stil për .heading p */
.panel{border:1px solid #e5e2d9!important;border-radius:8px!important;box-shadow:0 12px 35px rgba(18,31,48,.06)!important;padding:28px!important} /* stil për .panel */
.panel h2{font-family:'Playfair Display',Georgia,serif;color:#172235} /* stil për .panel h2 */
.field label{font-size:12px;letter-spacing:.04em;color:#465266} /* stil për .field label */
.field input,.search input{border:1px solid #d9d8d1!important;border-radius:4px!important;background:#fff;padding:13px!important} /* stil për .field input,.search input */
.field input:focus,.search input:focus{border-color:#1fa8a8!important;outline:2px solid rgba(31,168,168,.12)} /* stil për .field input:focus,.search input:focus */
.btn{border-radius:4px!important;padding:12px 18px!important} /* stil për .btn */
.btn-gold{background:#c9b47a!important;color:#172235!important} /* stil për .btn-gold */
.btn-gold:hover{background:#ddc994!important} /* stil për .btn-gold:hover */
.btn-blue{background:#1fa8a8!important;color:#102331!important} /* stil për .btn-blue */
.btn-blue:hover{background:#53c7c4!important} /* stil për .btn-blue:hover */
.btn-red{background:#a9444e!important} /* stil për .btn-red */
.books{grid-template-columns:repeat(auto-fit,minmax(220px,1fr))!important;gap:18px!important} /* stil për .books */
.book{border:1px solid #e5e2d9!important;border-radius:7px!important;box-shadow:0 10px 28px rgba(18,31,48,.06)!important} /* stil për .book */
.cover{height:250px!important;background:#eeece5!important} /* stil për .cover */
.cover img{object-fit:contain!important;padding:10px} /* stil për .cover img */
.book-info h3{font-family:'Playfair Display',Georgia,serif} /* stil për .book-info h3 */
.seed-panel{display:flex;align-items:center;justify-content:space-between;gap:20px;flex-wrap:wrap;background:#202d42!important;color:#f4f1e9} /* stil për .seed-panel */
.seed-panel h2{color:#f4f1e9} /* stil për .seed-panel h2 */
.seed-panel p{color:#bdc5ce;font-size:13px} /* stil për .seed-panel p */
.message{border-radius:5px} /* stil për .message */
@media(max-width:650px){.heading{padding:25px 22px}.container{margin:25px auto!important}header{justify-content:space-between!important}} /* stile sipas madhësisë së ekranit */

</style> <!-- mbyll elementin style -->
<link rel="preconnect" href="https://fonts.googleapis.com"> <!-- lidh stilet ose fontet -->
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@500;700&display=swap" rel="stylesheet"> <!-- lidh stilet ose fontet -->
<link rel="stylesheet" href="theme.css?v=1"> <!-- lidh stilet ose fontet -->
</head> <!-- mbyll elementin head -->

<body> <!-- trupi i faqes -->

<header> <!-- koka e dokumentit -->
    <div class="logo">📚 Biblioteka <span>Ime</span></div> <!-- kuti përmbajtjeje -->

    <nav> <!-- menyja -->
        <a href="dashboard.php">Paneli</a> <!-- link -->
        <a href="explorimilibrat.php">Eksploro librat</a> <!-- link -->
        <a href="logout.php">Dil</a> <!-- link -->
    </nav> <!-- mbyll elementin nav -->
</header> <!-- mbyll elementin header -->

<main class="container"> <!-- përmbajtja kryesore -->

    <div class="heading"> <!-- kuti përmbajtjeje -->
        <h1>📚 Menaxhimi i librave</h1> <!-- titull -->
        <p> <!-- paragraf -->
            Përshëndetje, <?= h($emri) ?>! <!-- tekst ose element i faqes -->
            Këtu mund t'i menaxhosh librat e bibliotekës. <!-- tekst ose element i faqes -->
        </p> <!-- mbyll elementin p -->
        <p> <!-- paragraf -->
            Roli: <?= $eshteAdmin ? "Administrator" : "Punëtor" ?> <!-- tekst ose element i faqes -->
        </p> <!-- mbyll elementin p -->
    </div> <!-- mbyll elementin div -->

    <?php if ($mesazhi !== ""): ?> <!-- fillon kodi PHP -->
        <div class="message <?= $llojiMesazhit === "error" ? "error" : "success" ?>"> <!-- kuti përmbajtjeje -->
            <?= h($mesazhi) ?> <!-- tekst ose element i faqes -->
        </div> <!-- mbyll elementin div -->
    <?php endif; ?> <!-- fillon kodi PHP -->

    <!-- SHTO LIBËR -->
    <section class="panel"> <!-- seksion i faqes -->
        <h2>➕ Shto libër të ri</h2> <!-- titull -->

        <form method="POST" enctype="multipart/form-data"> <!-- formular -->
<?= csrf_fusha() ?> <!-- tekst ose element i faqes -->
            <div class="form-grid"> <!-- kuti përmbajtjeje -->

                <div class="field"> <!-- kuti përmbajtjeje -->
                    <label>Titulli i librit</label> <!-- etiketë e fushës -->
                    <input type="text" name="titulli" required maxlength="255"> <!-- fushë për të dhëna -->
                </div> <!-- mbyll elementin div -->

                <div class="field"> <!-- kuti përmbajtjeje -->
                    <label>Autori</label> <!-- etiketë e fushës -->
                    <input type="text" name="autori" required maxlength="255"> <!-- fushë për të dhëna -->
                </div> <!-- mbyll elementin div -->

                <div class="field"> <!-- kuti përmbajtjeje -->
                    <label>Kategoria</label> <!-- etiketë e fushës -->
                    <input type="text" name="kategoria" list="kategorite" required maxlength="150"> <!-- fushë për të dhëna -->
                </div> <!-- mbyll elementin div -->

                <div class="field"> <!-- kuti përmbajtjeje -->
                    <label>Sasia</label> <!-- etiketë e fushës -->
                    <input type="number" name="sasia" min="0" value="1" required> <!-- fushë për të dhëna -->
                </div> <!-- mbyll elementin div -->

                <div class="field full"> <!-- kuti përmbajtjeje -->
                    <label>Kopertina (JPG, PNG ose WEBP)</label> <!-- etiketë e fushës -->
                    <input type="file" name="kopertina" accept=".jpg,.jpeg,.png,.webp"> <!-- fushë për të dhëna -->
                </div> <!-- mbyll elementin div -->

                <div class="full"> <!-- kuti përmbajtjeje -->
                    <button type="submit" name="shto" class="btn btn-gold"> <!-- buton -->
                        + Shto librin <!-- tekst ose element i faqes -->
                    </button> <!-- mbyll elementin button -->
                </div> <!-- mbyll elementin div -->

            </div> <!-- mbyll elementin div -->
        </form> <!-- mbyll elementin form -->
    </section> <!-- mbyll elementin section -->

    <?php if ($eshteAdmin): ?> <!-- fillon kodi PHP -->
    <section class="panel seed-panel"> <!-- seksion i faqes -->
        <div><h2>✦ Koleksioni fillestar</h2><p>Shto libra shqip, anglisht dhe gjermanisht me kopertina. Titujt që ekzistojnë nuk dublikohen.</p></div> <!-- titull -->
        <form method="POST" data-konfirmo="Të shtohen librat e koleksionit fillestar?"> <!-- formular -->
<?= csrf_fusha() ?> <!-- tekst ose element i faqes -->
            <button type="submit" name="shto_koleksion" class="btn btn-gold">+ Shto 59 libra</button> <!-- buton -->
        </form> <!-- mbyll elementin form -->
    </section> <!-- mbyll elementin section -->
    <?php endif; ?> <!-- fillon kodi PHP -->

    <!-- LISTA E LIBRAVE -->
    <section class="panel"> <!-- seksion i faqes -->
        <h2>📖 Librat e bibliotekës</h2> <!-- titull -->

        <form method="GET" class="search"> <!-- formular -->
            <input
                type="text"
                name="kerko"
                placeholder="Kërko sipas titullit, autorit ose kategorisë..."
                value="<?= h($kerko) ?>"
            > <!-- tekst ose element i faqes -->

            <button type="submit" class="btn btn-blue">Kërko</button> <!-- buton -->
            <a href="book.php" class="btn btn-gold">Pastro</a> <!-- link -->
        </form> <!-- mbyll elementin form -->

        <div class="books"> <!-- kuti përmbajtjeje -->

            <?php if ($librat->num_rows > 0): ?> <!-- fillon kodi PHP -->

                <?php while ($libri = $librat->fetch_assoc()): ?> <!-- fillon kodi PHP -->

                    <article class="book"> <!-- kartë përmbajtjeje -->

                        <div class="cover"> <!-- kuti përmbajtjeje -->
                            <?php // fillon kodi PHP
                            $kop = trim($libri["kopertina"] ?? ""); // vendos vlerën e kop
                            $kopPath = __DIR__ . "/" . $kop; // vendos vlerën e kopPath
                            $kopEshteUrl = filter_var($kop, FILTER_VALIDATE_URL) && in_array(parse_url($kop, PHP_URL_SCHEME), ["http", "https"], true); // vendos vlerën e kopEshteUrl
                            ?> <!-- tekst ose element i faqes -->

                            <?php if ($kop !== "" && ($kopEshteUrl || is_file($kopPath))): ?> <!-- fillon kodi PHP -->
                                <img src="<?= h($kop) ?>" alt="Kopertina e librit" onerror="this.style.display='none';"> <!-- fotografi -->
                            <?php else: ?> <!-- fillon kodi PHP -->
                                <div class="no-cover">📚</div> <!-- kuti përmbajtjeje -->
                            <?php endif; ?> <!-- fillon kodi PHP -->
                        </div> <!-- mbyll elementin div -->

                        <div class="book-info"> <!-- kuti përmbajtjeje -->
                            <h3><?= h($libri["titulli"]) ?></h3> <!-- titull -->

                            <p> <!-- paragraf -->
                                <strong>Autori:</strong> <!-- tekst ose element i faqes -->
                                <?= h($libri["autori"]) ?> <!-- tekst ose element i faqes -->
                            </p> <!-- mbyll elementin p -->

                            <p> <!-- paragraf -->
                                <strong>Kategoria:</strong> <!-- tekst ose element i faqes -->
                                <?= h($libri["kategoria"]) ?> <!-- tekst ose element i faqes -->
                            </p> <!-- mbyll elementin p -->

                            <p> <!-- paragraf -->
                                <strong>Sasia:</strong> <!-- tekst ose element i faqes -->
                                <?= (int)$libri["sasia"] ?> <!-- tekst ose element i faqes -->
                            </p> <!-- mbyll elementin p -->

                            <div class="book-actions"> <!-- kuti përmbajtjeje -->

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
                                > <!-- tekst ose element i faqes -->
                                    Ndrysho <!-- tekst ose element i faqes -->
                                </button> <!-- mbyll elementin button -->

                                <?php if ($eshteAdmin): ?> <!-- fillon kodi PHP -->
                                    <form
                                        method="POST"
                                        data-konfirmo="A je i sigurt që dëshiron ta fshish këtë libër?"
                                    > <!-- tekst ose element i faqes -->
<?= csrf_fusha() ?> <!-- tekst ose element i faqes -->
                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int)$libri["id"] ?>"
                                        > <!-- tekst ose element i faqes -->

                                        <button
                                            type="submit"
                                            name="fshij"
                                            class="btn btn-red"
                                        > <!-- tekst ose element i faqes -->
                                            Fshij <!-- tekst ose element i faqes -->
                                        </button> <!-- mbyll elementin button -->
                                    </form> <!-- mbyll elementin form -->
                                <?php endif; ?> <!-- fillon kodi PHP -->

                            </div> <!-- mbyll elementin div -->
                        </div> <!-- mbyll elementin div -->

                    </article> <!-- mbyll elementin article -->

                <?php endwhile; ?> <!-- fillon kodi PHP -->

            <?php else: ?> <!-- fillon kodi PHP -->

                <div class="empty"> <!-- kuti përmbajtjeje -->
                    Nuk u gjet asnjë libër. <!-- tekst ose element i faqes -->
                </div> <!-- mbyll elementin div -->

            <?php endif; ?> <!-- fillon kodi PHP -->

        </div> <!-- mbyll elementin div -->
    </section> <!-- mbyll elementin section -->

</main> <!-- mbyll elementin main -->

<!-- MODALI PËR NDRYSHIM -->
<div id="editModal" style="
    display:none;
    position:fixed;
    inset:0;
    background:rgba(0,0,0,.65);
    z-index:999;
    padding:20px;
    overflow:auto;
"> <!-- tekst ose element i faqes -->
    <div style="
        background:white;
        max-width:550px;
        margin:40px auto;
        padding:25px;
        border-radius:15px;
    "> <!-- tekst ose element i faqes -->
        <h2 style="margin-bottom:20px;">✏️ Ndrysho librin</h2> <!-- titull -->

        <form method="POST" enctype="multipart/form-data"> <!-- formular -->
<?= csrf_fusha() ?> <!-- tekst ose element i faqes -->
            <input type="hidden" name="id" id="edit_id"> <!-- fushë për të dhëna -->

            <div class="field" style="margin-bottom:14px;"> <!-- fusha për kopertinë -->
                <label>Kopertina e re (lëre bosh nëse s’ndryshon)</label>
                <input type="file" name="kopertina_re" accept=".jpg,.jpeg,.png,.webp">
            </div>

            <div class="field" style="margin-bottom:14px;"> <!-- kuti përmbajtjeje -->
                <label>Titulli</label> <!-- etiketë e fushës -->
                <input type="text" name="titulli" id="edit_titulli" required> <!-- fushë për të dhëna -->
            </div> <!-- mbyll elementin div -->

            <div class="field" style="margin-bottom:14px;"> <!-- kuti përmbajtjeje -->
                <label>Autori</label> <!-- etiketë e fushës -->
                <input type="text" name="autori" id="edit_autori" required> <!-- fushë për të dhëna -->
            </div> <!-- mbyll elementin div -->

            <div class="field" style="margin-bottom:14px;"> <!-- kuti përmbajtjeje -->
                <label>Kategoria</label> <!-- etiketë e fushës -->
                <input type="text" name="kategoria" list="kategorite" id="edit_kategoria" required> <!-- fushë për të dhëna -->
            </div> <!-- mbyll elementin div -->

            <div class="field" style="margin-bottom:20px;"> <!-- kuti përmbajtjeje -->
                <label>Sasia</label> <!-- etiketë e fushës -->
                <input type="number" name="sasia" id="edit_sasia" min="0" required> <!-- fushë për të dhëna -->
            </div> <!-- mbyll elementin div -->

            <button type="submit" name="ndrysho" class="btn btn-gold"> <!-- buton -->
                Ruaj ndryshimet <!-- tekst ose element i faqes -->
            </button> <!-- mbyll elementin button -->

            <button
                type="button"
                class="btn btn-red"
                onclick="mbyllNdryshimin()"
            > <!-- tekst ose element i faqes -->
                Mbyll <!-- tekst ose element i faqes -->
            </button> <!-- mbyll elementin button -->
        </form> <!-- mbyll elementin form -->
    </div> <!-- mbyll elementin div -->
</div> <!-- mbyll elementin div -->

<datalist id="kategorite"><option value="Roman"><option value="Romantikë"><option value="Fantazi"><option value="Aventurë"><option value="Klasikë"><option value="Poezi"><option value="Shkencë"><option value="Biografi"><option value="Zhvillim personal"></datalist> <!-- opsion i listës -->
<script> // skripti JavaScript
function hapNdryshimin(id, titulli, autori, kategoria, sasia) { // funksion
    document.getElementById("edit_id").value = id; // vendos vlerën në fushë
    document.getElementById("edit_titulli").value = titulli; // vendos vlerën në fushë
    document.getElementById("edit_autori").value = autori; // vendos vlerën në fushë
    document.getElementById("edit_kategoria").value = kategoria; // vendos vlerën në fushë
    document.getElementById("edit_sasia").value = sasia; // vendos vlerën në fushë

    document.getElementById("editModal").style.display = "block"; // vendos vlerën në fushë
} // mbyll bllokun

function mbyllNdryshimin() { // funksion
    document.getElementById("editModal").style.display = "none"; // vendos vlerën në fushë
} // mbyll bllokun

window.addEventListener("click", function(event) { // funksion
    const modal = document.getElementById("editModal"); // variabla modal

    if (event.target === modal) { // kontrollon kushtin
        mbyllNdryshimin(); // instruksion JavaScript
    } // mbyll bllokun
}); // mbyll bllokun
</script> <!-- mbyll elementin script -->

<p style="text-align:center;font-size:12px">Kopertinat: <a href="https://openlibrary.org">Open Library</a></p> <!-- paragraf -->
<script src="covers.js?v=1"></script> <!-- skripti JavaScript -->
<script src="konfirmo.js?v=1"></script>
</body> <!-- mbyll elementin body -->
</html> <!-- mbyll elementin html -->

<?php // fillon kodi PHP
$stmt->close(); // mbyll kërkesën
?> <!-- tekst ose element i faqes -->
