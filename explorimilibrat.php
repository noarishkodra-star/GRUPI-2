<?php
// Ky është skedari PHP që përpunon sesionin, rezervimet dhe shfaqjen e librave.
// Kontrollon nëse sesioni PHP është aktiv; nëse jo, e nis atë.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// E përfshin lidhjen me databazën vetëm një herë.
require_once "db.php";

// Nëse përdoruesi nuk është i kyçur, e ridrejton te faqja e kyçjes.
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Merr ID-në e përdoruesit nga sesioni dhe e kthen në numër të plotë.
$user_id = (int)$_SESSION["user_id"];

/* Merr të dhënat e përdoruesit nga databaza */
// Përgatit pyetjen SQL për t’i marrë emrin dhe rolin e përdoruesit.
$stmt = $conn->prepare(
    "SELECT emri, roli FROM users WHERE id = ?"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$perdoruesi = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Nëse përdoruesi nuk gjendet në databazë, e mbyll sesionin dhe e kthen te kyçja.
if (!$perdoruesi) {
    session_destroy();
    header("Location: login.php");
    exit;
}

// Merr emrin dhe rolin; përdor vlera rezervë nëse mungojnë.
$emri = $perdoruesi["emri"] ?? "Përdorues";
$roli = strtolower(trim($perdoruesi["roli"] ?? ""));

// Kontrollon nëse roli i përdoruesit është administrator.
$eshteAdmin = in_array($roli, [
    "administrator",
    "admin"
], true);

// Kontrollon nëse roli i përdoruesit është nxënës.
$eshteNxenes = in_array($roli, [
    "nxenes/e",
    "nxenes",
    "nxënës",
    "nxënës/e"
], true);

$_SESSION["emri"] = $emri;
$_SESSION["roli"] = $roli;

$mesazhi = "";
$llojiMesazhit = "";

// Funksion për siguri: pastron tekstin para se të shfaqet në HTML.
function h($vlera) {
    return htmlspecialchars((string)$vlera, ENT_QUOTES, "UTF-8");
}

/* CSRF: krijon një token sigurie për të verifikuar formularët dhe për të parandaluar kërkesat e falsifikuara. */
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

/* Rezervimi: pranon kërkesë POST vetëm kur përdoruesi është nxënës dhe tokeni CSRF është i saktë. */
if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["action"] ?? "") === "rezervo") {

    if (!$eshteNxenes) {
        $mesazhi = "Vetëm nxënësit mund të rezervojnë libra.";
        $llojiMesazhit = "gabim";

    } elseif (
        !hash_equals(
            $_SESSION["csrf_token"],
            $_POST["csrf_token"] ?? ""
        )
    ) {
        $mesazhi = "Kërkesa nuk është e vlefshme. Rifresko faqen.";
        $llojiMesazhit = "gabim";

    // Nëse nuk ka kërkim ose filtër, i merr të gjithë librat.

        // Merr ID-në e librit dhe numrin e ditëve nga formulari.
        $libri_id = (int)($_POST["libri_id"] ?? 0);
        $ditet = (int)($_POST["ditet"] ?? 0);

        // Kontrollon që ID-ja e librit të jetë pozitive dhe rezervimi të jetë 1–7 ditë.
        if ($libri_id <= 0 || $ditet < 1 || $ditet > 7) {
            $mesazhi = "Të dhënat e rezervimit nuk janë të vlefshme.";
            $llojiMesazhit = "gabim";

        } else {

            $filloi = false;

            try {
                // Nis transaksionin: ndryshimet ruhen së bashku ose anulohen së bashku.
                $conn->begin_transaction();
                $filloi = true;

                $stmt = $conn->prepare(
                    // Merr librin dhe e bllokon përkohësisht rreshtin që të shmangen rezervimet e njëkohshme të së njëjtës kopje.
                );
                $stmt->bind_param("i", $libri_id);
                $stmt->execute();
                $libri = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                // Kontrollon nëse libri ekziston.
                if (!$libri) {
                    throw new Exception("Ky libër nuk ekziston.");
                }

                // Kontrollon nëse ka të paktën një kopje të lirë.
                if ((int)$libri["sasia"] <= 0) {
                    throw new Exception("Ky libër nuk ka kopje të lira.");
                }

                $stmt = $conn->prepare(
                    "SELECT id FROM borrowings
                     WHERE user_id = ?
                     AND book_id = ?
                     AND statusi IN (
                         'rezervuar',
                         'huazuar',
                         'kerkese_kthimi'
                     )
                     LIMIT 1"
                );

                $stmt->bind_param("ii", $user_id, $libri_id);
                $stmt->execute();

                $ekziston = $stmt->get_result()->num_rows > 0;
                $stmt->close();

                if ($ekziston) {
                    throw new Exception(
                        "Ti tashmë e ke rezervuar ose huazuar këtë libër."
                    );
                }

                $stmt = $conn->prepare(
                    // Zbrit një kopje nga sasia e librave të lirë.
                    "UPDATE books SET sasia = sasia - 1
                     WHERE id = ? AND sasia > 0"
                );

                $stmt->bind_param("i", $libri_id);
                $stmt->execute();

                if ($stmt->affected_rows !== 1) {
                    throw new Exception("Nuk ka kopje të lira.");
                }

                $stmt->close();

                $stmt = $conn->prepare(
                    // Regjistron rezervimin e ri në tabelën borrowings.
                    "INSERT INTO borrowings
                    (user_id, book_id, data_huazimit, data_kthimit, statusi)
                    VALUES (
                        ?, ?,
                        CURDATE(),
                        DATE_ADD(CURDATE(), INTERVAL ? DAY),
                        'rezervuar'
                    )"
                );

                $stmt->bind_param("iii", $user_id, $libri_id, $ditet);
                $stmt->execute();
                $stmt->close();

                // Konfirmon transaksionin dhe i ruan ndryshimet në databazë.
                $conn->commit();
                $filloi = false;

                $mesazhi = "Libri u rezervua me sukses për $ditet ditë!";
                $llojiMesazhit = "sukses";

            // Në rast gabimi, kap përjashtimin dhe anulon ndryshimet e transaksionit.
            } catch (Throwable $e) {

                if ($filloi) {
                    $conn->rollback();
                }

                $mesazhi = "Gabim gjatë rezervimit: " . $e->getMessage();
                $llojiMesazhit = "gabim";
            }
        }
    }
}

/* Kategoritë dhe filtrimi: lexon kërkimin/kategorinë nga URL-ja dhe përgatit pyetjen përkatëse SQL. */
$kerko = trim((string)($_GET["kerko"] ?? ""));
$kategoriaZgjedhur = trim((string)($_GET["kategoria"] ?? ""));
// Lista e kategorive dhe emërtimet e tyre në shqip, anglisht dhe gjermanisht.
$kategorite = [
    "Roman" => ["sq"=>"Roman","en"=>"Novel","de"=>"Roman"],
    "Romantikë" => ["sq"=>"Romantikë","en"=>"Romance","de"=>"Liebesroman"],
    "Fantazi" => ["sq"=>"Fantazi","en"=>"Fantasy","de"=>"Fantasy"],
    "Aventurë" => ["sq"=>"Aventurë","en"=>"Adventure","de"=>"Abenteuer"],
    "Klasikë" => ["sq"=>"Klasikë","en"=>"Classics","de"=>"Klassiker"],
    "Poezi" => ["sq"=>"Poezi","en"=>"Poetry","de"=>"Lyrik"],
    "Shkencë" => ["sq"=>"Shkencë","en"=>"Science","de"=>"Wissenschaft"],
    "Biografi" => ["sq"=>"Biografi","en"=>"Biography","de"=>"Biografie"],
    "Zhvillim personal" => ["sq"=>"Zhvillim personal","en"=>"Personal development","de"=>"Persönliche Entwicklung"]
];
// Verifikon nëse kategoria e zgjedhur ekziston në listën e lejuar.
// Nëse ka tekst kërkimi dhe kategori, kërkon vetëm brenda asaj kategorie.
if ($kerko !== "" && $validCategory) {
    $like = "%" . $kerko . "%";
    $stmt = $conn->prepare("SELECT id,titulli,autori,kategoria,sasia,kopertina FROM books WHERE (titulli LIKE ? OR autori LIKE ? OR kategoria LIKE ?) AND kategoria = ? ORDER BY id DESC");
    $stmt->bind_param("ssss", $like, $like, $like, $kategoriaZgjedhur);
    $stmt->execute(); $result = $stmt->get_result();
// Nëse ka vetëm tekst kërkimi, kërkon në titull, autor ose kategori.
    $like = "%" . $kerko . "%";
    $stmt = $conn->prepare("SELECT id,titulli,autori,kategoria,sasia,kopertina FROM books WHERE titulli LIKE ? OR autori LIKE ? OR kategoria LIKE ? ORDER BY id DESC");
    $stmt->bind_param("sss", $like, $like, $like);
    $stmt->execute(); $result = $stmt->get_result();
// Nëse është zgjedhur vetëm kategori, shfaq librat e asaj kategorie.
    $stmt = $conn->prepare("SELECT id,titulli,autori,kategoria,sasia,kopertina FROM books WHERE kategoria = ? ORDER BY id DESC");
    $stmt->bind_param("s", $kategoriaZgjedhur);
    $stmt->execute(); $result = $stmt->get_result();
} else {
    $result = $conn->query("SELECT id,titulli,autori,kategoria,sasia,kopertina FROM books ORDER BY id DESC");
}

// Kontrollon nëse pyetja për marrjen e librave ka dështuar.
    die("Gabim gjatë marrjes së librave.");
}
?>

<!-- Fillon dokumenti HTML që paraqet faqen në shfletues. -->
<!DOCTYPE html>
<html lang="sq">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Eksploro librat - Biblioteka Ime</title>

<style>
/* Rregullat CSS përcaktojnë ngjyrat, madhësitë, hapësirat dhe paraqitjen e faqes. */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f3f6fb;
    color: #102442;
}

header {
    background: linear-gradient(120deg, #102442, #173f70);
    color: white;
    padding: 18px 5%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    border-bottom: 4px solid #d8b66a;
}

.logo {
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

nav a,
nav a:visited,
nav a:active {
    color: white !important;
    text-decoration: none !important;
    font-weight: bold;
    padding: 10px 13px;
    border-radius: 8px;
    transition: .2s;
}

nav a:hover {
    background: #d8b66a;
    color: #102442 !important;
}

.hero {
    background:
        linear-gradient(rgba(16,36,66,.90), rgba(16,36,66,.90)),
        url("images/biblioteka.jpg") center/cover;
    color: white;
    text-align: center;
    padding: 65px 20px;
}

.hero h1 {
    font-size: 36px;
    margin-bottom: 12px;
}

.hero p {
    color: #e1e8f2;
    line-height: 1.6;
}

.container {
    width: 92%;
    max-width: 1250px;
    margin: 40px auto;
}

.titulli {
    text-align: center;
    margin-bottom: 30px;
}

.titulli h2 {
    font-size: 29px;
    margin-bottom: 8px;
}

.titulli p {
    color: #64748b;
}

.mesazhi {
    padding: 15px;
    border-radius: 10px;
    margin-bottom: 25px;
    text-align: center;
    font-weight: bold;
}

.sukses {
    background: #d1fae5;
    color: #065f46;
}

.gabim {
    background: #fee2e2;
    color: #991b1b;
}

.librat {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
    gap: 25px;
}

.libri {
    background: white;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 5px 20px rgba(0,0,0,.07);
    transition: .3s;
    border: 1px solid #e5eaf1;
}

.libri:hover {
    transform: translateY(-6px);
    box-shadow: 0 12px 28px rgba(0,0,0,.12);
}

.kopertina {
    width: 100%;
    height: 260px;
    background: #e8edf5;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

.kopertina img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.pa-kopertine {
    color: #64748b;
    font-size: 15px;
}

.libri-info {
    padding: 20px;
}

.libri-info h3 {
    font-size: 19px;
    margin-bottom: 12px;
}

.libri-info p {
    color: #64748b;
    margin-bottom: 8px;
    font-size: 14px;
}

.sasia {
    margin-top: 13px;
    font-weight: bold;
    color: #173f70;
}

.zgjedh-ditet {
    width: 100%;
    padding: 12px;
    margin-top: 15px;
    border: 1px solid #d1d9e6;
    border-radius: 9px;
    background: white;
    color: #102442;
    font-size: 15px;
}

.btn-rezervo {
    width: 100%;
    border: none;
    background: #d8b66a;
    color: #102442;
    padding: 13px;
    border-radius: 9px;
    font-weight: bold;
    font-size: 15px;
    cursor: pointer;
    margin-top: 12px;
    transition: .3s;
}

.btn-rezervo:hover {
    background: #c5a04e;
    transform: translateY(-2px);
}

.btn-rezervo:disabled {
    background: #cbd5e1;
    color: #64748b;
    cursor: not-allowed;
    transform: none;
}

.bosh {
    text-align: center;
    background: white;
    padding: 45px 20px;
    border-radius: 15px;
    color: #64748b;
    grid-column: 1 / -1;
}

footer {
    background: #102442;
    color: white;
    text-align: center;
    padding: 22px;
    margin-top: 60px;
}

@media(max-width: 600px) {
    header {
        justify-content: center;
        text-align: center;
    }

    nav {
        justify-content: center;
    }

    .hero h1 {
        font-size: 28px;
    }

    .container {
        width: 94%;
    }
}

/* Unifikim me identitetin vizual të faqes kryesore */
body{font-family:Inter,'DM Sans',Arial,sans-serif!important;background:#f5f3ed!important;color:#172235!important}
header{background:rgba(21,28,44,.98)!important;border:0!important;border-bottom:1px solid rgba(201,180,122,.35)!important;padding:14px clamp(20px,6vw,90px)!important;min-height:82px;box-shadow:0 8px 28px rgba(0,0,0,.12)}
.logo{color:#c9b47a!important;font-size:15px!important;letter-spacing:.14em;text-decoration:none}
.logo span{color:#f4f1e9!important}
nav a,nav a:visited{background:transparent!important;color:#e8e8e4!important;border:1px solid transparent;border-radius:4px!important;font-size:12px}
nav a:hover{color:#c9b47a!important;background:rgba(255,255,255,.06)!important;border-color:rgba(201,180,122,.25)}
.hero{background:linear-gradient(115deg,rgba(21,28,44,.96),rgba(28,58,72,.92)),url("images/biblioteka.jpg") center/cover!important;text-align:left!important;padding:64px clamp(24px,8vw,110px)!important}
.hero h1{font-family:'Playfair Display',Georgia,serif!important;font-size:clamp(38px,5vw,62px)!important}
.hero p{max-width:650px}
.container{max-width:1240px!important;margin:42px auto!important}
.titulli h2{font-family:'Playfair Display',Georgia,serif!important;font-size:clamp(26px,3vw,38px)!important;color:#172235}
.titulli p{color:#77808c}
.section-kicker{font-size:10px;letter-spacing:.2em;color:#147d82;font-weight:700}
.category-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:13px;margin:26px 0 30px}
.category-tile{display:flex;flex-direction:column;gap:5px;padding:19px 18px;background:#fff;border:1px solid #e5e2d9;border-radius:7px;text-decoration:none;box-shadow:0 8px 22px rgba(18,31,48,.04);transition:.2s}
.category-tile:hover,.category-tile.selected{transform:translateY(-3px);border-color:#1fa8a8;box-shadow:0 12px 26px rgba(18,31,48,.09)}
.category-symbol{font-size:23px;color:#c9b47a;margin-bottom:5px}
.category-tile strong{font-family:'Playfair Display',Georgia,serif;font-size:18px;color:#172235}
.category-tile>span:last-child{font-size:11px;color:#77808c}
.catalog-tools{display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin:24px 0 36px}
.catalog-search{display:flex;gap:8px;flex:1;min-width:min(100%,340px)}
.catalog-search input{flex:1;min-width:0;padding:13px 15px;border:1px solid #e0ddd4;border-radius:4px;background:white}
.catalog-search button{border:0;border-radius:4px;background:#1fa8a8;color:#102331;font-weight:700;padding:12px 18px;cursor:pointer}
.clear-filter{font-size:12px;color:#147d82;font-weight:700}
.results-heading{text-align:left;margin:15px 0 22px}
.librat{grid-template-columns:repeat(auto-fit,minmax(230px,1fr))!important;gap:18px!important}
.libri{border:1px solid #e5e2d9!important;border-radius:7px!important;box-shadow:0 10px 28px rgba(18,31,48,.06)!important}
.kopertina{height:270px!important;background:#eeece5!important}
.kopertina img{object-fit:contain!important;padding:10px}
.libri-info h3{font-family:'Playfair Display',Georgia,serif!important;color:#172235}
.sasia{color:#147d82!important}
.btn-rezervo{background:#c9b47a!important;color:#172235!important;border-radius:4px!important}
.btn-rezervo:hover{background:#ddc994!important}
.zgjedh-ditet{border-radius:4px!important}
footer{background:#151c2c!important;color:#e8e8e4!important}
@media(max-width:650px){.hero{text-align:center!important}.catalog-search{flex-direction:column}.catalog-search button{padding:13px}}

</style>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="theme.css?v=1">
</head>

<body>

<!-- Kreu i faqes: logoja dhe menyja e navigimit. -->
<header>
    <a class="logo" href="index.php">📚 Biblioteka <span>Ime</span></a>

    <nav>
        <a href="index.php">Ballina</a>
        <a href="explorimilibrat.php">Librat</a>
        <a href="huazimet.php">Huazimet e mia</a>
        <a href="dashboard.php">Paneli</a>
        <a href="profile.php">Profili</a>
        <a href="logout.php">Dil</a>
    </nav>
</header>

<!-- Pjesa hyrëse me titullin dhe përshëndetjen e përdoruesit. -->
<section class="hero">
    <h1>Eksploro librat</h1>
    <p>
        Përshëndetje, <?= h($emri) ?>!
        Gjej librin që dëshiron të lexosh.
    </p>
</section>

<!-- Përmbajtja kryesore: kategoritë, kërkimi dhe lista e librave. -->
<main class="container">

    <div class="titulli">
        <span class="section-kicker">KOLEKSIONI I BIBLIOTEKËS</span>
        <h2><?= $validCategory ? h($kategorite[$kategoriaZgjedhur]["sq"]) : "Eksploro sipas kategorisë" ?></h2>
        <p>Hyr në një kategori për të parë librat. Kategoritë shfaqen në shqip, anglisht dhe gjermanisht.</p>
    </div>

    <!-- Shfaq kategoritë si kuti të klikueshme për filtrim. -->
<section class="category-grid">
        <?php foreach ($kategorite as $key => $labels): ?>
            <a class="category-tile <?= $kategoriaZgjedhur === $key ? "selected" : "" ?>" href="explorimilibrat.php?kategoria=<?= urlencode($key) ?>">
                <span class="category-symbol"><?= $key === "Romantikë" ? "♡" : ($key === "Fantazi" ? "✧" : ($key === "Shkencë" ? "⌘" : "▤")) ?></span>
                <strong><?= h($labels["sq"]) ?></strong>
                <span><?= h($labels["en"]) ?> · <?= h($labels["de"]) ?></span>
            </a>
        <?php endforeach; ?>
    </section>

    <!-- Formulari i kërkimit dhe lidhja për heqjen e filtrave. -->
<div class="catalog-tools">
        <form method="GET" class="catalog-search">
            <?php if ($validCategory): ?><input type="hidden" name="kategoria" value="<?= h($kategoriaZgjedhur) ?>"><?php endif; ?>
            <input type="search" name="kerko" value="<?= h($kerko) ?>" placeholder="Kërko libër, autor ose kategori...">
            <button type="submit">Kërko libra →</button>
        </form>
        <?php if ($validCategory || $kerko !== ""): ?><a class="clear-filter" href="explorimilibrat.php">Shfaq të gjitha kategoritë dhe librat</a><?php endif; ?>
    </div>

    <div class="titulli results-heading">
        <h2><?= $validCategory ? "Librat në kategorinë " . h($kategorite[$kategoriaZgjedhur]["sq"]) : "Lista e librave" ?></h2>
        <p><?= $eshteAdmin ? "Shiko koleksionin e bibliotekës." : "Zgjidh librin dhe cakto sa ditë dëshiron ta rezervosh." ?></p>
    </div>

    <?php if ($mesazhi !== ""): ?>
        <div class="mesazhi <?= h($llojiMesazhit) ?>">
            <?= h($mesazhi) ?>
        </div>
    <?php endif; ?>

    <?php // Nëse databaza kthen libra, shfaq kartelat e tyre.
if ($result->num_rows > 0): ?>

        <div class="librat">

            <?php // Kalon nëpër secilin libër të gjetur në databazë.
while ($libri = $result->fetch_assoc()): ?>

                <article class="libri">

                    <div class="kopertina">
                        <?php
                        <?php // Merr adresën e kopertinës dhe heq hapësirat e panevojshme.
                        $kopertina = trim($libri["kopertina"] ?? "");
                        $eshteUrlKopertina = filter_var($kopertina, FILTER_VALIDATE_URL) && in_array(parse_url($kopertina, PHP_URL_SCHEME), ["http", "https"], true);
                        $rruga = $eshteUrlKopertina ? $kopertina : (strpos($kopertina, "uploads/") === 0 ? $kopertina : "uploads/kopertina/" . rawurlencode(basename($kopertina)));
                        ?>

                        <?php if ($kopertina !== ""): ?>
                            <img
                                src="<?= h($rruga) ?>"
                                alt="<?= h($libri["titulli"]) ?>"
                                onerror="this.style.display='none'; this.nextElementSibling.style.display='block';"
                            >
                            <span class="pa-kopertine" style="display:none;">
                                Kopertina nuk u gjet
                            </span>
                        <?php else: ?>
                            <span class="pa-kopertine">Pa kopertinë</span>
                        <?php endif; ?>
                    </div>

                    <!-- Të dhënat e librit: titulli, autori, kategoria dhe sasia. -->
                    <div class="libri-info">

                        <h3><?= h($libri["titulli"]) ?></h3>

                        <p>
                            <strong>Autori:</strong>
                            <?= h($libri["autori"]) ?>
                        </p>

                        <p>
                            <strong>Kategoria:</strong>
                            <?= h($libri["kategoria"]) ?>
                        </p>

                        <div class="sasia">
                            Kopje të lira: <?= (int)$libri["sasia"] ?>
                        </div>

                        <?php // Vetëm nxënësit e shohin formularin për rezervim.
                        if ($eshteNxenes): ?>

                            <?php if ((int)$libri["sasia"] > 0): ?>

                                <!-- Formulari dërgon të dhënat e rezervimit me metodën POST. -->
                                <form method="POST" action="explorimilibrat.php">

                                    <input type="hidden" name="csrf_token"
                                           value="<?= h($_SESSION["csrf_token"]) ?>">

                                    <input type="hidden" name="libri_id"
                                           value="<?= (int)$libri["id"] ?>">

                                    <label for="ditet-<?= (int)$libri["id"] ?>">
                                        Sa ditë dëshiron ta rezervosh?
                                    </label>

                                    <!-- Zgjedhja e kohëzgjatjes së rezervimit: nga 1 deri në 7 ditë. -->
                                    <select
                                        name="ditet"
                                        id="ditet-<?= (int)$libri["id"] ?>"
                                        class="zgjedh-ditet"
                                        required
                                    >
                                        <?php for ($i = 1; $i <= 7; $i++): ?>
                                            <option value="<?= $i ?>" <?= $i === 7 ? "selected" : "" ?>>
                                                <?= $i ?> ditë
                                            </option>
                                        <?php endfor; ?>
                                    </select>

                                    <button
                                        type="submit"
                                        name="action"
                                        value="rezervo"
                                        class="btn-rezervo"
                                    >
                                        🔖 Rezervo librin
                                    </button>

                                </form>

                            <?php else: ?>

                                <button class="btn-rezervo" disabled>
                                    Nuk ka kopje të lira
                                </button>

                            <?php endif; ?>

                        <?php elseif ($eshteAdmin): ?>

                            <p style="margin-top:15px;color:#173f70;font-weight:bold;">
                                Pamja e administratorit
                            </p>

                        <?php endif; ?>

                    </div>
                </article>

            <?php endwhile; ?>

        </div>

    <?php else: ?>

        <div class="bosh">
            <h2>Nuk ka libra të regjistruar</h2>
            <p>Kur të shtohen libra, ata do të shfaqen këtu.</p>
        </div>

    <?php endif; ?>

</main>

<!-- Fundi i faqes me të drejtat e autorit. -->
<footer>
    © <?= date("Y") ?> Biblioteka Ime - Të gjitha të drejtat e rezervuara.
</footer>

<p style="text-align:center;font-size:12px">Kopertinat: <a href="https://openlibrary.org">Open Library</a></p>
<!-- Ngarkon JavaScript-in që merret me kopertinat e librave. -->
<script src="covers.js?v=1"></script>
</body>
</html>
