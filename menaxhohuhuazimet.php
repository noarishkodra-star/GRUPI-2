
<?php // fillon kodi PHP
if (session_status() === PHP_SESSION_NONE) { // menaxhon sesionin e përdoruesit
    session_start(); // menaxhon sesionin e përdoruesit
} // mbyll bllokun

// Lidhja me databazën
require_once "db.php"; // përfshin skedarin e nevojshëm
require_once "siguria.php"; // përfshin skedarin e nevojshëm
csrf_kontrollo(); // mbrojtje CSRF për çdo POST

// Pa kyçje -> kthehu te login
if (!isset($_SESSION["user_id"])) { // kontrollon kushtin
    header("Location: login.php"); // ridrejton te faqja tjetër
    exit; // ndalon skriptin
} // mbyll bllokun

$roli = roli_aktual($conn); // roli merret nga databaza

if (!in_array($roli, ["administrator", "admin"], true)) { // kontrollon kushtin
    die("Nuk ke leje për këtë faqe."); // ndalon skriptin
} // mbyll bllokun

$mesazhi = ""; // vendos vlerën e mesazhi
$lloji = ""; // vendos vlerën e lloji

// Pastron tekstin para shfaqjes (mbrojtje XSS)
function h($v) { // funksioni h
    return htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8"); // kthen rezultatin
} // mbyll bllokun

// Konfirmimi i kthimit të librit
if ($_SERVER["REQUEST_METHOD"] === "POST" && // kontrollon kushtin
    ($_POST["action"] ?? "") === "konfirmo_kthimin") { // instruksion PHP

    $huazimi_id = (int)($_POST["huazimi_id"] ?? 0); // vendos vlerën e huazimi_id
    $filloi = false; // vendos vlerën e filloi

    try { // provon veprimin
        if ($huazimi_id <= 0) { // kontrollon kushtin
            throw new Exception("Huazimi nuk është i vlefshëm."); // ngre një gabim
        } // mbyll bllokun

        // Transaksion: ose ruhen të gjitha ndryshimet, ose asnjë
        $conn->begin_transaction(); // fillon transaksionin
        $filloi = true; // vendos vlerën e filloi

        // Merr huazimin dhe blloko rreshtin
        $stmt = $conn->prepare( // përgatit kërkesën SQL
            "SELECT id, book_id, statusi
             FROM borrowings
             WHERE id = ?
             FOR UPDATE" // përditëson të dhëna
        ); // mbyll bllokun

        $stmt->bind_param("i", $huazimi_id); // lidh vlerat me kërkesën
        $stmt->execute(); // ekzekuton kërkesën

        $huazimi = $stmt->get_result()->fetch_assoc(); // lexon rreshtin nga rezultati
        $stmt->close(); // mbyll kërkesën

        if (!$huazimi || $huazimi["statusi"] !== "kerkese_kthimi") { // kontrollon kushtin
            throw new Exception("Kjo kërkesë është përpunuar ose nuk ekziston."); // ngre një gabim
        } // mbyll bllokun

        // Konfirmo kthimin
        $stmt = $conn->prepare( // përgatit kërkesën SQL
            "UPDATE borrowings
             SET statusi = 'kthyer'
             WHERE id = ? AND statusi = 'kerkese_kthimi'" // kushti i filtrimit
        ); // mbyll bllokun

        $stmt->bind_param("i", $huazimi_id); // lidh vlerat me kërkesën
        $stmt->execute(); // ekzekuton kërkesën

        if ($stmt->affected_rows !== 1) { // kontrollon kushtin
            throw new Exception("Kthimi nuk u konfirmua."); // ngre një gabim
        } // mbyll bllokun

        $stmt->close(); // mbyll kërkesën

        // Shto përsëri një kopje në stok
        $stmt = $conn->prepare( // përgatit kërkesën SQL
            "UPDATE books SET sasia = sasia + 1 WHERE id = ?" // përditëson të dhëna
        ); // mbyll bllokun

        $stmt->bind_param("i", $huazimi["book_id"]); // lidh vlerat me kërkesën
        $stmt->execute(); // ekzekuton kërkesën

        if ($stmt->affected_rows !== 1) { // kontrollon kushtin
            throw new Exception("Sasia e librit nuk u përditësua."); // ngre një gabim
        } // mbyll bllokun

        $stmt->close(); // mbyll kërkesën

        // Ruaj ndryshimet
        $conn->commit(); // ruan ndryshimet
        $filloi = false; // vendos vlerën e filloi

        $mesazhi = "Kthimi i librit u konfirmua me sukses!"; // vendos vlerën e mesazhi
        $lloji = "sukses"; // vendos vlerën e lloji

    } catch (Throwable $e) { // kap gabimin

        if ($filloi) { // kontrollon kushtin
            // Anulo ndryshimet kur ka gabim
            $conn->rollback(); // anulon ndryshimet
        } // mbyll bllokun

        $mesazhi = "Gabim: " . $e->getMessage(); // vendos vlerën e mesazhi
        $lloji = "gabim"; // vendos vlerën e lloji
    } // mbyll bllokun
} // mbyll bllokun

// Konfirmimi i dorëzimit: rezervimi kthehet në huazim
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "konfirmo_dorezimin") { // kontrollon kushtin
    $id = (int)($_POST["huazimi_id"] ?? 0); // vendos vlerën e id
    $stmt = $conn->prepare("UPDATE borrowings SET statusi = 'huazuar' WHERE id = ? AND statusi = 'rezervuar'"); // përgatit kërkesën SQL
    $stmt->bind_param("i", $id); // lidh vlerat me kërkesën
    $stmt->execute(); // ekzekuton kërkesën
    $ok = $stmt->affected_rows === 1; // vendos vlerën e ok
    $stmt->close(); // mbyll kërkesën
    $mesazhi = $ok ? "Dorëzimi u konfirmua." : "Rezervimi nuk u gjet."; // vendos vlerën e mesazhi
    $lloji = $ok ? "sukses" : "gabim"; // vendos vlerën e lloji
} // mbyll bllokun

// Merr të gjitha huazimet dhe emrat e nxënësve
$sql = "
    SELECT
        br.id,
        br.user_id,
        br.book_id,
        br.data_huazimit,
        br.data_kthimit,
        br.statusi,
        u.emri,
        u.username,
        b.titulli,
        b.autori
    FROM borrowings br
    INNER JOIN users u ON br.user_id = u.id
    INNER JOIN books b ON br.book_id = b.id
    ORDER BY
        CASE
            WHEN br.statusi = 'kerkese_kthimi' THEN 0
            WHEN br.statusi = 'huazuar' THEN 1
            ELSE 2
        END,
        br.id DESC
"; // instruksion PHP

$result = $conn->query($sql); // vendos vlerën e result

if (!$result) { // kontrollon kushtin
    die("Gabim gjatë marrjes së huazimeve: " . h($conn->error)); // ndalon skriptin
} // mbyll bllokun
?> <!-- tekst ose element i faqes -->

<!DOCTYPE html> <!-- dokument HTML5 -->
<html lang="sq"> <!-- tekst ose element i faqes -->
<head> <!-- koka e dokumentit -->
<meta charset="UTF-8"> <!-- të dhëna për shfletuesin -->
<meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- të dhëna për shfletuesin -->
<title>Menaxhimi i huazimeve</title> <!-- titulli i skedës -->
<link rel="preconnect" href="https://fonts.googleapis.com"> <!-- lidh stilet ose fontet -->
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@500;700&display=swap" rel="stylesheet"> <!-- lidh stilet ose fontet -->
<link rel="stylesheet" href="theme.css?v=1"> <!-- lidh stilet ose fontet -->
</head> <!-- mbyll elementin head -->

<body class="loans-admin"> <!-- trupi i faqes -->

<header class="app-header"> <!-- koka e dokumentit -->
    <a class="app-brand" href="dashboard.php"><b>B</b> BIBLIOTEKA IME</a> <!-- link -->
    <nav><span>Administratori</span><a href="dashboard.php">Paneli</a><a href="explorimilibrat.php">Librat</a><a href="logout.php">Dil</a></nav> <!-- menyja -->
</header> <!-- mbyll elementin header -->

<div class="container"> <!-- kuti përmbajtjeje -->

    <h1>Menaxhimi i huazimeve</h1> <!-- titull -->

    <p class="pershkrimi"> <!-- paragraf -->
        Shiko cilët nxënës kanë huazuar libra dhe konfirmo kthimet. <!-- tekst ose element i faqes -->
    </p> <!-- mbyll elementin p -->

    <?php if ($mesazhi !== ""): ?> <!-- fillon kodi PHP -->
        <div class="mesazhi <?= h($lloji) ?>"> <!-- kuti përmbajtjeje -->
            <?= h($mesazhi) ?> <!-- tekst ose element i faqes -->
        </div> <!-- mbyll elementin div -->
    <?php endif; ?> <!-- fillon kodi PHP -->

    <?php if ($result->num_rows > 0): ?> <!-- fillon kodi PHP -->

        <div class="tabela"> <!-- kuti përmbajtjeje -->

            <table> <!-- tabelë -->
                <thead> <!-- tekst ose element i faqes -->
                    <tr> <!-- rresht ose qelizë e tabelës -->
                        <th>Nxënësi</th> <!-- rresht ose qelizë e tabelës -->
                        <th>Username</th> <!-- rresht ose qelizë e tabelës -->
                        <th>Libri</th> <!-- rresht ose qelizë e tabelës -->
                        <th>Autori</th> <!-- rresht ose qelizë e tabelës -->
                        <th>Data e huazimit</th> <!-- rresht ose qelizë e tabelës -->
                        <th>Data e kthimit</th> <!-- rresht ose qelizë e tabelës -->
                        <th>Statusi</th> <!-- rresht ose qelizë e tabelës -->
                        <th>Veprimi</th> <!-- rresht ose qelizë e tabelës -->
                    </tr> <!-- mbyll elementin tr -->
                </thead> <!-- mbyll elementin thead -->

                <tbody> <!-- tekst ose element i faqes -->

                <?php while ($r = $result->fetch_assoc()): ?> <!-- fillon kodi PHP -->

                    <tr> <!-- rresht ose qelizë e tabelës -->
                        <td><?= h($r["emri"]) ?></td> <!-- rresht ose qelizë e tabelës -->
                        <td><?= h($r["username"]) ?></td> <!-- rresht ose qelizë e tabelës -->
                        <td><?= h($r["titulli"]) ?></td> <!-- rresht ose qelizë e tabelës -->
                        <td><?= h($r["autori"]) ?></td> <!-- rresht ose qelizë e tabelës -->
                        <td><?= h($r["data_huazimit"]) ?></td> <!-- rresht ose qelizë e tabelës -->
                        <td><?= h($r["data_kthimit"]) ?></td> <!-- rresht ose qelizë e tabelës -->

                        <td> <!-- rresht ose qelizë e tabelës -->
                            <span class="statusi <?= h($r["statusi"]) ?>"> <!-- tekst i veçuar -->
                                <?php // fillon kodi PHP
                                $emrat = [ // vendos vlerën e emrat
                                    "rezervuar" => "I rezervuar", // çift çelës dhe vlerë
                                    "huazuar" => "I huazuar", // çift çelës dhe vlerë
                                    "kerkese_kthimi" => "Kërkesë kthimi", // çift çelës dhe vlerë
                                    "kthyer" => "I kthyer" // çift çelës dhe vlerë
                                ]; // mbyll bllokun

                                echo h($emrat[$r["statusi"]] ?? $r["statusi"]); // shfaq tekstin
                                ?> <!-- tekst ose element i faqes -->
                            </span> <!-- mbyll elementin span -->
                        </td> <!-- mbyll elementin td -->

                        <td> <!-- rresht ose qelizë e tabelës -->

                            <?php if ($r["statusi"] === "kerkese_kthimi"): ?> <!-- fillon kodi PHP -->

                                <form method="POST" action="menaxhohuazimet.php"
                                      data-konfirmo="A e ke pranuar fizikisht librin dhe dëshiron ta konfirmosh kthimin?"> <!-- tekst ose element i faqes -->
<?= csrf_fusha() ?> <!-- tekst ose element i faqes -->

                                    <input type="hidden" name="huazimi_id"
                                           value="<?= (int)$r["id"] ?>"> <!-- tekst ose element i faqes -->

                                    <button class="btn" type="submit"
                                            name="action"
                                            value="konfirmo_kthimin"> <!-- tekst ose element i faqes -->
                                        Konfirmo kthimin <!-- tekst ose element i faqes -->
                                    </button> <!-- mbyll elementin button -->

                                </form> <!-- mbyll elementin form -->

                            <?php elseif ($r["statusi"] === "rezervuar"): ?> <!-- fillon kodi PHP -->
                                <form method="POST" action="menaxhohuazimet.php"> <!-- formular -->
                                    <?= csrf_fusha() ?> <!-- tekst ose element i faqes -->
                                    <input type="hidden" name="huazimi_id" value="<?= (int)$r["id"] ?>"> <!-- fushë për të dhëna -->
                                    <button class="btn" type="submit" name="action" value="konfirmo_dorezimin">Konfirmo dorëzimin</button> <!-- buton -->
                                </form> <!-- mbyll elementin form -->

                            <?php elseif ($r["statusi"] === "huazuar"): ?> <!-- fillon kodi PHP -->

                                <span>Ende i huazuar</span> <!-- tekst i veçuar -->

                            <?php elseif ($r["statusi"] === "kthyer"): ?> <!-- fillon kodi PHP -->

                                <span>U kthye</span> <!-- tekst i veçuar -->

                            <?php else: ?> <!-- fillon kodi PHP -->

                                <span>Pa veprim</span> <!-- tekst i veçuar -->

                            <?php endif; ?> <!-- fillon kodi PHP -->

                        </td> <!-- mbyll elementin td -->
                    </tr> <!-- mbyll elementin tr -->

                <?php endwhile; ?> <!-- fillon kodi PHP -->

                </tbody> <!-- mbyll elementin tbody -->
            </table> <!-- mbyll elementin table -->

        </div> <!-- mbyll elementin div -->

    <?php else: ?> <!-- fillon kodi PHP -->

        <div class="bosh"> <!-- kuti përmbajtjeje -->
            <h3>Nuk ka ende huazime të regjistruara.</h3> <!-- titull -->
        </div> <!-- mbyll elementin div -->

    <?php endif; ?> <!-- fillon kodi PHP -->

</div> <!-- mbyll elementin div -->

<script src="konfirmo.js?v=1"></script>
</body> <!-- mbyll elementin body -->
</html> <!-- mbyll elementin html -->
