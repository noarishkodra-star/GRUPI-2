
<?php

// Kontrollon nëse sesioni është aktiv. Nëse jo, e fillon atë.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Lidhja me databazën
require_once "db.php";

// Kontrollon nëse përdoruesi është i kyçur.
// Nëse nuk është, e dërgon te faqja e kyçjes.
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

// Kontrollon nëse pyetja SQL është përgatitur saktë
if (!$stmt) {
    die("Gabim gjatë kontrollimit të përdoruesit.");
}

// Vendos ID-në e përdoruesit në pyetjen SQL
$stmt->bind_param("i", $user_id);
$stmt->execute();

// Merr rezultatet nga databaza
$rezultati = $stmt->get_result();
$perdoruesi = $rezultati->fetch_assoc();
$stmt->close();

// Nëse përdoruesi nuk ekziston, e mbyll sesionin
// dhe e dërgon përsëri te faqja e kyçjes.
if (!$perdoruesi) {
    session_destroy();
    header("Location: login.php");
    exit;
}

// Merr emrin dhe rolin e përdoruesit
$emri = $perdoruesi["emri"] ?? "Përdorues";
$roli = strtolower(trim($perdoruesi["roli"] ?? ""));

/* Nëse përdoruesi nuk ka rol, caktohet si nxënës */
if ($roli === "" || $roli === "pa rol") {
    $roli = "nxenes/e";

    // Përditëson rolin në databazë
    $ndrysho = $conn->prepare("
        UPDATE users
        SET roli = ?
        WHERE id = ?
    ");

    $ndrysho->bind_param("si", $roli, $user_id);
    $ndrysho->execute();
    $ndrysho->close();
}

/* Krijon listat e roleve të lejuara */

// Rolet që i përkasin nxënësve
$roletNxenes = [
    "nxenes",
    "nxenes/e",
    "nxënës",
    "nxënës/e"
];

// Rolet që i përkasin administratorit
$roletAdmin = [
    "administrator",
    "admin"
];

// Kontrollon nëse përdoruesi është nxënës ose administrator
$eshteNxenes = in_array($roli, $roletNxenes, true);
$eshteAdmin = in_array($roli, $roletAdmin, true);

// Ruajnë emrin dhe rolin në sesion
$_SESSION["emri"] = $emri;
$_SESSION["roli"] = $roli;

/* Funksioni për sigurinë e tekstit */
function h($teksti) {
    // Parandalon ekzekutimin e kodeve HTML të dëmshme
    return htmlspecialchars(
        (string)$teksti,
        ENT_QUOTES,
        "UTF-8"
    );
}

/* Inicializimi i mesazheve */
$mesazhi = "";
$lloji = "";

// Kontrollon nëse ekziston ndonjë mesazh nga sesioni
if (isset($_SESSION["mesazhi_huazimit"])) {

    // Merr tekstin dhe llojin e mesazhit
    $mesazhi = $_SESSION["mesazhi_huazimit"]["teksti"];
    $lloji = $_SESSION["mesazhi_huazimit"]["lloji"];

    // E fshin mesazhin pasi është lexuar
    unset($_SESSION["mesazhi_huazimit"]);
}

/* Kontrollon nëse është dërguar ndonjë formular */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Kontrollon nëse veprimi është kërkesë për kthimin e librit
    if (($_POST["action"] ?? "") === "kerko_kthimin") {

        try {

            // Vetëm nxënësit mund të kërkojnë kthimin e librave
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

            /*
             * Ndryshon statusin e librit në kërkesë për kthim.
             * Lejohet vetëm nëse libri është huazuar ose rezervuar.
             */

            $stmt = $conn->prepare("
                UPDATE borrowings
                SET statusi = 'kerkese_kthimi'
                WHERE id = ?
                AND user_id = ?
                AND statusi IN ('huazuar', 'rezervuar')
            ");

            // Kontrollon nëse pyetja SQL është përgatitur
            if (!$stmt) {
                throw new Exception("Gabim në përgatitjen e kërkesës.");
            }

            // Lidh ID-në e huazimit dhe ID-në e përdoruesit
            $stmt->bind_param(
                "ii",
                $huazimi_id,
                $user_id
            );

            // Ekzekuton përditësimin në databazë
            $stmt->execute();

            // Kontrollon nëse ndryshimi është kryer me sukses
            if ($stmt->affected_rows === 1) {

                // Mesazh për dërgimin e suksesshëm të kërkesës
                $_SESSION["mesazhi_huazimit"] = [
                    "teksti" => "Kërkesa për kthimin e librit u dërgua me sukses te administratori!",
                    "lloji" => "sukses"
                ];

            } else {

                // Mesazh nëse kërkesa nuk mund të dërgohet
                $_SESSION["mesazhi_huazimit"] = [
                    "teksti" => "Kërkesa nuk u dërgua. Libri mund të jetë kthyer ose kërkesa është dërguar më parë.",
                    "lloji" => "gabim"
                ];
            }

            // Mbyll deklaratën SQL
            $stmt->close();

        } catch (Throwable $e) {

            // Ruajtja e mesazhit në rast të ndonjë gabimi
            $_SESSION["mesazhi_huazimit"] = [
                "teksti" => $e->getMessage(),
                "lloji" => "gabim"
            ];
        }

        // Kthehet përsëri te faqja e huazimeve
        header("Location: huazimet.php");
        exit;
    }
}

/* Merr të gjitha huazimet e përdoruesit */
$huazimet = [];
$gabimDB = false;

try {

    // Bashkon tabelën e huazimeve me tabelën e librave
    // dhe merr të dhënat për librat e përdoruesit.
    $stmt = $conn->prepare("
        SELECT
            br.id,
            br.data_huazimit,
            br.data_kthimit,
            br.statusi,
            b.titulli,
            b.autori,
            b.kategoria
        FROM borrowings br
        INNER JOIN books b ON br.book_id = b.id
        WHERE br.user_id = ?
        ORDER BY br.id DESC
    ");

    // Kontrollon për gabime në përgatitjen e pyetjes
    if (!$stmt) {
        throw new Exception("Gabim gjatë marrjes së huazimeve.");
    }

    // Lidh ID-në e përdoruesit
    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    // Merr rezultatet nga databaza
    $rezultati = $stmt->get_result();

    // Vendos secilin huazim në listë
    while ($rreshti = $rezultati->fetch_assoc()) {
        $huazimet[] = $rreshti;
    }

    // Mbyll deklaratën SQL
    $stmt->close();

} catch (Throwable $e) {

    // Nëse ndodh gabim, aktivizohet njoftimi i gabimit
    $gabimDB = true;
}

/* Funksioni që i përkthen statuset në gjuhën shqipe */
function statusiShqip($statusi) {

    // Kontrollon statusin dhe kthen përshkrimin përkatës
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
    <!-- Përcakton karakteret dhe përshtatjen për telefona -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Titulli që shfaqet në shfletues -->
    <title>Huazimet e mia | Biblioteka Ime</title>

    <!-- Lidh fontet nga Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@500;700&display=swap" rel="stylesheet">

    <!-- Lidh dokumentin CSS për dizajnin e faqes -->
    <link rel="stylesheet" href="theme.css?v=1">
</head>

<!-- Fillimi i trupit të faqes -->
<body class="loans-page">

<!-- Header: pjesa e sipërme e faqes -->
<header class="app-header">

    <!-- Emri dhe logoja e bibliotekës -->
    <a class="app-brand" href="dashboard.php">
        <b>B</b> BIBLIOTEKA IME
    </a>

    <!-- Menyja e navigimit -->
    <nav>
        <a href="dashboard.php">Paneli</a>
        <a href="explorimilibrat.php">Librat</a>
        <a href="logout.php">Dil</a>
    </nav>

</header>

<!-- Pjesa kryesore e faqes -->
<main class="container">

    <!-- Titulli dhe përshkrimi i faqes -->
    <div class="titulli">
        <h2>Huazimet e mia</h2>
        <p>Këtu mund t'i shikosh librat që ke rezervuar ose huazuar.</p>
    </div>

    <!-- Shfaq mesazhin nëse ekziston -->
    <?php if ($mesazhi !== ""): ?>

        <div class="mesazhi <?= h($lloji) ?>">
            <?= h($mesazhi) ?>
        </div>

    <?php endif; ?>

    <!-- Kontrollon nëse ka gabim me databazën -->
    <?php if ($gabimDB): ?>

        <div class="mesazhi gabim">
            Nuk mund të ngarkohen huazimet. Kontrollo tabelat dhe kolonat në databazë.
        </div>

    <!-- Kontrollon nëse përdoruesi nuk ka asnjë huazim -->
    <?php elseif (count($huazimet) === 0): ?>

        <div class="bosh">
            <h3>📖 Nuk ke ende huazime</h3>
            <p>Kur të rezervosh një libër, ai do të shfaqet këtu.</p>
            <br>

            <!-- Butoni për të eksploruar librat -->
            <a href="explorimilibrat.php" class="butoni-panelit">
                Eksploro librat
            </a>
        </div>

    <!-- Nëse ka huazime, fillon shfaqja e tyre -->
    <?php else: ?>

        <div class="lista">

            <!-- Cikli i cili i shfaq të gjitha huazimet -->
            <?php foreach ($huazimet as $huazimi): ?>

                <?php
                    // Merr statusin e librit
                    $statusi = strtolower(trim($huazimi["statusi"] ?? ""));

                    // Krijon klasën CSS sipas statusit
                    $klasaStatusit = "status-" . $statusi;
                ?>

                <!-- Karta ku paraqiten të dhënat e librit -->
                <div class="karta">

                    <!-- Ikona e librit -->
                    <div class="ikona">📘</div>

                    <!-- Titulli i librit -->
                    <h3><?= h($huazimi["titulli"]) ?></h3>

                    <!-- Detajet e librit dhe datat -->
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

                    <!-- Shfaq statusin e librit në gjuhën shqipe -->
                    <div>
                        <span class="statusi <?= h($klasaStatusit) ?>">
                            <?= h(statusiShqip($statusi)) ?>
                        </span>
                    </div>

                    <!-- Nëse është nxënës dhe libri është huazuar ose rezervuar -->
                    <?php if (
                        $eshteNxenes &&
                        in_array($statusi, ["huazuar", "rezervuar"], true)
                    ): ?>

                        <!-- Formulari për kërkesën e kthimit -->
                        <form method="POST" action="huazimet.php"
                              onsubmit="return confirm('A dëshiron të dërgosh kërkesën për kthimin e këtij libri?');">

                            <!-- Tregon se veprimi është kërkesë për kthim -->
                            <input
                                type="hidden"
                                name="action"
                                value="kerko_kthimin"
                            >

                            <!-- Dërgon ID-në e huazimit -->
                            <input
                                type="hidden"
                                name="huazimi_id"
                                value="<?= (int)$huazimi["id"] ?>"
                            >

                            <!-- Butoni për kthimin e librit -->
                            <button
                                type="submit"
                                class="butoni-kthimit"
                            >
                                ↩ Kthe librin
                            </button>

                        </form>

                    <!-- Nëse kërkesa për kthim është dërguar -->
                    <?php elseif ($statusi === "kerkese_kthimi"): ?>

                        <button class="butoni-kthimit" disabled>
                            Në pritje të konfirmimit nga administratori
                        </button>

                    <!-- Nëse libri është kthyer -->
                    <?php elseif ($statusi === "kthyer"): ?>

                        <button class="butoni-kthimit" disabled>
                            ✓ Libri është kthyer
                        </button>

                    <?php endif; ?>

                </div>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</main>

<!-- Pjesa e poshtme e faqes (Footer) -->
<footer>
    © <?= date("Y") ?> Biblioteka Ime - Të gjitha të drejtat e rezervuara.
</footer>

</body>
</html>
