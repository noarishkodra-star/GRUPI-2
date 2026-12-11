<?php
// Kontrollon nëse sesioni nuk është nisur dhe e nis atë.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Përfshin lidhjen me databazën.
require_once "db.php";

// Kontrollon nëse përdoruesi është i kyçur.
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Merr ID-në e përdoruesit nga sesioni.
$user_id = (int) $_SESSION["user_id"];

/* Merr të dhënat dhe rolin e përdoruesit nga databaza */
$stmt = $conn->prepare("
    SELECT emri, roli
    FROM users
    WHERE id = ?
");

// Kontrollon nëse pyetja SQL është përgatitur me sukses.
if (!$stmt) {
    die("Gabim gjatë kontrollimit të përdoruesit.");
}

// Lidh ID-në me pyetjen SQL.
$stmt->bind_param("i", $user_id);

// Ekzekuton pyetjen.
$stmt->execute();

// Merr rezultatin nga databaza.
$rezultati = $stmt->get_result();

// Merr të dhënat e përdoruesit si varg.
$perdoruesi = $rezultati->fetch_assoc();

// Mbyll deklaratën SQL.
$stmt->close();

// Nëse përdoruesi nuk gjendet, e mbyll sesionin dhe e ridrejton.
if (!$perdoruesi) {
    session_destroy();
    header("Location: login.php");
    exit;
}

// Merr emrin dhe rolin e përdoruesit.
$emri = $perdoruesi["emri"] ?? "Përdorues";
$roli = strtolower(trim($perdoruesi["roli"] ?? ""));

/* Rregullo rolin nëse është bosh */
if ($roli === "" || $roli === "pa rol") {

    // Nëse roli mungon, përdoruesit i caktohet roli nxënës.
    $roli = "nxenes/e";

    // Përgatit pyetjen për ndryshimin e rolit në databazë.
    $ndrysho = $conn->prepare("
        UPDATE users
        SET roli = ?
        WHERE id = ?
    ");

    // Lidh rolin dhe ID-në me pyetjen.
    $ndrysho->bind_param("si", $roli, $user_id);

    // Ekzekuton ndryshimin.
    $ndrysho->execute();

    // Mbyll deklaratën.
    $ndrysho->close();
}

/* Njohja e roleve */

// Lista e formave të mundshme të rolit nxënës.
$roletNxenes = [
    "nxenes",
    "nxenes/e",
    "nxënës",
    "nxënës/e"
];

// Lista e formave të mundshme të rolit administrator.
$roletAdmin = [
    "administrator",
    "admin"
];

// Kontrollon nëse përdoruesi është nxënës.
$eshteNxenes = in_array($roli, $roletNxenes, true);

// Kontrollon nëse përdoruesi është administrator.
$eshteAdmin = in_array($roli, $roletAdmin, true);

// Ruajnë emrin dhe rolin në sesion.
$_SESSION["emri"] = $emri;
$_SESSION["roli"] = $roli;

/* Funksioni për sigurinë e tekstit */
function h($teksti) {

    // Pastron tekstin para shfaqjes në HTML.
    // Kjo ndihmon në parandalimin e sulmeve XSS.
    return htmlspecialchars(
        (string)$teksti,
        ENT_QUOTES,
        "UTF-8"
    );
}

/* Mesazhet */

// Variablat që ruajnë mesazhin dhe llojin e tij.
$mesazhi = "";
$lloji = "";

// Kontrollon nëse ekziston një mesazh në sesion.
if (isset($_SESSION["mesazhi_huazimit"])) {

    // Merr tekstin dhe llojin e mesazhit.
    $mesazhi = $_SESSION["mesazhi_huazimit"]["teksti"];
    $lloji = $_SESSION["mesazhi_huazimit"]["lloji"];

    // E fshin mesazhin nga sesioni pasi është lexuar.
    unset($_SESSION["mesazhi_huazimit"]);
}

/* Kërkesa për kthimin e librit */

// Kontrollon nëse formulari është dërguar me metodën POST.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Kontrollon nëse veprimi i kërkuar është kthimi i librit.
    if (($_POST["action"] ?? "") === "kerko_kthimin") {

        try {

            // Vetëm nxënësit mund të kërkojnë kthimin e librave.
            if (!$eshteNxenes) {
                throw new Exception(
                    "Vetëm nxënësit mund të kërkojnë kthimin e librave."
                );
            }

            // Merr ID-në e huazimit nga formulari.
            $huazimi_id = (int)($_POST["huazimi_id"] ?? 0);

            // Kontrollon nëse ID-ja është e vlefshme.
            if ($huazimi_id <= 0) {
                throw new Exception("Huazimi nuk është i vlefshëm.");
            }

            /*
             * Lejohet kërkesa për kthim si për librin e rezervuar,
             * ashtu edhe për librin e huazuar.
             */

            // Përgatit pyetjen për ndryshimin e statusit të huazimit.
            $stmt = $conn->prepare("
                UPDATE borrowings
                SET statusi = 'kerkese_kthimi'
                WHERE id = ?
                AND user_id = ?
                AND statusi IN ('huazuar', 'rezervuar')
            ");

            // Kontrollon nëse pyetja është përgatitur me sukses.
            if (!$stmt) {
                throw new Exception("Gabim në përgatitjen e kërkesës.");
            }

            // Lidh ID-në e huazimit dhe ID-në e përdoruesit.
            $stmt->bind_param(
                "ii",
                $huazimi_id,
                $user_id
            );

            // Ekzekuton ndryshimin në databazë.
            $stmt->execute();

            // Kontrollon nëse është ndryshuar një rresht.
            if ($stmt->affected_rows === 1) {

                // Ruhet mesazhi i suksesit në sesion.
                $_SESSION["mesazhi_huazimit"] = [
                    "teksti" => "Kërkesa për kthimin e librit u dërgua me sukses te administratori!",
                    "lloji" => "sukses"
                ];

            } else {

                // Ruhet mesazhi nëse kërkesa nuk u krye.
                $_SESSION["mesazhi_huazimit"] = [
                    "teksti" => "Kërkesa nuk u dërgua. Libri mund të jetë kthyer ose kërkesa është dërguar më parë.",
                    "lloji" => "gabim"
                ];
            }

            // Mbyll deklaratën SQL.
            $stmt->close();

        } catch (Throwable $e) {

            // Në rast gabimi, ruan mesazhin përkatës në sesion.
            $_SESSION["mesazhi_huazimit"] = [
                "teksti" => $e->getMessage(),
                "lloji" => "gabim"
            ];
        }

        // E ridrejton përdoruesin përsëri te faqja e huazimeve.
        header("Location: huazimet.php");
        exit;
    }
}

/* Merr huazimet e përdoruesit */

// Krijon një varg bosh ku do të ruhen huazimet.
$huazimet = [];

// Tregon nëse ka ndodhur gabim gjatë komunikimit me databazën.
$gabimDB = false;

try {

    // Merr të dhënat e huazimeve dhe informacionet e librave.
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

    // Kontrollon nëse pyetja është përgatitur me sukses.
    if (!$stmt) {
        throw new Exception("Gabim gjatë marrjes së huazimeve.");
    }

    // Lidh ID-në e përdoruesit me pyetjen.
    $stmt->bind_param("i", $user_id);

    // Ekzekuton pyetjen.
    $stmt->execute();

    // Merr rezultatin nga databaza.
    $rezultati = $stmt->get_result();

    // Kalon nëpër secilin huazim dhe e ruan në varg.
    while ($rreshti = $rezultati->fetch_assoc()) {
        $huazimet[] = $rreshti;
    }

    // Mbyll deklaratën SQL.
    $stmt->close();

} catch (Throwable $e) {

    // Nëse ndodh gabim, aktivizon variablën e gabimit.
    $gabimDB = true;
}

/* Përkthimi i statusit */
function statusiShqip($statusi) {

    // Kontrollon statusin dhe e kthen në tekst shqip.
    switch (strtolower(trim($statusi))) {

        case "rezervuar":
            return "I rezervuar";

        case "huazuar":
            return "I huazuar";

        case "kerkese_kthimi":
            return "Kërkesë për kthim";

        case "kthyer":
            return "I kthyer";

        // Nëse statusi nuk njihet, kthen këtë tekst.
        default:
            return "Status i panjohur";
    }
}
?>

<!-- Fillon dokumenti HTML dhe cakton gjuhën shqipe. -->
<!DOCTYPE html>
<html lang="sq">

<head>
    <!-- Përcakton kodimin e shkronjave. -->
    <meta charset="UTF-8">

    <!-- Përshtat faqen me madhësinë e ekranit të pajisjes. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Titulli që shfaqet në skedën e shfletuesit. -->
    <title>Huazimet e mia | Biblioteka Ime</title>

    <!-- Fillon pjesa e dizajnit CSS. -->
    <style>

        /* Heq hapësirat standarde dhe unifikon madhësitë e elementeve. */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        /* Stili i përgjithshëm i faqes. */
        body {
            font-family: Arial, sans-serif;
            background: #f1f4f9;
            color: #172b49;
            min-height: 100vh;
        }

        /* Dizajni i pjesës së sipërme të faqes. */
        header {
            background: linear-gradient(135deg, #102442, #173f70);
            color: white;
            padding: 25px 6%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        /* Madhësia e titullit në header. */
        header h1 {
            font-size: 25px;
        }

        /* Dizajni i tekstit përshëndetës në header. */
        header p {
            color: #d8e2ef;
            margin-top: 6px;
        }

        /* Dizajni i butonit për kthim te paneli. */
        .butoni-panelit {
            display: inline-block;
            background: #d8b66a;
            color: #102442;
            padding: 12px 19px;
            border-radius: 9px;
            text-decoration: none;
            font-weight: bold;
            transition: 0.3s;
        }

        /* Efekti kur mausi kalon mbi butonin e panelit. */
        .butoni-panelit:hover {
            background: white;
            transform: translateY(-2px);
        }

        /* Përcakton gjerësinë dhe pozicionin e përmbajtjes kryesore. */
        .container {
            width: 92%;
            max-width: 1150px;
            margin: 35px auto;
        }

        /* Hapësira poshtë titullit të faqes. */
        .titulli {
            margin-bottom: 25px;
        }

        /* Dizajni i titullit kryesor. */
        .titulli h2 {
            font-size: 27px;
            color: #102442;
            margin-bottom: 8px;
        }

        /* Ngjyra e tekstit shpjegues. */
        .titulli p {
            color: #68778c;
        }

        /* Dizajni i përgjithshëm i mesazheve. */
        .mesazhi {
            padding: 15px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: bold;
        }

        /* Ngjyrat për mesazhin e suksesit. */
        .sukses {
            background: #e1f7e9;
            color: #176b35;
            border: 1px solid #a8dfb8;
        }

        /* Ngjyrat për mesazhin e gabimit. */
        .gabim {
            background: #ffe6e6;
            color: #a32222;
            border: 1px solid #f2b4b4;
        }

        /* Shfaq kartelat e huazimeve në formë rrjete. */
        .lista {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(270px, 1fr));
            gap: 22px;
        }

        /* Dizajni i kartelës së secilit huazim. */
        .karta {
            background: white;
            border-radius: 15px;
            padding: 23px;
            box-shadow: 0 5px 20px rgba(16, 36, 66, 0.08);
            border: 1px solid #e5eaf1;
            transition: 0.3s;
        }

        /* Efekti kur mausi kalon mbi kartelë. */
        .karta:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 25px rgba(16, 36, 66, 0.13);
        }

        /* Dizajni i ikonës së librit. */
        .ikona {
            width: 52px;
            height: 52px;
            border-radius: 12px;
            background: #eaf0f8;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 27px;
            margin-bottom: 17px;
        }

        /* Dizajni i titullit të librit. */
        .karta h3 {
            color: #102442;
            font-size: 20px;
            margin-bottom: 12px;
        }

        /* Dizajni i informacioneve të librit. */
        .detajet {
            color: #64748b;
            line-height: 1.8;
            font-size: 14px;
            margin-bottom: 15px;
        }

        /* Dizajni i përgjithshëm i statusit. */
        .statusi {
            display: inline-block;
            padding: 8px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 17px;
        }

        /* Ngjyra për statusin e rezervuar. */
        .status-rezervuar {
            background: #e7efff;
            color: #2454a6;
        }

        /* Ngjyra për statusin e huazuar. */
        .status-huazuar {
            background: #fff1d6;
            color: #9b6500;
        }

        /* Ngjyra për kërkesën e kthimit. */
        .status-kerkese_kthimi {
            background: #f0e9ff;
            color: #6539a5;
        }

        /* Ngjyra për librin e kthyer. */
        .status-kthyer {
            background: #e0f5e7;
            color: #18733a;
        }

        /* Dizajni i butonit për kërkesën e kthimit. */
        .butoni-kthimit {
            display: block;
            width: 100%;
            border: none;
            background: #d8b66a;
            color: #102442;
            padding: 13px;
            border-radius: 9px;
            font-weight: bold;
            font-size: 15px;
            cursor: pointer;
            transition: 0.3s;
        }

        /* Efekti kur mausi kalon mbi butonin e kthimit. */
        .butoni-kthimit:hover {
            background: #102442;
            color: white;
        }

        /* Dizajni i butonit kur është i çaktivizuar. */
        .butoni-kthimit:disabled {
            background: #e5e7eb;
            color: #777;
            cursor: not-allowed;
        }

        /* Dizajni kur përdoruesi nuk ka ende huazime. */
        .bosh {
            background: white;
            padding: 45px 20px;
            text-align: center;
            border-radius: 15px;
            color: #64748b;
            box-shadow: 0 5px 20px rgba(16, 36, 66, 0.06);
        }

        /* Dizajni i titullit në hapësirën bosh. */
        .bosh h3 {
            color: #102442;
            margin-bottom: 10px;
        }

        /* Dizajni i fundit të faqes. */
        footer {
            text-align: center;
            color: #8490a0;
            padding: 30px 15px;
            font-size: 13px;
        }

        /* Përshtat faqen për ekranet e telefonave. */
        @media (max-width: 600px) {

            /* Zvogëlon hapësirën e header-it në telefon. */
            header {
                padding: 20px;
            }

            /* Zvogëlon titullin në ekranet e vogla. */
            header h1 {
                font-size: 21px;
            }

            /* Ndryshon hapësirën e përmbajtjes kryesore. */
            .container {
                margin: 25px auto;
            }

            /* Zvogëlon titullin e faqes në telefon. */
            .titulli h2 {
                font-size: 23px;
            }
        }
    </style>
</head>

<body>

<!-- Kreu i faqes me emrin e bibliotekës dhe butonin e panelit. -->
<header>

    <div>
        <!-- Shfaq emrin e bibliotekës. -->
        <h1>📚 Biblioteka Ime</h1>

        <!-- Përshëndet përdoruesin duke shfaqur emrin e tij. -->
        <p>Mirë se erdhe, <?= h($emri) ?>!</p>
    </div>

    <!-- Lidhja për t'u kthyer në panelin kryesor. -->
    <a href="dashboard.php" class="butoni-panelit">
        ← Kthehu te paneli
    </a>

</header>

<!-- Fillon përmbajtja kryesore e faqes. -->
<main class="container">

    <!-- Titulli dhe përshkrimi i faqes së huazimeve. -->
    <div class="titulli">
        <h2>Huazimet e mia</h2>
        <p>Këtu mund t'i shikosh librat që ke rezervuar ose huazuar.</p>
    </div>

    <!-- Kontrollon nëse duhet të shfaqet një mesazh. -->
    <?php if ($mesazhi !== ""): ?>

        <!-- Shfaq mesazhin me klasën përkatëse të suksesit ose gabimit. -->
        <div class="mesazhi <?= h($lloji) ?>">
            <?= h($mesazhi) ?>
        </div>

    <?php endif; ?>

    <!-- Kontrollon nëse ka ndodhur gabim gjatë marrjes së të dhënave. -->
    <?php if ($gabimDB): ?>

        <!-- Shfaq mesazhin e gabimit nga databaza. -->
        <div class="mesazhi gabim">
            Nuk mund të ngarkohen huazimet. Kontrollo tabelat dhe kolonat në databazë.
        </div>

    <!-- Kontrollon nëse përdoruesi nuk ka asnjë huazim. -->
    <?php elseif (count($huazimet) === 0): ?>

        <!-- Shfaq mesazh kur lista e huazimeve është bosh. -->
        <div class="bosh">
            <h3>📖 Nuk ke ende huazime</h3>
            <p>Kur të rezervosh një libër, ai do të shfaqet këtu.</p>
            <br>

            <!-- Lidhja për të parë librat e bibliotekës. -->
            <a href="explorimilibrat.php" class="butoni-panelit">
                Eksploro librat
            </a>
        </div>

    <?php else: ?>

        <!-- Krijon rrjetën ku do të shfaqen kartelat e huazimeve. -->
        <div class="lista">

            <!-- Kalon nëpër të gjitha huazimet e përdoruesit. -->
            <?php foreach ($huazimet as $huazimi): ?>

                <?php
                    // Merr statusin e huazimit dhe e kthen në shkronja të vogla.
                    $statusi = strtolower(trim($huazimi["statusi"] ?? ""));

                    // Krijon klasën CSS sipas statusit të librit.
                    $klasaStatusit = "status-" . $statusi;
                ?>

                <!-- Kartela individuale e huazimit. -->
                <div class="karta">

                    <!-- Ikona që paraqet librin. -->
                    <div class="ikona">📘</div>

                    <!-- Shfaq titullin e librit. -->
                    <h3><?= h($huazimi["titulli"]) ?></h3>

                    <!-- Shfaq detajet e librit dhe datat e huazimit. -->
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

                    <!-- Shfaq statusin e librit në gjuhën shqipe. -->
                    <div>
                        <span class="statusi <?= h($klasaStatusit) ?>">
                            <?= h(statusiShqip($statusi)) ?>
                        </span>
                    </div>

                    <!-- Shfaq butonin e kthimit vetëm për nxënësit me status të lejuar. -->
                    <?php if (
                        $eshteNxenes &&
                        in_array($statusi, ["huazuar", "rezervuar"], true)
                    ): ?>

                        <!-- Formulari për dërgimin e kërkesës për kthim. -->
                        <form method="POST" action="huazimet.php"
                              onsubmit="return confirm('A dëshiron të dërgosh kërkesën për kthimin e këtij libri?');">

                            <!-- Tregon se veprimi i formularit është kërkesë për kthim. -->
                            <input
                                type="hidden"
                                name="action"
                                value="kerko_kthimin"
                            >

                            <!-- Dërgon ID-në e huazimit në PHP. -->
                            <input
                                type="hidden"
                                name="huazimi_id"
                                value="<?= (int)$huazimi["id"] ?>"
                            >

                            <!-- Butoni që dërgon kërkesën për kthim. -->
                            <button
                                type="submit"
                                class="butoni-kthimit"
                            >
                                ↩ Kthe librin
                            </button>

                        </form>

                    <!-- Nëse kërkesa është dërguar, shfaq mesazhin në pritje. -->
                    <?php elseif ($statusi === "kerkese_kthimi"): ?>

                        <button class="butoni-kthimit" disabled>
                            Në pritje të konfirmimit nga administratori
                        </button>

                    <!-- Nëse libri është kthyer, shfaq konfirmimin. -->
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

<!-- Fundi i faqes me vitin aktual dhe të drejtat e rezervuara. -->
<footer>
    © <?= date("Y") ?> Biblioteka Ime - Të gjitha të drejtat e rezervuara.
</footer>

</body>
</html>
