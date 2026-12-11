
<?php
// Nis sesionin nëse nuk është nisur më herët
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Lidhja me databazën dhe funksionet e sigurisë
require_once "db.php";
require_once "siguria.php";

// Kontrollon mbrojtjen CSRF dhe siguron tabelën e vlerësimeve
csrf_kontrollo();
tabela_vleresimeve($conn);

// Nëse përdoruesi nuk është kyçur, dërgohet te login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Merr ID-në e përdoruesit nga sesioni
$user_id = (int) $_SESSION["user_id"];

/* Merr emrin dhe rolin e përdoruesit nga databaza */
$stmt = $conn->prepare("
    SELECT emri, roli
    FROM users
    WHERE id = ?
");

// Kontrollon nëse kërkesa SQL u përgatit
if (!$stmt) {
    die("Gabim gjatë kontrollimit të përdoruesit.");
}

// Lidh ID-në me kërkesën dhe e ekzekuton
$stmt->bind_param("i", $user_id);
$stmt->execute();

// Merr të dhënat e përdoruesit
$rezultati = $stmt->get_result();
$perdoruesi = $rezultati->fetch_assoc();
$stmt->close();

// Nëse përdoruesi nuk ekziston, mbyll sesionin
if (!$perdoruesi) {
    session_destroy();
    header("Location: login.php");
    exit;
}

// Ruajtja e emrit dhe rolit
$emri = $perdoruesi["emri"] ?? "Përdorues";
$roli = strtolower(trim($perdoruesi["roli"] ?? ""));

/* Nëse roli është bosh, caktohet roli nxënës */
if ($roli === "" || $roli === "pa rol") {
    $roli = "nxenes/e";

    $ndrysho = $conn->prepare("
        UPDATE users
        SET roli = ?
        WHERE id = ?
    ");

    $ndrysho->bind_param("si", $roli, $user_id);
    $ndrysho->execute();
    $ndrysho->close();
}

/* Listat e roleve të lejuara */
$roletNxenes = [
    "nxenes",
    "nxenes/e",
    "nxënës",
    "nxënës/e"
];

$roletAdmin = [
    "administrator",
    "admin"
];

// Kontrollon në cilin grup të roleve bën pjesë përdoruesi
$eshteNxenes = in_array($roli, $roletNxenes, true);
$eshteAdmin = in_array($roli, $roletAdmin, true);

// Përditëson të dhënat në sesion
$_SESSION["emri"] = $emri;
$_SESSION["roli"] = $roli;

/* Funksion për pastrimin e tekstit dhe mbrojtjen nga XSS */
function h($teksti) {
    return htmlspecialchars(
        (string)$teksti,
        ENT_QUOTES,
        "UTF-8"
    );
}

/* Përgatit mesazhet që shfaqen në faqe */
$mesazhi = "";
$lloji = "";

// Merr mesazhin nga sesioni nëse ekziston
if (isset($_SESSION["mesazhi_huazimit"])) {
    $mesazhi = $_SESSION["mesazhi_huazimit"]["teksti"];
    $lloji = $_SESSION["mesazhi_huazimit"]["lloji"];

    // Fshin mesazhin pasi të jetë lexuar
    unset($_SESSION["mesazhi_huazimit"]);
}

/* Vlerësimi i librave të kthyer me yje */
if (($_POST["action"] ?? "") === "vlereso") {

    $hid = (int)($_POST["huazimi_id"] ?? 0);
    $yje = (int)($_POST["yje"] ?? 0);

    // Lejon vetëm vlerësime nga 1 deri në 5 yje
    if ($yje >= 1 && $yje <= 5) {

        // Ruhet vlerësimi vetëm për huazimin e këtij përdoruesi
        // dhe vetëm nëse libri është kthyer
        $q = $conn->prepare("INSERT INTO vleresimet (huazimi_id, user_id, book_id, yje)
            SELECT id, user_id, book_id, ? FROM borrowings
            WHERE id = ? AND user_id = ? AND statusi = 'kthyer'
            ON DUPLICATE KEY UPDATE yje = ?");

        $q->bind_param("iiii", $yje, $hid, $user_id, $yje);
        $q->execute();
    }

    // Kthehet te lista e huazimeve
    header("Location: huazimet.php");
    exit;
}

/* Përpunimi i kërkesës për kthimin e librit */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (($_POST["action"] ?? "") === "kerko_kthimin") {

        try {

            // Vetëm nxënësit mund të kërkojnë kthimin
            if (!$eshteNxenes) {
                throw new Exception(
                    "Vetëm nxënësit mund të kërkojnë kthimin e librave."
                );
            }

            // Merr ID-në e huazimit nga formulari
            $huazimi_id = (int)($_POST["huazimi_id"] ?? 0);

            // Kontrollon nëse ID-ja është e vlefshme
            if ($huazimi_id <= 0) {
                throw new Exception("Huazimi nuk është i vlefshëm.");
            }

            // Ndryshon statusin në kërkesë për kthim
            // vetëm nëse libri është i këtij përdoruesi
            $stmt = $conn->prepare("
                UPDATE borrowings
                SET statusi = 'kerkese_kthimi'
                WHERE id = ?
                AND user_id = ?
                AND statusi IN ('huazuar', 'rezervuar')
            ");

            if (!$stmt) {
                throw new Exception("Gabim në përgatitjen e kërkesës.");
            }

            // Lidh ID-në e huazimit dhe ID-në e përdoruesit
            $stmt->bind_param(
                "ii",
                $huazimi_id,
                $user_id
            );

            $stmt->execute();

            // Kontrollon nëse u ndryshua një rresht në databazë
            if ($stmt->affected_rows === 1) {

                $_SESSION["mesazhi_huazimit"] = [
                    "teksti" => "Kërkesa për kthimin e librit u dërgua me sukses te administratori!",
                    "lloji" => "sukses"
                ];

            } else {

                // Shfaq mesazh nëse kërkesa nuk mund të dërgohet
                $_SESSION["mesazhi_huazimit"] = [
                    "teksti" => "Kërkesa nuk u dërgua. Libri mund të jetë kthyer ose kërkesa është dërguar më parë.",
                    "lloji" => "gabim"
                ];
            }

            $stmt->close();

        } catch (Throwable $e) {

            // Ruhet mesazhi i gabimit në sesion
            $_SESSION["mesazhi_huazimit"] = [
                "teksti" => $e->getMessage(),
                "lloji" => "gabim"
            ];
        }

        // Rifreskon faqen pa ridërguar formularin
        header("Location: huazimet.php");
        exit;
    }
}

/* Merr të gjitha huazimet e përdoruesit */
$huazimet = [];
$gabimDB = false;

try {

    // Bashkon huazimet me librat dhe vlerësimet përkatëse
    $stmt = $conn->prepare("
        SELECT
            br.id,
            br.data_huazimit,
            br.data_kthimit,
            br.statusi,
            b.titulli,
            b.autori,
            b.kategoria,
            v.yje
        FROM borrowings br
        INNER JOIN books b ON br.book_id = b.id
        LEFT JOIN vleresimet v ON v.huazimi_id = br.id
        WHERE br.user_id = ?
        ORDER BY br.id DESC
    ");

    if (!$stmt) {
        throw new Exception("Gabim gjatë marrjes së huazimeve.");
    }

    // Lidh ID-në e përdoruesit dhe ekzekuton kërkesën
    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $rezultati = $stmt->get_result();

    // Vendos çdo huazim në listë
    while ($rreshti = $rezultati->fetch_assoc()) {
        $huazimet[] = $rreshti;
    }

    $stmt->close();

} catch (Throwable $e) {
    // Tregon se ndodhi gabim gjatë leximit të databazës
    $gabimDB = true;
}

/* Përkthen statusin e huazimit në shqip */
function statusiShqip($statusi) {

    switch (strtolower(trim($statusi))) {

        case "rezervuar":
            return "I rezervuar";

        case "huazuar":
            return "I huazuar";

        case "kerkese_kthimi":
            return "Kërkesë për kthim";

        case "kthyer":
            return "I kthyer";

        default:
            return "Status i panjohur";
    }
}
?>

<!DOCTYPE html>
<html lang="sq">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Huazimet e mia | Biblioteka Ime</title>

    <!-- Fontet dhe dizajni i faqes -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="theme.css?v=1">
</head>

<body class="loans-page">

<!-- Kreu i faqes dhe navigimi -->
<header class="app-header">
    <a class="app-brand" href="dashboard.php"><b>B</b> BIBLIOTEKA IME</a>
    <nav>
        <a href="dashboard.php">Paneli</a>
        <a href="explorimilibrat.php">Librat</a>
        <a href="logout.php">Dil</a>
    </nav>
</header>

<main class="container">

    <!-- Titulli dhe përshkrimi i faqes -->
    <div class="titulli">
        <h2>Huazimet e mia</h2>
        <p>Këtu mund t'i shikosh librat që ke rezervuar ose huazuar.</p>
    </div>

    <!-- Shfaq mesazhin e suksesit ose gabimit -->
    <?php if ($mesazhi !== ""): ?>
        <div class="mesazhi <?= h($lloji) ?>">
            <?= h($mesazhi) ?>
        </div>
    <?php endif; ?>

    <!-- Kontrollon nëse ka gabim nga databaza -->
    <?php if ($gabimDB): ?>

        <div class="mesazhi gabim">
            Nuk mund të ngarkohen huazimet. Kontrollo tabelat dhe kolonat në databazë.
        </div>

    <!-- Nëse përdoruesi nuk ka huazime -->
    <?php elseif (count($huazimet) === 0): ?>

        <div class="bosh">
            <h3>📖 Nuk ke ende huazime</h3>
            <p>Kur të rezervosh një libër, ai do të shfaqet këtu.</p>
            <br>

            <a href="explorimilibrat.php" class="butoni-panelit">
                Eksploro librat
            </a>
        </div>

    <?php else: ?>

        <!-- Lista e kartelave të huazimeve -->
        <div class="lista">

            <?php foreach ($huazimet as $huazimi): ?>

                <?php
                    // Merr statusin dhe krijon klasën CSS për të
                    $statusi = strtolower(trim($huazimi["statusi"] ?? ""));
                    $klasaStatusit = "status-" . $statusi;
                ?>

                <!-- Karta e një huazimi -->
                <div class="karta">

                    <div class="ikona">📘</div>

                    <h3><?= h($huazimi["titulli"]) ?></h3>

                    <!-- Informacionet e librit -->
                    <div class="detajet">

                        <strong>Autori:</strong>
                        <?= h($huazimi["autori"]) ?>
                        <br>

                        <strong>Kategoria:</strong>
                        <?= h($huazimi["kategoria"]) ?>
                        <br>

                        <strong>Data e huazimit:</strong>
                        <?= h($huazimi["data_huazimit"]) ?>
                        <br>

                        <strong>Data e kthimit:</strong>
                        <?= h($huazimi["data_kthimit"]) ?>

                    </div>

                    <!-- Shfaq statusin e librit -->
                    <div>
                        <span class="statusi <?= h($klasaStatusit) ?>">
                            <?= h(statusiShqip($statusi)) ?>
                        </span>
                    </div>

                    <!-- Butoni për kërkesën e kthimit -->
                    <?php if (
                        $eshteNxenes &&
                        in_array($statusi, ["huazuar", "rezervuar"], true)
                    ): ?>

                        <form method="POST" action="huazimet.php"
                              data-konfirmo="A dëshiron të dërgosh kërkesën për kthimin e këtij libri?">

                            <!-- Tokeni për mbrojtjen CSRF -->
                            <?= csrf_fusha() ?>

                            <!-- Të dhënat që dërgohen në PHP -->
                            <input type="hidden" name="action" value="kerko_kthimin">
                            <input type="hidden" name="huazimi_id" value="<?= (int)$huazimi["id"] ?>">

                            <button type="submit" class="butoni-kthimit">
                                ↩ Kthe librin
                            </button>

                        </form>

                    <!-- Nëse kërkesa është dërguar dhe pret administratorin -->
                    <?php elseif ($statusi === "kerkese_kthimi"): ?>

                        <button class="butoni-kthimit" disabled>
                            Në pritje të konfirmimit nga administratori
                        </button>

                    <!-- Nëse libri është kthyer, shfaq mundësinë e vlerësimit -->
                    <?php elseif ($statusi === "kthyer"): ?>

                        <button class="butoni-kthimit" disabled>
                            ✓ Libri është kthyer
                        </button>

                        <!-- Formulari për vlerësimin me yje -->
                        <form method="POST" action="huazimet.php" style="margin-top:12px">

                            <?= csrf_fusha() ?>

                            <input type="hidden" name="action" value="vlereso">
                            <input type="hidden" name="huazimi_id" value="<?= (int)$huazimi["id"] ?>">

                            <div>Vlerëso librin:</div>

                            <!-- Shfaq pesë yje për vlerësim -->
                            <?php for ($y = 1; $y <= 5; $y++): ?>
                                <button type="submit" name="yje" value="<?= $y ?>" aria-label="<?= $y ?> yje"
                                    style="background:none;border:0;cursor:pointer;font-size:28px;color:#d99a16;padding:2px"><?= $y <= (int)$huazimi["yje"] ? "★" : "☆" ?></button>
                            <?php endfor; ?>

                        </form>

                    <?php endif; ?>

                </div>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</main>

<!-- Fundi i faqes me vitin aktual -->
<footer>
    © <?= date("Y") ?> Biblioteka Ime - Të gjitha të drejtat e rezervuara.
</footer>

<!-- JavaScript për dritaren e konfirmimit -->
<script src="konfirmo.js?v=1"></script>

</body>
</html>


