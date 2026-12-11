<?php // fillon kodi PHP
if (session_status() === PHP_SESSION_NONE) { // menaxhon sesionin e përdoruesit
    session_start(); // menaxhon sesionin e përdoruesit
} // mbyll bllokun
// Lidhja me databazën
require_once "db.php"; // përfshin skedarin e nevojshëm

// Pa kyçje -> kthehu te login
if (!isset($_SESSION["user_id"])) { // kontrollon kushtin
    header("Location: login.php"); // ridrejton te faqja tjetër
    exit; // ndalon skriptin
} // mbyll bllokun

$user_id = (int) $_SESSION["user_id"]; // vendos vlerën e user_id
// Merr emrin dhe rolin e përdoruesit
$stmt = $conn->prepare("SELECT emri, roli FROM users WHERE id = ?"); // përgatit kërkesën SQL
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

if (in_array($roli, ["administrator", "admin"], true)) { // kontrollon kushtin
    $roli = "administrator"; // vendos vlerën e roli
} elseif (in_array($roli, ["punetor", "punetor/e", "punëtor/e", "puntor/e"], true)) { // kontrollon kushtin tjetër
    $roli = "punetor/e"; // vendos vlerën e roli
} else { // rasti përndryshe
    $roli = "nxenes/e"; // vendos vlerën e roli
} // mbyll bllokun

if (empty($perdoruesi["roli"]) || strtolower(trim($perdoruesi["roli"])) === "pa rol") { // kontrollon kushtin
    $ndrysho = $conn->prepare("UPDATE users SET roli = ? WHERE id = ?"); // përgatit kërkesën SQL
    $roliRi = "nxenes/e"; // vendos vlerën e roliRi
    $ndrysho->bind_param("si", $roliRi, $user_id); // lidh vlerat me kërkesën
    $ndrysho->execute(); // ekzekuton kërkesën
    $ndrysho->close(); // mbyll kërkesën
} // mbyll bllokun

$_SESSION["emri"] = $emri; // vendos vlerën e _SESSION
$_SESSION["roli"] = $roli; // vendos vlerën e _SESSION

$eshteAdmin = ($roli === "administrator"); // vendos vlerën e eshteAdmin
$roliShfaq = $eshteAdmin ? "Administrator" : (($roli === "punetor/e") ? "Punëtor" : "Nxënës"); // vendos vlerën e roliShfaq
$shkronja = function_exists("mb_substr") ? mb_strtoupper(mb_substr(trim($emri), 0, 1, "UTF-8"), "UTF-8") : strtoupper(substr(trim($emri), 0, 1)); // vendos vlerën e shkronja
?> <!-- tekst ose element i faqes -->
<!DOCTYPE html> <!-- dokument HTML5 -->
<html lang="sq"> <!-- tekst ose element i faqes -->
<head> <!-- koka e dokumentit -->
    <meta charset="UTF-8"> <!-- të dhëna për shfletuesin -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- të dhëna për shfletuesin -->
    <title>Paneli | Biblioteka Ime</title> <!-- titulli i skedës -->
    <link rel="stylesheet" href="style.css"> <!-- lidh stilet ose fontet -->
<link rel="preconnect" href="https://fonts.googleapis.com"> <!-- lidh stilet ose fontet -->
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@500;700&display=swap" rel="stylesheet"> <!-- lidh stilet ose fontet -->
<link rel="stylesheet" href="theme.css?v=1"> <!-- lidh stilet ose fontet -->
</head> <!-- mbyll elementin head -->
<body class="dashboard-page"> <!-- trupi i faqes -->
<header class="main-nav dashboard-nav"> <!-- koka e dokumentit -->
    <a href="index.php" class="brand-mark"> <!-- link -->
        <img src="images/logo.png" alt="Logo e Bibliotekës Ime"> <!-- fotografi -->
        <span>Biblioteka <b>Ime</b></span> <!-- tekst i veçuar -->
    </a> <!-- mbyll elementin a -->
    <nav class="dashboard-nav-links"> <!-- menyja -->
        <a href="index.php">Ballina</a> <!-- link -->
        <a href="dashboard.php" class="active">Paneli</a> <!-- link -->
        <a href="logout.php" class="dashboard-logout">Dil nga llogaria ↗</a> <!-- link -->
    </nav> <!-- mbyll elementin nav -->
</header> <!-- mbyll elementin header -->

<main class="dashboard-main"> <!-- përmbajtja kryesore -->
    <section class="dashboard-welcome"> <!-- seksion i faqes -->
        <div class="dashboard-welcome-copy"> <!-- kuti përmbajtjeje -->
            <span class="section-kicker">HAPËSIRA JOTE · BIBLIOTEKA IME</span> <!-- tekst i veçuar -->
            <h1>Përshëndetje,<br><em><?= htmlspecialchars($emri, ENT_QUOTES, 'UTF-8') ?>.</em></h1> <!-- titull -->
            <p>Mirë se erdhe në hapësirën tënde të bibliotekës. Gjithçka që të duhet, në një vend.</p> <!-- paragraf -->
            <span class="dashboard-role"><i></i><?= htmlspecialchars($roliShfaq, ENT_QUOTES, 'UTF-8') ?></span> <!-- tekst i veçuar -->
        </div> <!-- mbyll elementin div -->
        <div class="dashboard-profile-art"> <!-- kuti përmbajtjeje -->
            <div class="dashboard-avatar"><?= htmlspecialchars($shkronja, ENT_QUOTES, 'UTF-8') ?></div> <!-- kuti përmbajtjeje -->
            <span class="dashboard-art-label">LEXO · MËSO · ZBULO</span> <!-- tekst i veçuar -->
            <div class="dashboard-art-book">B.</div> <!-- kuti përmbajtjeje -->
        </div> <!-- mbyll elementin div -->
    </section> <!-- mbyll elementin section -->

    <div class="dashboard-section-head"> <!-- kuti përmbajtjeje -->
        <div> <!-- kuti përmbajtjeje -->
            <span class="section-kicker"><?= $eshteAdmin ? "MENAXHIMI" : "ZBULO BIBLIOTEKËN" ?></span> <!-- tekst i veçuar -->
            <h2><?= $eshteAdmin ? "Qendra e menaxhimit" : "Shërbimet e tua" ?></h2> <!-- titull -->
        </div> <!-- mbyll elementin div -->
        <span class="dashboard-section-caption"><?= $eshteAdmin ? "Kontrollo aktivitetin e bibliotekës" : "Vazhdo udhëtimin tënd me libra" ?></span> <!-- tekst i veçuar -->
    </div> <!-- mbyll elementin div -->

    <section class="dashboard-grid"> <!-- seksion i faqes -->
        <?php if ($eshteAdmin): ?> <!-- fillon kodi PHP -->
            <article class="dashboard-card"> <!-- pamja e librave si te nxënësi -->
                <h3>Eksploro librat</h3>
                <p>Shiko katalogun ashtu siç e shohin nxënësit.</p>
                <a href="explorimilibrat.php">Hap katalogun <span>→</span></a>
            </article>
            <article class="dashboard-card"> <!-- kartë përmbajtjeje -->
                <div class="dashboard-card-top"><span class="dashboard-card-icon">↗</span><span class="dashboard-card-number">01</span></div> <!-- kuti përmbajtjeje -->
                <h3>Menaxho huazimet</h3> <!-- titull -->
                <p>Shiko kërkesat për kthimin e librave dhe konfirmo kthimet.</p> <!-- paragraf -->
                <a href="menaxhohuazimet.php">Hap menaxhimin <span>→</span></a> <!-- link -->
            </article> <!-- mbyll elementin article -->
            <article class="dashboard-card"> <!-- kartë përmbajtjeje -->
                <div class="dashboard-card-top"><span class="dashboard-card-icon">▤</span><span class="dashboard-card-number">02</span></div> <!-- kuti përmbajtjeje -->
                <h3>Menaxho librat</h3> <!-- titull -->
                <p>Shto, ndrysho dhe largo libra nga koleksioni i bibliotekës.</p> <!-- paragraf -->
                <a href="book.php">Hap katalogun <span>→</span></a> <!-- link -->
            </article> <!-- mbyll elementin article -->
            <article class="dashboard-card"> <!-- kartë përmbajtjeje -->
                <div class="dashboard-card-top"><span class="dashboard-card-icon">♙</span><span class="dashboard-card-number">03</span></div> <!-- kuti përmbajtjeje -->
                <h3>Menaxho përdoruesit</h3> <!-- titull -->
                <p>Shiko llogaritë dhe menaxho anëtarët e bibliotekës.</p> <!-- paragraf -->
                <a href="users.php">Shiko përdoruesit <span>→</span></a> <!-- link -->
            </article> <!-- mbyll elementin article -->
            <article class="dashboard-card"> <!-- kartë përmbajtjeje -->
                <div class="dashboard-card-top"><span class="dashboard-card-icon">▣</span><span class="dashboard-card-number">04</span></div> <!-- kuti përmbajtjeje -->
                <h3>Huazimet</h3> <!-- titull -->
                <p>Kontrollo rezervimet dhe huazimet e regjistruara.</p> <!-- paragraf -->
                <a href="huazimet.php">Shiko huazimet <span>→</span></a> <!-- link -->
            </article> <!-- mbyll elementin article -->
            <article class="dashboard-card"> <!-- kartë përmbajtjeje -->
                <div class="dashboard-card-top"><span class="dashboard-card-icon">◎</span><span class="dashboard-card-number">05</span></div> <!-- kuti përmbajtjeje -->
                <h3>Profili im</h3> <!-- titull -->
                <p>Shiko të dhënat e llogarisë tënde personale.</p> <!-- paragraf -->
                <a href="profile.php">Hap profilin <span>→</span></a> <!-- link -->
            </article> <!-- mbyll elementin article -->
        <?php else: ?> <!-- fillon kodi PHP -->
            <?php if ($roli === "punetor/e"): // punëtori ka qasje te menaxhimi i librave ?>
            <article class="dashboard-card"> <!-- kartë përmbajtjeje -->
                <h3>Menaxho librat</h3> <!-- titull -->
                <p>Shto dhe ndrysho librat e koleksionit.</p> <!-- paragraf -->
                <a href="book.php">Hap katalogun <span>→</span></a> <!-- link -->
            </article> <!-- mbyll elementin article -->
            <?php endif; ?> <!-- fillon kodi PHP -->
            <article class="dashboard-card dashboard-card-featured"> <!-- kartë përmbajtjeje -->
                <div class="dashboard-card-top"><span class="dashboard-card-icon">▤</span><span class="dashboard-card-number">01</span></div> <!-- kuti përmbajtjeje -->
                <h3>Eksploro librat</h3> <!-- titull -->
                <p>Shfleto koleksionin e bibliotekës dhe rezervo librin që dëshiron të lexosh.</p> <!-- paragraf -->
                <a href="explorimilibrat.php">Hap katalogun <span>→</span></a> <!-- link -->
            </article> <!-- mbyll elementin article -->
            <article class="dashboard-card"> <!-- kartë përmbajtjeje -->
                <div class="dashboard-card-top"><span class="dashboard-card-icon">▣</span><span class="dashboard-card-number">02</span></div> <!-- kuti përmbajtjeje -->
                <h3>Huazimet e mia</h3> <!-- titull -->
                <p>Kontrollo librat që ke rezervuar ose huazuar.</p> <!-- paragraf -->
                <a href="huazimet.php">Shiko huazimet <span>→</span></a> <!-- link -->
            </article> <!-- mbyll elementin article -->
            <article class="dashboard-card"> <!-- kartë përmbajtjeje -->
                <div class="dashboard-card-top"><span class="dashboard-card-icon">◎</span><span class="dashboard-card-number">03</span></div> <!-- kuti përmbajtjeje -->
                <h3>Profili im</h3> <!-- titull -->
                <p>Shiko të dhënat e llogarisë tënde personale.</p> <!-- paragraf -->
                <a href="profile.php">Hap profilin <span>→</span></a> <!-- link -->
            </article> <!-- mbyll elementin article -->
        <?php endif; ?> <!-- fillon kodi PHP -->
    </section> <!-- mbyll elementin section -->
</main> <!-- mbyll elementin main -->
<footer class="auth-footer dashboard-footer">© <?= date("Y") ?> Biblioteka Ime · Të gjitha të drejtat e rezervuara</footer> <!-- fundi i faqes -->
</body> <!-- mbyll elementin body -->
</html> <!-- mbyll elementin html -->
