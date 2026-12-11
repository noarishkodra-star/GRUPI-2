<?php // fillon kodi PHP
if (session_status() === PHP_SESSION_NONE) { // menaxhon sesionin e përdoruesit
    session_start(); // menaxhon sesionin e përdoruesit
} // mbyll bllokun

// Lidhja me databazën
require_once "db.php"; // përfshin skedarin e nevojshëm
require_once "siguria.php"; // përfshin skedarin e nevojshëm
csrf_kontrollo(); // mbrojtje CSRF për çdo POST
tabela_vleresimeve($conn); // siguro tabelën e vlerësimeve

// Pa kyçje -> kthehu te login
if (!isset($_SESSION["user_id"])) { // kontrollon kushtin
    header("Location: login.php"); // ridrejton te faqja tjetër
    exit; // ndalon skriptin
} // mbyll bllokun

$user_id = (int) $_SESSION["user_id"]; // vendos vlerën e user_id

/* Merr të dhënat dhe rolin nga databaza */
$stmt = $conn->prepare("
    SELECT emri, roli
    FROM users
    WHERE id = ?
"); // instruksion PHP

if (!$stmt) { // kontrollon kushtin
    die("Gabim gjatë kontrollimit të përdoruesit."); // ndalon skriptin
} // mbyll bllokun

$stmt->bind_param("i", $user_id); // lidh vlerat me kërkesën
$stmt->execute(); // ekzekuton kërkesën

$rezultati = $stmt->get_result(); // vendos vlerën e rezultati
$perdoruesi = $rezultati->fetch_assoc(); // lexon rreshtin nga rezultati
$stmt->close(); // mbyll kërkesën

if (!$perdoruesi) { // kontrollon kushtin
    // Mbyll sesionin
    session_destroy(); // menaxhon sesionin e përdoruesit
    header("Location: login.php"); // ridrejton te faqja tjetër
    exit; // ndalon skriptin
} // mbyll bllokun

$emri = $perdoruesi["emri"] ?? "Përdorues"; // vendos vlerën e emri
$roli = strtolower(trim($perdoruesi["roli"] ?? "")); // vendos vlerën e roli

/* Rregullo rolin nëse është bosh */
if ($roli === "" || $roli === "pa rol") { // kontrollon kushtin
    $roli = "nxenes/e"; // vendos vlerën e roli

    $ndrysho = $conn->prepare("
        UPDATE users
        SET roli = ?
        WHERE id = ?
    "); // instruksion PHP

    $ndrysho->bind_param("si", $roli, $user_id); // lidh vlerat me kërkesën
    $ndrysho->execute(); // ekzekuton kërkesën
    $ndrysho->close(); // mbyll kërkesën
} // mbyll bllokun

/* Njohja e roleve */
$roletNxenes = [ // vendos vlerën e roletNxenes
    "nxenes", // instruksion PHP
    "nxenes/e", // instruksion PHP
    "nxënës", // instruksion PHP
    "nxënës/e" // instruksion PHP
]; // mbyll bllokun

$roletAdmin = [ // vendos vlerën e roletAdmin
    "administrator", // instruksion PHP
    "admin" // instruksion PHP
]; // mbyll bllokun

$eshteNxenes = in_array($roli, $roletNxenes, true); // vendos vlerën e eshteNxenes
$eshteAdmin = in_array($roli, $roletAdmin, true); // vendos vlerën e eshteAdmin

$_SESSION["emri"] = $emri; // vendos vlerën e _SESSION
$_SESSION["roli"] = $roli; // vendos vlerën e _SESSION

/* Funksioni për sigurinë e tekstit */
function h($teksti) { // funksioni h
    return htmlspecialchars( // kthen rezultatin
        (string)$teksti, // instruksion PHP
        ENT_QUOTES, // instruksion PHP
        "UTF-8" // instruksion PHP
    ); // mbyll bllokun
} // mbyll bllokun

/* Mesazhet */
$mesazhi = ""; // vendos vlerën e mesazhi
$lloji = ""; // vendos vlerën e lloji

if (isset($_SESSION["mesazhi_huazimit"])) { // kontrollon kushtin
    $mesazhi = $_SESSION["mesazhi_huazimit"]["teksti"]; // vendos vlerën e mesazhi
    $lloji = $_SESSION["mesazhi_huazimit"]["lloji"]; // vendos vlerën e lloji

    unset($_SESSION["mesazhi_huazimit"]); // instruksion PHP
} // mbyll bllokun

/* Vlerësimi me yje, vetëm për libra të kthyer */
if (($_POST["action"] ?? "") === "vlereso") {
    $hid = (int)($_POST["huazimi_id"] ?? 0); // huazimi
    $yje = (int)($_POST["yje"] ?? 0); // 1 deri 5
    if ($yje >= 1 && $yje <= 5) {
        // ruhet vetëm nëse huazimi është i këtij përdoruesi dhe është kthyer
        $q = $conn->prepare("INSERT INTO vleresimet (huazimi_id, user_id, book_id, yje)
            SELECT id, user_id, book_id, ? FROM borrowings
            WHERE id = ? AND user_id = ? AND statusi = 'kthyer'
            ON DUPLICATE KEY UPDATE yje = ?");
        $q->bind_param("iiii", $yje, $hid, $user_id, $yje);
        $q->execute();
    }
    header("Location: huazimet.php");
    exit;
}

/* Kërkesa për kthimin e librit */
if ($_SERVER["REQUEST_METHOD"] === "POST") { // kontrollon kushtin

    if (($_POST["action"] ?? "") === "kerko_kthimin") { // kontrollon kushtin

        try { // provon veprimin

            if (!$eshteNxenes) { // kontrollon kushtin
                throw new Exception( // ngre një gabim
                    "Vetëm nxënësit mund të kërkojnë kthimin e librave." // instruksion PHP
                ); // mbyll bllokun
            } // mbyll bllokun

            $huazimi_id = (int)($_POST["huazimi_id"] ?? 0); // vendos vlerën e huazimi_id

            if ($huazimi_id <= 0) { // kontrollon kushtin
                throw new Exception("Huazimi nuk është i vlefshëm."); // ngre një gabim
            } // mbyll bllokun

            /*
             * Lejohet kërkesa për kthim si për librin e rezervuar,
             * ashtu edhe për librin e huazuar.
             */ // instruksion PHP
            $stmt = $conn->prepare("
                UPDATE borrowings
                SET statusi = 'kerkese_kthimi'
                WHERE id = ?
                AND user_id = ?
                AND statusi IN ('huazuar', 'rezervuar')
            "); // instruksion PHP

            if (!$stmt) { // kontrollon kushtin
                throw new Exception("Gabim në përgatitjen e kërkesës."); // ngre një gabim
            } // mbyll bllokun

            $stmt->bind_param( // lidh vlerat me kërkesën
                "ii", // instruksion PHP
                $huazimi_id, // instruksion PHP
                $user_id // instruksion PHP
            ); // mbyll bllokun

            $stmt->execute(); // ekzekuton kërkesën

            if ($stmt->affected_rows === 1) { // kontrollon kushtin

                $_SESSION["mesazhi_huazimit"] = [ // vendos vlerën e _SESSION
                    "teksti" => "Kërkesa për kthimin e librit u dërgua me sukses te administratori!", // çift çelës dhe vlerë
                    "lloji" => "sukses" // çift çelës dhe vlerë
                ]; // mbyll bllokun

            } else { // rasti përndryshe

                $_SESSION["mesazhi_huazimit"] = [ // vendos vlerën e _SESSION
                    "teksti" => "Kërkesa nuk u dërgua. Libri mund të jetë kthyer ose kërkesa është dërguar më parë.", // çift çelës dhe vlerë
                    "lloji" => "gabim" // çift çelës dhe vlerë
                ]; // mbyll bllokun
            } // mbyll bllokun

            $stmt->close(); // mbyll kërkesën

        } catch (Throwable $e) { // kap gabimin

            $_SESSION["mesazhi_huazimit"] = [ // vendos vlerën e _SESSION
                "teksti" => $e->getMessage(), // çift çelës dhe vlerë
                "lloji" => "gabim" // çift çelës dhe vlerë
            ]; // mbyll bllokun
        } // mbyll bllokun

        header("Location: huazimet.php"); // ridrejton te faqja tjetër
        exit; // ndalon skriptin
    } // mbyll bllokun
} // mbyll bllokun

/* Merr huazimet e përdoruesit */
$huazimet = []; // vendos vlerën e huazimet
$gabimDB = false; // vendos vlerën e gabimDB

try { // provon veprimin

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
    "); // instruksion PHP

    if (!$stmt) { // kontrollon kushtin
        throw new Exception("Gabim gjatë marrjes së huazimeve."); // ngre një gabim
    } // mbyll bllokun

    $stmt->bind_param("i", $user_id); // lidh vlerat me kërkesën
    $stmt->execute(); // ekzekuton kërkesën

    $rezultati = $stmt->get_result(); // vendos vlerën e rezultati

    while ($rreshti = $rezultati->fetch_assoc()) { // lexon rreshtin nga rezultati
        $huazimet[] = $rreshti; // shton element te lista huazimet
    } // mbyll bllokun

    $stmt->close(); // mbyll kërkesën

} catch (Throwable $e) { // kap gabimin
    $gabimDB = true; // vendos vlerën e gabimDB
} // mbyll bllokun

/* Përkthimi i statusit */
function statusiShqip($statusi) { // funksioni statusiShqip

    switch (strtolower(trim($statusi))) { // instruksion PHP

        case "rezervuar": // instruksion PHP
            return "I rezervuar"; // kthen rezultatin

        case "huazuar": // instruksion PHP
            return "I huazuar"; // kthen rezultatin

        case "kerkese_kthimi": // instruksion PHP
            return "Kërkesë për kthim"; // kthen rezultatin

        case "kthyer": // instruksion PHP
            return "I kthyer"; // kthen rezultatin

        default: // instruksion PHP
            return "Status i panjohur"; // kthen rezultatin
    } // mbyll bllokun
} // mbyll bllokun
?> <!-- tekst ose element i faqes -->

<!DOCTYPE html> <!-- dokument HTML5 -->
<html lang="sq"> <!-- tekst ose element i faqes -->

<head> <!-- koka e dokumentit -->
    <meta charset="UTF-8"> <!-- të dhëna për shfletuesin -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- të dhëna për shfletuesin -->

    <title>Huazimet e mia | Biblioteka Ime</title> <!-- titulli i skedës -->
<link rel="preconnect" href="https://fonts.googleapis.com"> <!-- lidh stilet ose fontet -->
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@500;700&display=swap" rel="stylesheet"> <!-- lidh stilet ose fontet -->
<link rel="stylesheet" href="theme.css?v=1"> <!-- lidh stilet ose fontet -->
</head> <!-- mbyll elementin head -->

<body class="loans-page"> <!-- trupi i faqes -->

<header class="app-header"> <!-- koka e dokumentit -->
    <a class="app-brand" href="dashboard.php"><b>B</b> BIBLIOTEKA IME</a> <!-- link -->
    <nav><a href="dashboard.php">Paneli</a><a href="explorimilibrat.php">Librat</a><a href="logout.php">Dil</a></nav> <!-- menyja -->
</header> <!-- mbyll elementin header -->

<main class="container"> <!-- përmbajtja kryesore -->

    <div class="titulli"> <!-- kuti përmbajtjeje -->
        <h2>Huazimet e mia</h2> <!-- titull -->
        <p>Këtu mund t'i shikosh librat që ke rezervuar ose huazuar.</p> <!-- paragraf -->
    </div> <!-- mbyll elementin div -->

    <?php if ($mesazhi !== ""): ?> <!-- fillon kodi PHP -->

        <div class="mesazhi <?= h($lloji) ?>"> <!-- kuti përmbajtjeje -->
            <?= h($mesazhi) ?> <!-- tekst ose element i faqes -->
        </div> <!-- mbyll elementin div -->

    <?php endif; ?> <!-- fillon kodi PHP -->

    <?php if ($gabimDB): ?> <!-- fillon kodi PHP -->

        <div class="mesazhi gabim"> <!-- kuti përmbajtjeje -->
            Nuk mund të ngarkohen huazimet. Kontrollo tabelat dhe kolonat në databazë. <!-- tekst ose element i faqes -->
        </div> <!-- mbyll elementin div -->

    <?php elseif (count($huazimet) === 0): ?> <!-- fillon kodi PHP -->

        <div class="bosh"> <!-- kuti përmbajtjeje -->
            <h3>📖 Nuk ke ende huazime</h3> <!-- titull -->
            <p>Kur të rezervosh një libër, ai do të shfaqet këtu.</p> <!-- paragraf -->
            <br> <!-- tekst ose element i faqes -->

            <a href="explorimilibrat.php" class="butoni-panelit"> <!-- link -->
                Eksploro librat <!-- tekst ose element i faqes -->
            </a> <!-- mbyll elementin a -->
        </div> <!-- mbyll elementin div -->

    <?php else: ?> <!-- fillon kodi PHP -->

        <div class="lista"> <!-- kuti përmbajtjeje -->

            <?php foreach ($huazimet as $huazimi): ?> <!-- fillon kodi PHP -->

                <?php // fillon kodi PHP
                    $statusi = strtolower(trim($huazimi["statusi"] ?? "")); // vendos vlerën e statusi
                    $klasaStatusit = "status-" . $statusi; // vendos vlerën e klasaStatusit
                ?> <!-- tekst ose element i faqes -->

                <div class="karta"> <!-- kuti përmbajtjeje -->

                    <div class="ikona">📘</div> <!-- kuti përmbajtjeje -->

                    <h3><?= h($huazimi["titulli"]) ?></h3> <!-- titull -->

                    <div class="detajet"> <!-- kuti përmbajtjeje -->

                        <strong>Autori:</strong> <!-- tekst ose element i faqes -->
                        <?= h($huazimi["autori"]) ?> <!-- tekst ose element i faqes -->
                        <br> <!-- tekst ose element i faqes -->

                        <strong>Kategoria:</strong> <!-- tekst ose element i faqes -->
                        <?= h($huazimi["kategoria"]) ?> <!-- tekst ose element i faqes -->
                        <br> <!-- tekst ose element i faqes -->

                        <strong>Data e huazimit:</strong> <!-- tekst ose element i faqes -->
                        <?= h($huazimi["data_huazimit"]) ?> <!-- tekst ose element i faqes -->
                        <br> <!-- tekst ose element i faqes -->

                        <strong>Data e kthimit:</strong> <!-- tekst ose element i faqes -->
                        <?= h($huazimi["data_kthimit"]) ?> <!-- tekst ose element i faqes -->

                    </div> <!-- mbyll elementin div -->

                    <div> <!-- kuti përmbajtjeje -->
                        <span class="statusi <?= h($klasaStatusit) ?>"> <!-- tekst i veçuar -->
                            <?= h(statusiShqip($statusi)) ?> <!-- tekst ose element i faqes -->
                        </span> <!-- mbyll elementin span -->
                    </div> <!-- mbyll elementin div -->

                    <?php if ( // fillon kodi PHP
                        $eshteNxenes && // instruksion PHP
                        in_array($statusi, ["huazuar", "rezervuar"], true) // instruksion PHP
                    ): ?> <!-- tekst ose element i faqes -->

                        <form method="POST" action="huazimet.php"
                              data-konfirmo="A dëshiron të dërgosh kërkesën për kthimin e këtij libri?"> <!-- tekst ose element i faqes -->
<?= csrf_fusha() ?> <!-- tekst ose element i faqes -->

                            <input
                                type="hidden"
                                name="action"
                                value="kerko_kthimin"
                            > <!-- tekst ose element i faqes -->

                            <input
                                type="hidden"
                                name="huazimi_id"
                                value="<?= (int)$huazimi["id"] ?>"
                            > <!-- tekst ose element i faqes -->

                            <button
                                type="submit"
                                class="butoni-kthimit"
                            > <!-- tekst ose element i faqes -->
                                ↩ Kthe librin <!-- tekst ose element i faqes -->
                            </button> <!-- mbyll elementin button -->

                        </form> <!-- mbyll elementin form -->

                    <?php elseif ($statusi === "kerkese_kthimi"): ?> <!-- fillon kodi PHP -->

                        <button class="butoni-kthimit" disabled> <!-- buton -->
                            Në pritje të konfirmimit nga administratori <!-- tekst ose element i faqes -->
                        </button> <!-- mbyll elementin button -->

                    <?php elseif ($statusi === "kthyer"): ?> <!-- fillon kodi PHP -->

                        <button class="butoni-kthimit" disabled> <!-- buton -->
                            ✓ Libri është kthyer <!-- tekst ose element i faqes -->
                        </button> <!-- mbyll elementin button -->

                        <form method="POST" action="huazimet.php" style="margin-top:12px"> <!-- vlerësimi -->
                            <?= csrf_fusha() ?>
                            <input type="hidden" name="action" value="vlereso">
                            <input type="hidden" name="huazimi_id" value="<?= (int)$huazimi["id"] ?>">
                            <div>Vlerëso librin:</div>
                            <?php for ($y = 1; $y <= 5; $y++): // pesë yje ?>
                                <button type="submit" name="yje" value="<?= $y ?>" aria-label="<?= $y ?> yje"
                                    style="background:none;border:0;cursor:pointer;font-size:28px;color:#d99a16;padding:2px"><?= $y <= (int)$huazimi["yje"] ? "★" : "☆" ?></button>
                            <?php endfor; ?>
                        </form>

                    <?php endif; ?> <!-- fillon kodi PHP -->

                </div> <!-- mbyll elementin div -->

            <?php endforeach; ?> <!-- fillon kodi PHP -->

        </div> <!-- mbyll elementin div -->

    <?php endif; ?> <!-- fillon kodi PHP -->

</main> <!-- mbyll elementin main -->

<footer> <!-- fundi i faqes -->
    © <?= date("Y") ?> Biblioteka Ime - Të gjitha të drejtat e rezervuara. <!-- tekst ose element i faqes -->
</footer> <!-- mbyll elementin footer -->

<script src="konfirmo.js?v=1"></script>
</body> <!-- mbyll elementin body -->
</html> <!-- mbyll elementin html -->

