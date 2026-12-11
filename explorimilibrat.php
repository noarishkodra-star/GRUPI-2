<?php
// Nis sesionin nëse ende nuk është nisur.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Përfshin lidhjen me databazën vetëm një herë.
require_once "db.php";

// Nëse përdoruesi nuk është kyçur, e ridrejton te faqja e kyçjes.
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Merr ID-në e përdoruesit nga sesioni dhe e kthen në numër të plotë.
$user_id = (int)$_SESSION["user_id"];

// Merr emrin dhe rolin e përdoruesit nga tabela users.
/* Merr të dhënat e përdoruesit nga databaza */
$stmt = $conn->prepare(
    "SELECT emri, roli FROM users WHERE id = ?"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$perdoruesi = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Nëse përdoruesi nuk gjendet, e mbyll sesionin dhe e ridrejton.
if (!$perdoruesi) {
    session_destroy();
    header("Location: login.php");
    exit;
}

// Merr emrin; nëse mungon, përdor vlerën "Përdorues".
$emri = $perdoruesi["emri"] ?? "Përdorues";
// Merr rolin, heq hapësirat dhe e kthen në shkronja të vogla.
$roli = strtolower(trim($perdoruesi["roli"] ?? ""));

// Kontrollon nëse përdoruesi ka rolin administrator.
$eshteAdmin = in_array($roli, [
    "administrator",
    "admin"
], true);

// Kontrollon nëse përdoruesi ka rolin nxënës.
$eshteNxenes = in_array($roli, [
    "nxenes/e",
    "nxenes",
    "nxënës",
    "nxënës/e"
], true);

// Ruajnë emrin dhe rolin në sesion për përdorim në faqe.
$_SESSION["emri"] = $emri;
$_SESSION["roli"] = $roli;

// Variablat që ruajnë mesazhin dhe llojin e tij.
$mesazhi = "";
$llojiMesazhit = "";

// Funksion që pastron tekstin para shfaqjes në HTML për siguri.
function h($vlera) {
    return htmlspecialchars((string)$vlera, ENT_QUOTES, "UTF-8");
}

// Krijon token sigurie për verifikimin e kërkesave POST.
/* CSRF */
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Fillon përpunimi i kërkesës për rezervimin e librit.
/* REZERVIMI - VETËM NXËNËSIT */
if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["action"] ?? "") === "rezervo") {

    // Vetëm përdoruesit me rol nxënës mund të rezervojnë libra.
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

    } else {

        // Merr ID-në e librit dhe numrin e ditëve nga formulari.
        $libri_id = (int)($_POST["libri_id"] ?? 0);
        $ditet = (int)($_POST["ditet"] ?? 0);

        // Kontrollon nëse të dhënat e rezervimit janë brenda kufijve të lejuar.
        if ($libri_id <= 0 || $ditet < 1 || $ditet > 7) {
            $mesazhi = "Të dhënat e rezervimit nuk janë të vlefshme.";
            $llojiMesazhit = "gabim";

        } else {

            // Tregon nëse transaksioni me databazën ka filluar.
            $filloi = false;

            try {
                // Nis transaksionin që veprimet të ruhen si një tërësi.
                $conn->begin_transaction();
                $filloi = true;

                $stmt = $conn->prepare(
                    // Merr librin dhe bllokon rreshtin gjatë rezervimit.
                    "SELECT id, sasia FROM books WHERE id = ? FOR UPDATE"
                );
                $stmt->bind_param("i", $libri_id);
                $stmt->execute();
                $libri = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                // Kontrollon nëse libri ekziston në databazë.
                if (!$libri) {
                    throw new Exception("Ky libër nuk ekziston.");
                }

                // Kontrollon nëse ka kopje të lira të librit.
                if ((int)$libri["sasia"] <= 0) {
                    throw new Exception("Ky libër nuk ka kopje të lira.");
                }

                $stmt = $conn->prepare(
                    // Kontrollon nëse përdoruesi e ka tashmë librin të rezervuar ose të huazuar.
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

                // Ndalon rezervimin e ri nëse ekziston rezervim ose huazim aktiv.
                if ($ekziston) {
                    throw new Exception(
                        "Ti tashmë e ke rezervuar ose huazuar këtë libër."
                    );
                }

                $stmt = $conn->prepare(
                    // Zvogëlon numrin e kopjeve të lira për një.
                    "UPDATE books SET sasia = sasia - 1
                     WHERE id = ? AND sasia > 0"
                );

                $stmt->bind_param("i", $libri_id);
                $stmt->execute();

                // Kontrollon nëse u përditësua saktësisht një rresht.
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

                // Konfirmon transaksionin dhe i ruan ndryshimet.
                $conn->commit();
                $filloi = false;

                $mesazhi = "Libri u rezervua me sukses për $ditet ditë!";
                $llojiMesazhit = "sukses";

            // Kap gabimet që mund të ndodhin gjatë rezervimit.
            } catch (Throwable $e) {

                // Nëse transaksioni ka filluar, anulon ndryshimet e tij.
                if ($filloi) {
                    $conn->rollback();
                }

                $mesazhi = "Gabim gjatë rezervimit: " . $e->getMessage();
                $llojiMesazhit = "gabim";
            }
        }
    }
}

// Merr librat nga databaza, duke i renditur nga më i riu.
/* MERR LIBRAT */
$result = $conn->query(
    "SELECT id, titulli, autori, kategoria, sasia, kopertina
     FROM books
     ORDER BY id DESC"
);

if (!$result) {
    die("Gabim gjatë marrjes së librave.");
}
?>

<!DOCTYPE html>
<html lang="sq">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Eksploro librat - Biblioteka Ime</title>

/* CSS: përcakton pamjen, ngjyrat dhe përshtatjen e faqes. */
<style>
/* Heq hapësirat standarde dhe unifikon llogaritjen e madhësive. */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

/* Stili i përgjithshëm i faqes. */
body {
    font-family: Arial, sans-serif;
    background: #f3f6fb;
    color: #102442;
}

/* Stili i pjesës së sipërme me logo dhe navigim. */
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

/* Përcakton madhësinë dhe trashësinë e logos. */
.logo {
    font-size: 23px;
    font-weight: bold;
}

.logo span {
    color: #d8b66a;
}

/* Vendos lidhjet e navigimit në rresht. */
nav {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

/* Përcakton pamjen e lidhjeve të menusë. */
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

/* Ndryshon pamjen e lidhjes kur kalon mausi sipër saj. */
nav a:hover {
    background: #d8b66a;
    color: #102442 !important;
}

/* Seksioni hyrës me titullin dhe përshëndetjen. */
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

/* Kufizon gjerësinë dhe e qendron përmbajtjen. */
.container {
    width: 92%;
    max-width: 1250px;
    margin: 40px auto;
}

/* Qendron titullin e listës së librave. */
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

/* Stili i përgjithshëm i mesazheve. */
.mesazhi {
    padding: 15px;
    border-radius: 10px;
    margin-bottom: 25px;
    text-align: center;
    font-weight: bold;
}

/* Ngjyrat e mesazhit të suksesit. */
.sukses {
    background: #d1fae5;
    color: #065f46;
}

/* Ngjyrat e mesazhit të gabimit. */
.gabim {
    background: #fee2e2;
    color: #991b1b;
}

/* Shfaq librat në një rrjetë që përshtatet me ekranin. */
.librat {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
    gap: 25px;
}

/* Pamja e kartelës së secilit libër. */
.libri {
    background: white;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 5px 20px rgba(0,0,0,.07);
    transition: .3s;
    border: 1px solid #e5eaf1;
}

/* Efekti kur mausi kalon mbi kartelë. */
.libri:hover {
    transform: translateY(-6px);
    box-shadow: 0 12px 28px rgba(0,0,0,.12);
}

/* Hapësira ku shfaqet kopertina e librit. */
.kopertina {
    width: 100%;
    height: 260px;
    background: #e8edf5;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

/* Përshtat imazhin brenda hapësirës së kopertinës. */
.kopertina img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

/* Stili i tekstit kur mungon kopertina. */
.pa-kopertine {
    color: #64748b;
    font-size: 15px;
}

/* Hapësira e informacionit të librit. */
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

/* Thekson numrin e kopjeve të lira. */
.sasia {
    margin-top: 13px;
    font-weight: bold;
    color: #173f70;
}

/* Stili i listës për zgjedhjen e ditëve. */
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

/* Stili i butonit për rezervimin e librit. */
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

/* Efekti i butonit kur kalon mausi sipër. */
.btn-rezervo:hover {
    background: #c5a04e;
    transform: translateY(-2px);
}

/* Pamja e butonit kur është i çaktivizuar. */
.btn-rezervo:disabled {
    background: #cbd5e1;
    color: #64748b;
    cursor: not-allowed;
    transform: none;
}

/* Pamja kur nuk ka libra për t’u shfaqur. */
.bosh {
    text-align: center;
    background: white;
    padding: 45px 20px;
    border-radius: 15px;
    color: #64748b;
    grid-column: 1 / -1;
}

/* Stili i fundit të faqes. */
footer {
    background: #102442;
    color: white;
    text-align: center;
    padding: 22px;
    margin-top: 60px;
}

/* Përshtat faqen për ekrane të vogla, si telefonat. */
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
</style>
</head>

<body>

<!-- Kreu i faqes: logoja dhe lidhjet e navigimit. -->
<header>
    <div class="logo">📚 Biblioteka <span>Ime</span></div>

    <nav>
        <a href="index.php">Ballina</a>
        <a href="explorimilibrat.php">Librat</a>
        <a href="huazimet.php">Huazimet e mia</a>
        <a href="dashboard.php">Paneli</a>
        <a href="profile.php">Profili</a>
        <a href="logout.php">Dil</a>
    </nav>
</header>

<!-- Seksioni hyrës me titullin dhe përshëndetjen. -->
<section class="hero">
    <h1>Eksploro librat</h1>
    <p>
        Përshëndetje, <?= h($emri) ?>!
        Gjej librin që dëshiron të lexosh.
    </p>
</section>

<!-- Përmbajtja kryesore e faqes. -->
<main class="container">

    <!-- Titulli dhe udhëzimi për listën e librave. -->
    <div class="titulli">
        <h2>Lista e librave</h2>
        <p>
            <?php if ($eshteAdmin): ?>
                Shiko të gjithë librat e regjistruar në bibliotekë.
            <?php else: ?>
                Zgjidh librin dhe cakto sa ditë dëshiron ta rezervosh.
            <?php endif; ?>
        </p>
    </div>

    <!-- Shfaq mesazhin nëse ka ndodhur sukses ose gabim. -->
    <?php if ($mesazhi !== ""): ?>
        <div class="mesazhi <?= h($llojiMesazhit) ?>">
            <?= h($mesazhi) ?>
        </div>
    <?php endif; ?>

    <!-- Kontrollon nëse databaza ka kthyer libra. -->
    <?php if ($result->num_rows > 0): ?>

        <div class="librat">

            <!-- Kalon nëpër secilin libër dhe krijon kartelën e tij. -->
            <?php while ($libri = $result->fetch_assoc()): ?>

                <!-- Kartela individuale e librit. -->
                <article class="libri">

                    <div class="kopertina">
                        <?php
                        // Merr emrin e kopertinës dhe heq hapësirat e tepërta.
                        $kopertina = trim($libri["kopertina"] ?? "");
                        // Krijon rrugën e imazhit duke përdorur emrin bazë të skedarit.
                        $rruga = "uploads/kopertina/" . rawurlencode(basename($kopertina));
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

                        <!-- Shfaq mundësinë e rezervimit vetëm për nxënësit. -->
                        <?php if ($eshteNxenes): ?>

                            <!-- Shfaq formularin vetëm nëse ka kopje të lira. -->
                            <?php if ((int)$libri["sasia"] > 0): ?>

                                <!-- Dërgon të dhënat e rezervimit me metodën POST. -->
                                <form method="POST" action="explorimilibrat.php">

                                    <!-- Tokeni CSRF verifikon sigurinë e kërkesës. -->
                                    <input type="hidden" name="csrf_token"
                                           value="<?= h($_SESSION["csrf_token"]) ?>">

                                    <!-- Dërgon ID-në e librit që po rezervohet. -->
                                    <input type="hidden" name="libri_id"
                                           value="<?= (int)$libri["id"] ?>">

                                    <!-- Etiketa për zgjedhjen e kohëzgjatjes së rezervimit. -->
                                    <label for="ditet-<?= (int)$libri["id"] ?>">
                                        Sa ditë dëshiron ta rezervosh?
                                    </label>

                                    <select
                                        name="ditet"
                                        id="ditet-<?= (int)$libri["id"] ?>"
                                        class="zgjedh-ditet"
                                        required
                                    >
                                        <!-- Krijon opsionet e rezervimit nga 1 deri në 7 ditë. -->
                                        <?php for ($i = 1; $i <= 7; $i++): ?>
                                            <option value="<?= $i ?>" <?= $i === 7 ? "selected" : "" ?>>
                                                <?= $i ?> ditë
                                            </option>
                                        <?php endfor; ?>
                                    </select>

                                    <!-- Butoni që dërgon kërkesën për rezervim. -->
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

                        <!-- Administratori mund t’i shikojë librat pa i rezervuar. -->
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

        <!-- Mesazhi që shfaqet kur nuk ka libra të regjistruar. -->
        <div class="bosh">
            <h2>Nuk ka libra të regjistruar</h2>
            <p>Kur të shtohen libra, ata do të shfaqen këtu.</p>
        </div>

    <?php endif; ?>

</main>

<!-- Fundi i faqes me informacionin e të drejtave. -->
<footer>
    © <?= date("Y") ?> Biblioteka Ime - Të gjitha të drejtat e rezervuara.
</footer>

</body>
</html>
.
