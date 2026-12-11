<?php // fillon kodi PHP
if (session_status() === PHP_SESSION_NONE) { // menaxhon sesionin e përdoruesit
    session_start(); // menaxhon sesionin e përdoruesit
} // mbyll bllokun

// Lidhja me databazën
require_once "db.php"; // përfshin skedarin e nevojshëm
require_once "siguria.php"; // funksionet e përbashkëta
tabela_vleresimeve($conn); // siguro tabelën e vlerësimeve

// Pa kyçje -> kthehu te login
if (!isset($_SESSION["user_id"])) { // kontrollon kushtin
    header("Location: login.php"); // ridrejton te faqja tjetër
    exit; // ndalon skriptin
} // mbyll bllokun

$user_id = (int)$_SESSION["user_id"]; // vendos vlerën e user_id

/* Merr të dhënat e përdoruesit nga databaza */
$stmt = $conn->prepare( // përgatit kërkesën SQL
    "SELECT emri, roli FROM users WHERE id = ?" // lexon të dhëna nga databaza
); // mbyll bllokun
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
$roli = strtolower(trim($perdoruesi["roli"] ?? "")); // vendos vlerën e roli

$eshteAdmin = in_array($roli, [ // vendos vlerën e eshteAdmin
    "administrator", // instruksion PHP
    "admin" // instruksion PHP
], true); // instruksion PHP

$eshteNxenes = in_array($roli, [ // vendos vlerën e eshteNxenes
    "nxenes/e", // instruksion PHP
    "nxenes", // instruksion PHP
    "nxënës", // instruksion PHP
    "nxënës/e" // instruksion PHP
], true); // instruksion PHP

$_SESSION["emri"] = $emri; // vendos vlerën e _SESSION
$_SESSION["roli"] = $roli; // vendos vlerën e _SESSION

$mesazhi = ""; // vendos vlerën e mesazhi
$llojiMesazhit = ""; // vendos vlerën e llojiMesazhit

// Pastron tekstin para shfaqjes (mbrojtje XSS)
function h($vlera) { // funksioni h
    return htmlspecialchars((string)$vlera, ENT_QUOTES, "UTF-8"); // kthen rezultatin
} // mbyll bllokun

/* CSRF */
if (empty($_SESSION["csrf_token"])) { // kontrollon kushtin
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32)); // vendos vlerën e _SESSION
} // mbyll bllokun

/* REZERVIMI - VETËM NXËNËSIT */
if ($_SERVER["REQUEST_METHOD"] === "POST" && // kontrollon kushtin
    ($_POST["action"] ?? "") === "rezervo") { // instruksion PHP

    if (!$eshteNxenes) { // kontrollon kushtin
        $mesazhi = "Vetëm nxënësit mund të rezervojnë libra."; // vendos vlerën e mesazhi
        $llojiMesazhit = "gabim"; // vendos vlerën e llojiMesazhit

    } elseif ( // kontrollon kushtin tjetër
        !hash_equals( // instruksion PHP
            $_SESSION["csrf_token"], // instruksion PHP
            $_POST["csrf_token"] ?? "" // instruksion PHP
        ) // mbyll bllokun
    ) { // instruksion PHP
        $mesazhi = "Kërkesa nuk është e vlefshme. Rifresko faqen."; // vendos vlerën e mesazhi
        $llojiMesazhit = "gabim"; // vendos vlerën e llojiMesazhit

    } else { // rasti përndryshe

        $libri_id = (int)($_POST["libri_id"] ?? 0); // vendos vlerën e libri_id
        $ditet = (int)($_POST["ditet"] ?? 0); // vendos vlerën e ditet

        if ($libri_id <= 0 || $ditet < 1 || $ditet > 7) { // kontrollon kushtin
            $mesazhi = "Të dhënat e rezervimit nuk janë të vlefshme."; // vendos vlerën e mesazhi
            $llojiMesazhit = "gabim"; // vendos vlerën e llojiMesazhit

        } else { // rasti përndryshe

            $filloi = false; // vendos vlerën e filloi

            try { // provon veprimin
                // Transaksion: ose ruhen të gjitha ndryshimet, ose asnjë
                $conn->begin_transaction(); // fillon transaksionin
                $filloi = true; // vendos vlerën e filloi

                $stmt = $conn->prepare( // përgatit kërkesën SQL
                    "SELECT id, sasia FROM books WHERE id = ? FOR UPDATE" // lexon të dhëna nga databaza
                ); // mbyll bllokun
                $stmt->bind_param("i", $libri_id); // lidh vlerat me kërkesën
                $stmt->execute(); // ekzekuton kërkesën
                $libri = $stmt->get_result()->fetch_assoc(); // lexon rreshtin nga rezultati
                $stmt->close(); // mbyll kërkesën

                if (!$libri) { // kontrollon kushtin
                    throw new Exception("Ky libër nuk ekziston."); // ngre një gabim
                } // mbyll bllokun

                if ((int)$libri["sasia"] <= 0) { // kontrollon kushtin
                    throw new Exception("Ky libër nuk ka kopje të lira."); // ngre një gabim
                } // mbyll bllokun

                $stmt = $conn->prepare( // përgatit kërkesën SQL
                    "SELECT id FROM borrowings
                     WHERE user_id = ?
                     AND book_id = ?
                     AND statusi IN (
                         'rezervuar',
                         'huazuar',
                         'kerkese_kthimi'
                     )
                     LIMIT 1" // instruksion PHP
                ); // mbyll bllokun

                $stmt->bind_param("ii", $user_id, $libri_id); // lidh vlerat me kërkesën
                $stmt->execute(); // ekzekuton kërkesën

                $ekziston = $stmt->get_result()->num_rows > 0; // vendos vlerën e ekziston
                $stmt->close(); // mbyll kërkesën

                if ($ekziston) { // kontrollon kushtin
                    throw new Exception( // ngre një gabim
                        "Ti tashmë e ke rezervuar ose huazuar këtë libër." // instruksion PHP
                    ); // mbyll bllokun
                } // mbyll bllokun

                $stmt = $conn->prepare( // përgatit kërkesën SQL
                    "UPDATE books SET sasia = sasia - 1
                     WHERE id = ? AND sasia > 0" // kushti i filtrimit
                ); // mbyll bllokun

                $stmt->bind_param("i", $libri_id); // lidh vlerat me kërkesën
                $stmt->execute(); // ekzekuton kërkesën

                if ($stmt->affected_rows !== 1) { // kontrollon kushtin
                    throw new Exception("Nuk ka kopje të lira."); // ngre një gabim
                } // mbyll bllokun

                $stmt->close(); // mbyll kërkesën

                $stmt = $conn->prepare( // përgatit kërkesën SQL
                    "INSERT INTO borrowings
                    (user_id, book_id, data_huazimit, data_kthimit, statusi)
                    VALUES (
                        ?, ?,
                        CURDATE(),
                        DATE_ADD(CURDATE(), INTERVAL ? DAY),
                        'rezervuar'
                    )" // instruksion PHP
                ); // mbyll bllokun

                $stmt->bind_param("iii", $user_id, $libri_id, $ditet); // lidh vlerat me kërkesën
                $stmt->execute(); // ekzekuton kërkesën
                $stmt->close(); // mbyll kërkesën

                // Ruaj ndryshimet
                $conn->commit(); // ruan ndryshimet
                $filloi = false; // vendos vlerën e filloi

                $mesazhi = "Libri u rezervua me sukses për $ditet ditë!"; // vendos vlerën e mesazhi
                $llojiMesazhit = "sukses"; // vendos vlerën e llojiMesazhit

            } catch (Throwable $e) { // kap gabimin

                if ($filloi) { // kontrollon kushtin
                    // Anulo ndryshimet kur ka gabim
                    $conn->rollback(); // anulon ndryshimet
                } // mbyll bllokun

                $mesazhi = "Gabim gjatë rezervimit: " . $e->getMessage(); // vendos vlerën e mesazhi
                $llojiMesazhit = "gabim"; // vendos vlerën e llojiMesazhit
            } // mbyll bllokun
        } // mbyll bllokun
    } // mbyll bllokun
} // mbyll bllokun

/* KATEGORITË DHE FILTRIMI */
$kerko = trim((string)($_GET["kerko"] ?? "")); // vendos vlerën e kerko
$kategoriaZgjedhur = trim((string)($_GET["kategoria"] ?? "")); // vendos vlerën e kategoriaZgjedhur
// Kategoritë në shqip, anglisht, gjermanisht
$kategorite = [ // vendos vlerën e kategorite
    "Roman" => ["sq"=>"Roman","en"=>"Novel","de"=>"Roman"], // çift çelës dhe vlerë
    "Romantikë" => ["sq"=>"Romantikë","en"=>"Romance","de"=>"Liebesroman"], // çift çelës dhe vlerë
    "Fantazi" => ["sq"=>"Fantazi","en"=>"Fantasy","de"=>"Fantasy"], // çift çelës dhe vlerë
    "Aventurë" => ["sq"=>"Aventurë","en"=>"Adventure","de"=>"Abenteuer"], // çift çelës dhe vlerë
    "Klasikë" => ["sq"=>"Klasikë","en"=>"Classics","de"=>"Klassiker"], // çift çelës dhe vlerë
    "Poezi" => ["sq"=>"Poezi","en"=>"Poetry","de"=>"Lyrik"], // çift çelës dhe vlerë
    "Shkencë" => ["sq"=>"Shkencë","en"=>"Science","de"=>"Wissenschaft"], // çift çelës dhe vlerë
    "Biografi" => ["sq"=>"Biografi","en"=>"Biography","de"=>"Biografie"], // çift çelës dhe vlerë
    "Zhvillim personal" => ["sq"=>"Zhvillim personal","en"=>"Personal development","de"=>"Persönliche Entwicklung"] // çift çelës dhe vlerë
]; // mbyll bllokun
$validCategory = array_key_exists($kategoriaZgjedhur, $kategorite); // vendos vlerën e validCategory
if ($kerko !== "" && $validCategory) { // kontrollon kushtin
    $like = "%" . $kerko . "%"; // vendos vlerën e like
    $stmt = $conn->prepare("SELECT id,titulli,autori,kategoria,sasia,kopertina FROM books WHERE (titulli LIKE ? OR autori LIKE ? OR kategoria LIKE ?) AND kategoria = ? ORDER BY id DESC"); // përgatit kërkesën SQL
    $stmt->bind_param("ssss", $like, $like, $like, $kategoriaZgjedhur); // lidh vlerat me kërkesën
    $stmt->execute(); $result = $stmt->get_result(); // ekzekuton kërkesën
} elseif ($kerko !== "") { // kontrollon kushtin tjetër
    $like = "%" . $kerko . "%"; // vendos vlerën e like
    $stmt = $conn->prepare("SELECT id,titulli,autori,kategoria,sasia,kopertina FROM books WHERE titulli LIKE ? OR autori LIKE ? OR kategoria LIKE ? ORDER BY id DESC"); // përgatit kërkesën SQL
    $stmt->bind_param("sss", $like, $like, $like); // lidh vlerat me kërkesën
    $stmt->execute(); $result = $stmt->get_result(); // ekzekuton kërkesën
} elseif ($validCategory) { // kontrollon kushtin tjetër
    $stmt = $conn->prepare("SELECT id,titulli,autori,kategoria,sasia,kopertina FROM books WHERE kategoria = ? ORDER BY id DESC"); // përgatit kërkesën SQL
    $stmt->bind_param("s", $kategoriaZgjedhur); // lidh vlerat me kërkesën
    $stmt->execute(); $result = $stmt->get_result(); // ekzekuton kërkesën
} else { // rasti përndryshe
    $result = $conn->query("SELECT id,titulli,autori,kategoria,sasia,kopertina FROM books ORDER BY id DESC"); // lexon të dhëna nga databaza
} // mbyll bllokun

if (!$result) { // kontrollon kushtin
    die("Gabim gjatë marrjes së librave."); // ndalon skriptin
} // mbyll bllokun
?> <!-- tekst ose element i faqes -->

<!DOCTYPE html> <!-- dokument HTML5 -->
<html lang="sq"> <!-- tekst ose element i faqes -->
<head> <!-- koka e dokumentit -->
<meta charset="UTF-8"> <!-- të dhëna për shfletuesin -->
<meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- të dhëna për shfletuesin -->
<title>Eksploro librat - Biblioteka Ime</title> <!-- titulli i skedës -->

<style> /* fillojnë stilet */
* { /* stil për * */
    margin: 0; /* hapësira jashtë */
    padding: 0; /* hapësira brenda */
    box-sizing: border-box; /* veti e stilit */
} /* mbyll rregullin */

body { /* stil për body */
    font-family: Arial, sans-serif; /* shkronjat */
    background: #f3f6fb; /* sfondi */
    color: #102442; /* ngjyra e tekstit */
} /* mbyll rregullin */

header { /* stil për header */
    background: linear-gradient(120deg, #102442, #173f70); /* sfondi */
    color: white; /* ngjyra e tekstit */
    padding: 18px 5%; /* hapësira brenda */
    display: flex; /* mënyra e shfaqjes */
    justify-content: space-between; /* veti e stilit */
    align-items: center; /* veti e stilit */
    flex-wrap: wrap; /* rreshtimi */
    gap: 15px; /* veti e stilit */
    border-bottom: 4px solid #d8b66a; /* korniza */
} /* mbyll rregullin */

.logo { /* stil për .logo */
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

nav a, /* selektor i grupit */
nav a:visited, /* selektor i grupit */
nav a:active { /* stil për nav a:active */
    color: white !important; /* ngjyra e tekstit */
    text-decoration: none !important; /* stili i tekstit */
    font-weight: bold; /* shkronjat */
    padding: 10px 13px; /* hapësira brenda */
    border-radius: 8px; /* korniza */
    transition: .2s; /* animimi */
} /* mbyll rregullin */

nav a:hover { /* stil për nav a:hover */
    background: #d8b66a; /* sfondi */
    color: #102442 !important; /* ngjyra e tekstit */
} /* mbyll rregullin */

.hero { /* stil për .hero */
    background: /* sfondi */
        linear-gradient(rgba(16,36,66,.90), rgba(16,36,66,.90)), /* selektor i grupit */
        url("images/biblioteka.jpg") center/cover; /* veti e stilit */
    color: white; /* ngjyra e tekstit */
    text-align: center; /* stili i tekstit */
    padding: 65px 20px; /* hapësira brenda */
} /* mbyll rregullin */

.hero h1 { /* stil për .hero h1 */
    font-size: 36px; /* shkronjat */
    margin-bottom: 12px; /* hapësira jashtë */
} /* mbyll rregullin */

.hero p { /* stil për .hero p */
    color: #e1e8f2; /* ngjyra e tekstit */
    line-height: 1.6; /* veti e stilit */
} /* mbyll rregullin */

.container { /* stil për .container */
    width: 92%; /* gjerësia */
    max-width: 1250px; /* veti e stilit */
    margin: 40px auto; /* hapësira jashtë */
} /* mbyll rregullin */

.titulli { /* stil për .titulli */
    text-align: center; /* stili i tekstit */
    margin-bottom: 30px; /* hapësira jashtë */
} /* mbyll rregullin */

.titulli h2 { /* stil për .titulli h2 */
    font-size: 29px; /* shkronjat */
    margin-bottom: 8px; /* hapësira jashtë */
} /* mbyll rregullin */

.titulli p { /* stil për .titulli p */
    color: #64748b; /* ngjyra e tekstit */
} /* mbyll rregullin */

.mesazhi { /* stil për .mesazhi */
    padding: 15px; /* hapësira brenda */
    border-radius: 10px; /* korniza */
    margin-bottom: 25px; /* hapësira jashtë */
    text-align: center; /* stili i tekstit */
    font-weight: bold; /* shkronjat */
} /* mbyll rregullin */

.sukses { /* stil për .sukses */
    background: #d1fae5; /* sfondi */
    color: #065f46; /* ngjyra e tekstit */
} /* mbyll rregullin */

.gabim { /* stil për .gabim */
    background: #fee2e2; /* sfondi */
    color: #991b1b; /* ngjyra e tekstit */
} /* mbyll rregullin */

.librat { /* stil për .librat */
    display: grid; /* mënyra e shfaqjes */
    grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); /* rrjeta */
    gap: 25px; /* veti e stilit */
} /* mbyll rregullin */

.libri { /* stil për .libri */
    background: white; /* sfondi */
    border-radius: 16px; /* korniza */
    overflow: hidden; /* veti e stilit */
    box-shadow: 0 5px 20px rgba(0,0,0,.07); /* hija */
    transition: .3s; /* animimi */
    border: 1px solid #e5eaf1; /* korniza */
} /* mbyll rregullin */

.libri:hover { /* stil për .libri:hover */
    transform: translateY(-6px); /* veti e stilit */
    box-shadow: 0 12px 28px rgba(0,0,0,.12); /* hija */
} /* mbyll rregullin */

.kopertina { /* stil për .kopertina */
    width: 100%; /* gjerësia */
    height: 260px; /* lartësia */
    background: #e8edf5; /* sfondi */
    display: flex; /* mënyra e shfaqjes */
    align-items: center; /* veti e stilit */
    justify-content: center; /* veti e stilit */
    overflow: hidden; /* veti e stilit */
} /* mbyll rregullin */

.kopertina img { /* stil për .kopertina img */
    width: 100%; /* gjerësia */
    height: 100%; /* lartësia */
    object-fit: contain; /* veti e stilit */
} /* mbyll rregullin */

.pa-kopertine { /* stil për .pa-kopertine */
    color: #64748b; /* ngjyra e tekstit */
    font-size: 15px; /* shkronjat */
} /* mbyll rregullin */

.libri-info { /* stil për .libri-info */
    padding: 20px; /* hapësira brenda */
} /* mbyll rregullin */

.libri-info h3 { /* stil për .libri-info h3 */
    font-size: 19px; /* shkronjat */
    margin-bottom: 12px; /* hapësira jashtë */
} /* mbyll rregullin */

.libri-info p { /* stil për .libri-info p */
    color: #64748b; /* ngjyra e tekstit */
    margin-bottom: 8px; /* hapësira jashtë */
    font-size: 14px; /* shkronjat */
} /* mbyll rregullin */

.sasia { /* stil për .sasia */
    margin-top: 13px; /* hapësira jashtë */
    font-weight: bold; /* shkronjat */
    color: #173f70; /* ngjyra e tekstit */
} /* mbyll rregullin */

.zgjedh-ditet { /* stil për .zgjedh-ditet */
    width: 100%; /* gjerësia */
    padding: 12px; /* hapësira brenda */
    margin-top: 15px; /* hapësira jashtë */
    border: 1px solid #d1d9e6; /* korniza */
    border-radius: 9px; /* korniza */
    background: white; /* sfondi */
    color: #102442; /* ngjyra e tekstit */
    font-size: 15px; /* shkronjat */
} /* mbyll rregullin */

.btn-rezervo { /* stil për .btn-rezervo */
    width: 100%; /* gjerësia */
    border: none; /* korniza */
    background: #d8b66a; /* sfondi */
    color: #102442; /* ngjyra e tekstit */
    padding: 13px; /* hapësira brenda */
    border-radius: 9px; /* korniza */
    font-weight: bold; /* shkronjat */
    font-size: 15px; /* shkronjat */
    cursor: pointer; /* veti e stilit */
    margin-top: 12px; /* hapësira jashtë */
    transition: .3s; /* animimi */
} /* mbyll rregullin */

.btn-rezervo:hover { /* stil për .btn-rezervo:hover */
    background: #c5a04e; /* sfondi */
    transform: translateY(-2px); /* veti e stilit */
} /* mbyll rregullin */

.btn-rezervo:disabled { /* stil për .btn-rezervo:disabled */
    background: #cbd5e1; /* sfondi */
    color: #64748b; /* ngjyra e tekstit */
    cursor: not-allowed; /* veti e stilit */
    transform: none; /* veti e stilit */
} /* mbyll rregullin */

.bosh { /* stil për .bosh */
    text-align: center; /* stili i tekstit */
    background: white; /* sfondi */
    padding: 45px 20px; /* hapësira brenda */
    border-radius: 15px; /* korniza */
    color: #64748b; /* ngjyra e tekstit */
    grid-column: 1 / -1; /* rrjeta */
} /* mbyll rregullin */

footer { /* stil për footer */
    background: #102442; /* sfondi */
    color: white; /* ngjyra e tekstit */
    text-align: center; /* stili i tekstit */
    padding: 22px; /* hapësira brenda */
    margin-top: 60px; /* hapësira jashtë */
} /* mbyll rregullin */

@media(max-width: 600px) { /* stile sipas madhësisë së ekranit */
    header { /* stil për header */
        justify-content: center; /* veti e stilit */
        text-align: center; /* stili i tekstit */
    } /* mbyll rregullin */

    nav { /* stil për nav */
        justify-content: center; /* veti e stilit */
    } /* mbyll rregullin */

    .hero h1 { /* stil për .hero h1 */
        font-size: 28px; /* shkronjat */
    } /* mbyll rregullin */

    .container { /* stil për .container */
        width: 94%; /* gjerësia */
    } /* mbyll rregullin */
} /* mbyll rregullin */

/* Unifikim me identitetin vizual të faqes kryesore */
body{font-family:Inter,'DM Sans',Arial,sans-serif!important;background:#f5f3ed!important;color:#172235!important} /* stil për body */
header{background:rgba(21,28,44,.98)!important;border:0!important;border-bottom:1px solid rgba(201,180,122,.35)!important;padding:14px clamp(20px,6vw,90px)!important;min-height:82px;box-shadow:0 8px 28px rgba(0,0,0,.12)} /* stil për header */
.logo{color:#c9b47a!important;font-size:15px!important;letter-spacing:.14em;text-decoration:none} /* stil për .logo */
.logo span{color:#f4f1e9!important} /* stil për .logo span */
nav a,nav a:visited{background:transparent!important;color:#e8e8e4!important;border:1px solid transparent;border-radius:4px!important;font-size:12px} /* stil për nav a,nav a:visited */
nav a:hover{color:#c9b47a!important;background:rgba(255,255,255,.06)!important;border-color:rgba(201,180,122,.25)} /* stil për nav a:hover */
.hero{background:linear-gradient(115deg,rgba(21,28,44,.96),rgba(28,58,72,.92)),url("images/biblioteka.jpg") center/cover!important;text-align:left!important;padding:64px clamp(24px,8vw,110px)!important} /* stil për .hero */
.hero h1{font-family:'Playfair Display',Georgia,serif!important;font-size:clamp(38px,5vw,62px)!important} /* stil për .hero h1 */
.hero p{max-width:650px} /* stil për .hero p */
.container{max-width:1240px!important;margin:42px auto!important} /* stil për .container */
.titulli h2{font-family:'Playfair Display',Georgia,serif!important;font-size:clamp(26px,3vw,38px)!important;color:#172235} /* stil për .titulli h2 */
.titulli p{color:#77808c} /* stil për .titulli p */
.section-kicker{font-size:10px;letter-spacing:.2em;color:#147d82;font-weight:700} /* stil për .section-kicker */
.category-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:13px;margin:26px 0 30px} /* stil për .category-grid */
.category-tile{display:flex;flex-direction:column;gap:5px;padding:19px 18px;background:#fff;border:1px solid #e5e2d9;border-radius:7px;text-decoration:none;box-shadow:0 8px 22px rgba(18,31,48,.04);transition:.2s} /* stil për .category-tile */
.category-tile:hover,.category-tile.selected{transform:translateY(-3px);border-color:#1fa8a8;box-shadow:0 12px 26px rgba(18,31,48,.09)} /* stil për .category-tile:hover,.category-tile.selected */
.category-symbol{font-size:23px;color:#c9b47a;margin-bottom:5px} /* stil për .category-symbol */
.category-tile strong{font-family:'Playfair Display',Georgia,serif;font-size:18px;color:#172235} /* stil për .category-tile strong */
.category-tile>span:last-child{font-size:11px;color:#77808c} /* stil për .category-tile>span:last-child */
.catalog-tools{display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin:24px 0 36px} /* stil për .catalog-tools */
.catalog-search{display:flex;gap:8px;flex:1;min-width:min(100%,340px)} /* stil për .catalog-search */
.catalog-search input{flex:1;min-width:0;padding:13px 15px;border:1px solid #e0ddd4;border-radius:4px;background:white} /* stil për .catalog-search input */
.catalog-search button{border:0;border-radius:4px;background:#1fa8a8;color:#102331;font-weight:700;padding:12px 18px;cursor:pointer} /* stil për .catalog-search button */
.clear-filter{font-size:12px;color:#147d82;font-weight:700} /* stil për .clear-filter */
.results-heading{text-align:left;margin:15px 0 22px} /* stil për .results-heading */
.librat{grid-template-columns:repeat(auto-fit,minmax(230px,1fr))!important;gap:18px!important} /* stil për .librat */
.libri{border:1px solid #e5e2d9!important;border-radius:7px!important;box-shadow:0 10px 28px rgba(18,31,48,.06)!important} /* stil për .libri */
.kopertina{height:270px!important;background:#eeece5!important} /* stil për .kopertina */
.kopertina img{object-fit:contain!important;padding:10px} /* stil për .kopertina img */
.libri-info h3{font-family:'Playfair Display',Georgia,serif!important;color:#172235} /* stil për .libri-info h3 */
.sasia{color:#147d82!important} /* stil për .sasia */
.btn-rezervo{background:#c9b47a!important;color:#172235!important;border-radius:4px!important} /* stil për .btn-rezervo */
.btn-rezervo:hover{background:#ddc994!important} /* stil për .btn-rezervo:hover */
.zgjedh-ditet{border-radius:4px!important} /* stil për .zgjedh-ditet */
footer{background:#151c2c!important;color:#e8e8e4!important} /* stil për footer */
@media(max-width:650px){.hero{text-align:center!important}.catalog-search{flex-direction:column}.catalog-search button{padding:13px}} /* stile sipas madhësisë së ekranit */

</style> <!-- mbyll elementin style -->
<link rel="preconnect" href="https://fonts.googleapis.com"> <!-- lidh stilet ose fontet -->
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@500;700&display=swap" rel="stylesheet"> <!-- lidh stilet ose fontet -->
<link rel="stylesheet" href="theme.css?v=1"> <!-- lidh stilet ose fontet -->
</head> <!-- mbyll elementin head -->

<body> <!-- trupi i faqes -->

<header> <!-- koka e dokumentit -->
    <a class="logo" href="index.php">📚 Biblioteka <span>Ime</span></a> <!-- link -->

    <nav> <!-- menyja -->
        <a href="index.php">Ballina</a> <!-- link -->
        <a href="explorimilibrat.php">Librat</a> <!-- link -->
        <a href="huazimet.php">Huazimet e mia</a> <!-- link -->
        <a href="dashboard.php">Paneli</a> <!-- link -->
        <a href="profile.php">Profili</a> <!-- link -->
        <a href="logout.php">Dil</a> <!-- link -->
    </nav> <!-- mbyll elementin nav -->
</header> <!-- mbyll elementin header -->

<section class="hero"> <!-- seksion i faqes -->
    <h1>Eksploro librat</h1> <!-- titull -->
    <p> <!-- paragraf -->
        Përshëndetje, <?= h($emri) ?>! <!-- tekst ose element i faqes -->
        Gjej librin që dëshiron të lexosh. <!-- tekst ose element i faqes -->
    </p> <!-- mbyll elementin p -->
</section> <!-- mbyll elementin section -->

<main class="container"> <!-- përmbajtja kryesore -->

    <div class="titulli"> <!-- kuti përmbajtjeje -->
        <span class="section-kicker">KOLEKSIONI I BIBLIOTEKËS</span> <!-- tekst i veçuar -->
        <h2><?= $validCategory ? h($kategorite[$kategoriaZgjedhur]["sq"]) : "Eksploro sipas kategorisë" ?></h2> <!-- titull -->
        <p>Hyr në një kategori për të parë librat. Kategoritë shfaqen në shqip, anglisht dhe gjermanisht.</p> <!-- paragraf -->
    </div> <!-- mbyll elementin div -->

    <section class="category-grid"> <!-- seksion i faqes -->
        <?php foreach ($kategorite as $key => $labels): ?> <!-- fillon kodi PHP -->
            <a class="category-tile <?= $kategoriaZgjedhur === $key ? "selected" : "" ?>" href="explorimilibrat.php?kategoria=<?= urlencode($key) ?>"> <!-- link -->
                <span class="category-symbol"><?= $key === "Romantikë" ? "♡" : ($key === "Fantazi" ? "✧" : ($key === "Shkencë" ? "⌘" : "▤")) ?></span> <!-- tekst i veçuar -->
                <strong><?= h($labels["sq"]) ?></strong> <!-- tekst ose element i faqes -->
                <span><?= h($labels["en"]) ?> · <?= h($labels["de"]) ?></span> <!-- tekst i veçuar -->
            </a> <!-- mbyll elementin a -->
        <?php endforeach; ?> <!-- fillon kodi PHP -->
    </section> <!-- mbyll elementin section -->

    <div class="catalog-tools"> <!-- kuti përmbajtjeje -->
        <form method="GET" class="catalog-search"> <!-- formular -->
            <?php if ($validCategory): ?><input type="hidden" name="kategoria" value="<?= h($kategoriaZgjedhur) ?>"><?php endif; ?> <!-- fillon kodi PHP -->
            <input type="search" name="kerko" value="<?= h($kerko) ?>" placeholder="Kërko libër, autor ose kategori..."> <!-- fushë për të dhëna -->
            <button type="submit">Kërko libra →</button> <!-- buton -->
        </form> <!-- mbyll elementin form -->
        <?php if ($validCategory || $kerko !== ""): ?><a class="clear-filter" href="explorimilibrat.php">Shfaq të gjitha kategoritë dhe librat</a><?php endif; ?> <!-- fillon kodi PHP -->
    </div> <!-- mbyll elementin div -->

    <div class="titulli results-heading"> <!-- kuti përmbajtjeje -->
        <h2><?= $validCategory ? "Librat në kategorinë " . h($kategorite[$kategoriaZgjedhur]["sq"]) : "Lista e librave" ?></h2> <!-- titull -->
        <p><?= $eshteAdmin ? "Shiko koleksionin e bibliotekës." : "Zgjidh librin dhe cakto sa ditë dëshiron ta rezervosh." ?></p> <!-- paragraf -->
    </div> <!-- mbyll elementin div -->

    <?php if ($mesazhi !== ""): ?> <!-- fillon kodi PHP -->
        <div class="mesazhi <?= h($llojiMesazhit) ?>"> <!-- kuti përmbajtjeje -->
            <?= h($mesazhi) ?> <!-- tekst ose element i faqes -->
        </div> <!-- mbyll elementin div -->
    <?php endif; ?> <!-- fillon kodi PHP -->

    <?php if ($result->num_rows > 0): ?> <!-- fillon kodi PHP -->

        <div class="librat"> <!-- kuti përmbajtjeje -->

            <?php while ($libri = $result->fetch_assoc()): ?> <!-- fillon kodi PHP -->

                <article class="libri"> <!-- kartë përmbajtjeje -->

                    <div class="kopertina"> <!-- kuti përmbajtjeje -->
                        <?php // fillon kodi PHP
                        $kopertina = trim($libri["kopertina"] ?? ""); // vendos vlerën e kopertina
                        $eshteUrlKopertina = filter_var($kopertina, FILTER_VALIDATE_URL) && in_array(parse_url($kopertina, PHP_URL_SCHEME), ["http", "https"], true); // vendos vlerën e eshteUrlKopertina
                        $rruga = $eshteUrlKopertina ? $kopertina : (strpos($kopertina, "uploads/") === 0 ? $kopertina : "uploads/kopertina/" . rawurlencode(basename($kopertina))); // vendos vlerën e rruga
                        ?> <!-- tekst ose element i faqes -->

                        <?php if ($kopertina !== ""): ?> <!-- fillon kodi PHP -->
                            <img
                                src="<?= h($rruga) ?>"
                                alt="<?= h($libri["titulli"]) ?>"
                                onerror="this.style.display='none'; this.nextElementSibling.style.display='block';"
                            > <!-- tekst ose element i faqes -->
                            <span class="pa-kopertine" style="display:none;"> <!-- tekst i veçuar -->
                                Kopertina nuk u gjet <!-- tekst ose element i faqes -->
                            </span> <!-- mbyll elementin span -->
                        <?php else: ?> <!-- fillon kodi PHP -->
                            <span class="pa-kopertine">Pa kopertinë</span> <!-- tekst i veçuar -->
                        <?php endif; ?> <!-- fillon kodi PHP -->
                    </div> <!-- mbyll elementin div -->

                    <div class="libri-info"> <!-- kuti përmbajtjeje -->

                        <h3><?= h($libri["titulli"]) ?></h3> <!-- titull -->

                        <p> <!-- paragraf -->
                            <strong>Autori:</strong> <!-- tekst ose element i faqes -->
                            <?= h($libri["autori"]) ?> <!-- tekst ose element i faqes -->
                        </p> <!-- mbyll elementin p -->

                        <p> <!-- paragraf -->
                            <strong>Kategoria:</strong> <!-- tekst ose element i faqes -->
                            <?= h($libri["kategoria"]) ?> <!-- tekst ose element i faqes -->
                        </p> <!-- mbyll elementin p -->

                        <div class="sasia"> <!-- kuti përmbajtjeje -->
                            Kopje të lira: <?= (int)$libri["sasia"] ?> <!-- tekst ose element i faqes -->
                        </div> <!-- mbyll elementin div -->

                        <?php // mesatarja e yjeve për këtë libër
                        $q = $conn->prepare("SELECT ROUND(AVG(yje),1) m, COUNT(*) n FROM vleresimet WHERE book_id = ?");
                        $q->bind_param("i", $libri["id"]);
                        $q->execute();
                        $v = $q->get_result()->fetch_assoc();
                        ?>
                        <div style="color:#b77f0d"><?= $v["n"] ? "★ " . h($v["m"]) . " / 5 (" . (int)$v["n"] . ")" : "☆ Pa vlerësime" ?></div> <!-- vlerësimi -->

                        <?php if ($eshteNxenes): ?> <!-- fillon kodi PHP -->

                            <?php if ((int)$libri["sasia"] > 0): ?> <!-- fillon kodi PHP -->

                                <form method="POST" action="explorimilibrat.php"> <!-- formular -->

                                    <input type="hidden" name="csrf_token"
                                           value="<?= h($_SESSION["csrf_token"]) ?>"> <!-- tekst ose element i faqes -->

                                    <input type="hidden" name="libri_id"
                                           value="<?= (int)$libri["id"] ?>"> <!-- tekst ose element i faqes -->

                                    <label for="ditet-<?= (int)$libri["id"] ?>"> <!-- etiketë e fushës -->
                                        Sa ditë dëshiron ta rezervosh? <!-- tekst ose element i faqes -->
                                    </label> <!-- mbyll elementin label -->

                                    <select
                                        name="ditet"
                                        id="ditet-<?= (int)$libri["id"] ?>"
                                        class="zgjedh-ditet"
                                        required
                                    > <!-- tekst ose element i faqes -->
                                        <?php for ($i = 1; $i <= 7; $i++): ?> <!-- fillon kodi PHP -->
                                            <option value="<?= $i ?>" <?= $i === 7 ? "selected" : "" ?>> <!-- opsion i listës -->
                                                <?= $i ?> ditë <!-- tekst ose element i faqes -->
                                            </option> <!-- mbyll elementin option -->
                                        <?php endfor; ?> <!-- fillon kodi PHP -->
                                    </select> <!-- mbyll elementin select -->

                                    <button
                                        type="submit"
                                        name="action"
                                        value="rezervo"
                                        class="btn-rezervo"
                                    > <!-- tekst ose element i faqes -->
                                        🔖 Rezervo librin <!-- tekst ose element i faqes -->
                                    </button> <!-- mbyll elementin button -->

                                </form> <!-- mbyll elementin form -->

                            <?php else: ?> <!-- fillon kodi PHP -->

                                <button class="btn-rezervo" disabled> <!-- buton -->
                                    Nuk ka kopje të lira <!-- tekst ose element i faqes -->
                                </button> <!-- mbyll elementin button -->

                            <?php endif; ?> <!-- fillon kodi PHP -->

                        <?php elseif ($eshteAdmin): ?> <!-- fillon kodi PHP -->

                            <p style="margin-top:15px;color:#173f70;font-weight:bold;"> <!-- paragraf -->
                                Pamja e administratorit <!-- tekst ose element i faqes -->
                            </p> <!-- mbyll elementin p -->

                        <?php endif; ?> <!-- fillon kodi PHP -->

                    </div> <!-- mbyll elementin div -->
                </article> <!-- mbyll elementin article -->

            <?php endwhile; ?> <!-- fillon kodi PHP -->

        </div> <!-- mbyll elementin div -->

    <?php else: ?> <!-- fillon kodi PHP -->

        <div class="bosh"> <!-- kuti përmbajtjeje -->
            <h2>Nuk ka libra të regjistruar</h2> <!-- titull -->
            <p>Kur të shtohen libra, ata do të shfaqen këtu.</p> <!-- paragraf -->
        </div> <!-- mbyll elementin div -->

    <?php endif; ?> <!-- fillon kodi PHP -->

</main> <!-- mbyll elementin main -->

<footer> <!-- fundi i faqes -->
    © <?= date("Y") ?> Biblioteka Ime - Të gjitha të drejtat e rezervuara. <!-- tekst ose element i faqes -->
</footer> <!-- mbyll elementin footer -->

<p style="text-align:center;font-size:12px">Kopertinat: <a href="https://openlibrary.org">Open Library</a></p> <!-- paragraf -->
<script src="covers.js?v=1"></script> <!-- skripti JavaScript -->
</body> <!-- mbyll elementin body -->
</html> <!-- mbyll elementin html -->
