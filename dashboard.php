
<?php
// Kontrollon nëse sesioni është aktiv; nëse jo, e nis atë.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Përfshin lidhjen me databazën.
require_once "db.php";

// Kontrollon nëse përdoruesi është i kyçur.
// Nëse nuk është, e ridrejton te faqja e kyçjes.
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Merr ID-në e përdoruesit nga sesioni.
$user_id = (int) $_SESSION["user_id"];

// Përgatit kërkesën SQL për të marrë emrin dhe rolin e përdoruesit.
$stmt = $conn->prepare("SELECT emri, roli FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();

// Ekzekuton kërkesën dhe merr të dhënat e përdoruesit.
$rezultati = $stmt->get_result();
$perdoruesi = $rezultati->fetch_assoc();
$stmt->close();

// Nëse përdoruesi nuk ekziston në databazë,
// shkatërron sesionin dhe e ridrejton te kyçja.
if (!$perdoruesi) {
    session_destroy();
    header("Location: login.php");
    exit;
}

// Merr emrin e përdoruesit. Nëse mungon, vendos tekstin "Përdorues".
$emri = $perdoruesi["emri"] ?? "Përdorues";

// Merr rolin, heq hapësirat dhe e kthen në shkronja të vogla.
$roli = strtolower(trim($perdoruesi["roli"] ?? ""));

// Kontrollon dhe standardizon rolin e përdoruesit.
if (in_array($roli, ["administrator", "admin"], true)) {
    $roli = "administrator";
} elseif (in_array($roli, ["punetor", "punetor/e", "punëtor/e", "puntor/e"], true)) {
    $roli = "punetor/e";
} else {
    // Nëse roli nuk përputhet me rolet e tjera, caktohet nxënës.
    $roli = "nxenes/e";
}

// Nëse përdoruesi nuk ka rol ose ka rolin "pa rol",
// përditësohet roli i tij në databazë si nxënës.
if (empty($perdoruesi["roli"]) || strtolower(trim($perdoruesi["roli"])) === "pa rol") {
    $ndrysho = $conn->prepare("UPDATE users SET roli = ? WHERE id = ?");
    $roliRi = "nxenes/e";
    $ndrysho->bind_param("si", $roliRi, $user_id);
    $ndrysho->execute();
    $ndrysho->close();
}

// Ruajnë emrin dhe rolin e përdoruesit në sesion.
$_SESSION["emri"] = $emri;
$_SESSION["roli"] = $roli;

// Kontrollon nëse përdoruesi është administrator.
$eshteAdmin = ($roli === "administrator");

// Përcakton emrin e rolit që do të shfaqet në faqe.
$roliShfaq = $eshteAdmin ? "Administrator" : (($roli === "punetor/e") ? "Punëtor" : "Nxënës");

// Merr shkronjën e parë të emrit për ta përdorur si fotografi profili.
$shkronja = function_exists("mb_substr") ? mb_strtoupper(mb_substr(trim($emri), 0, 1, "UTF-8"), "UTF-8") : strtoupper(substr(trim($emri), 0, 1));
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <!-- Përcakton kodimin dhe përshtatjen e faqes për pajisje të ndryshme. -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Titulli që shfaqet në shfletues. -->
    <title>Paneli | Biblioteka Ime</title>

    <!-- Lidhja me fajllat CSS për dizajnin e faqes. -->
    <link rel="stylesheet" href="style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="theme.css?v=1">
</head>

<!-- Trupi kryesor i faqes së panelit. -->
<body class="dashboard-page">

<!-- Header: pjesa e sipërme me logon dhe menynë e navigimit. -->
<header class="main-nav dashboard-nav">

    <!-- Logoja dhe emri i bibliotekës. -->
    <a href="index.php" class="brand-mark">
        <img src="images/logo.png" alt="Logo e Bibliotekës Ime">
        <span>Biblioteka <b>Ime</b></span>
    </a>

    <!-- Menyja për lëvizjen nëpër faqet e sistemit. -->
    <nav class="dashboard-nav-links">
        <a href="index.php">Ballina</a>
        <a href="dashboard.php" class="active">Paneli</a>

        <!-- Butoni për të dalë nga llogaria. -->
        <a href="logout.php" class="dashboard-logout">Dil nga llogaria ↗</a>
    </nav>
</header>

<!-- Pjesa kryesore e panelit të përdoruesit. -->
<main class="dashboard-main">

    <!-- Seksioni i mirëseardhjes me emrin dhe rolin e përdoruesit. -->
    <section class="dashboard-welcome">
        <div class="dashboard-welcome-copy">

            <span class="section-kicker">HAPËSIRA JOTE · BIBLIOTEKA IME</span>

            <!-- Shfaq emrin e përdoruesit në mënyrë të sigurt. -->
            <h1>Përshëndetje,<br><em><?= htmlspecialchars($emri, ENT_QUOTES, 'UTF-8') ?>.</em></h1>

            <p>Mirë se erdhe në hapësirën tënde të bibliotekës. Gjithçka që të duhet, në një vend.</p>

            <!-- Shfaq rolin e përdoruesit. -->
            <span class="dashboard-role"><i></i><?= htmlspecialchars($roliShfaq, ENT_QUOTES, 'UTF-8') ?></span>
        </div>

        <!-- Pjesa grafike e profilit me shkronjën e parë të emrit. -->
        <div class="dashboard-profile-art">
            <div class="dashboard-avatar"><?= htmlspecialchars($shkronja, ENT_QUOTES, 'UTF-8') ?></div>
            <span class="dashboard-art-label">LEXO · MËSO · ZBULO</span>
            <div class="dashboard-art-book">B.</div>
        </div>
    </section>

    <!-- Titulli i seksionit ndryshon sipas rolit të përdoruesit. -->
    <div class="dashboard-section-head">
        <div>
            <span class="section-kicker"><?= $eshteAdmin ? "MENAXHIMI" : "ZBULO BIBLIOTEKËN" ?></span>
            <h2><?= $eshteAdmin ? "Qendra e menaxhimit" : "Shërbimet e tua" ?></h2>
        </div>

        <!-- Shfaq një përshkrim të ndryshëm për administratorin dhe nxënësin. -->
        <span class="dashboard-section-caption"><?= $eshteAdmin ? "Kontrollo aktivitetin e bibliotekës" : "Vazhdo udhëtimin tënd me libra" ?></span>
    </div>

    <!-- Rrjeti ku shfaqen kartelat me shërbimet e bibliotekës. -->
    <section class="dashboard-grid">

        <!-- Nëse përdoruesi është administrator, shfaqen shërbimet e menaxhimit. -->
        <?php if ($eshteAdmin): ?>

            <!-- Kartela për menaxhimin e huazimeve. -->
            <article class="dashboard-card">
                <div class="dashboard-card-top"><span class="dashboard-card-icon">↗</span><span class="dashboard-card-number">01</span></div>
                <h3>Menaxho huazimet</h3>
                <p>Shiko kërkesat për kthimin e librave dhe konfirmo kthimet.</p>
                <a href="menaxhohuazimet.php">Hap menaxhimin <span>→</span></a>
            </article>

            <!-- Kartela për shtimin, ndryshimin dhe largimin e librave. -->
            <article class="dashboard-card">
                <div class="dashboard-card-top"><span class="dashboard-card-icon">▤</span><span class="dashboard-card-number">02</span></div>
                <h3>Menaxho librat</h3>
                <p>Shto, ndrysho dhe largo libra nga koleksioni i bibliotekës.</p>
                <a href="book.php">Hap katalogun <span>→</span></a>
            </article>

            <!-- Kartela për menaxhimin e përdoruesve. -->
            <article class="dashboard-card">
                <div class="dashboard-card-top"><span class="dashboard-card-icon">♙</span><span class="dashboard-card-number">03</span></div>
                <h3>Menaxho përdoruesit</h3>
                <p>Shiko llogaritë dhe menaxho anëtarët e bibliotekës.</p>
                <a href="users.php">Shiko përdoruesit <span>→</span></a>
            </article>

            <!-- Kartela për shikimin e të gjitha huazimeve. -->
            <article class="dashboard-card">
                <div class="dashboard-card-top"><span class="dashboard-card-icon">▣</span><span class="dashboard-card-number">04</span></div>
                <h3>Huazimet</h3>
                <p>Kontrollo rezervimet dhe huazimet e regjistruara.</p>
                <a href="huazimet.php">Shiko huazimet <span>→</span></a>
            </article>

            <!-- Kartela për hapjen e profilit personal. -->
            <article class="dashboard-card">
                <div class="dashboard-card-top"><span class="dashboard-card-icon">◎</span><span class="dashboard-card-number">05</span></div>
                <h3>Profili im</h3>
                <p>Shiko të dhënat e llogarisë tënde personale.</p>
                <a href="profile.php">Hap profilin <span>→</span></a>
            </article>

        <!-- Nëse përdoruesi nuk është administrator, shfaqen shërbimet e nxënësit ose punëtorit. -->
        <?php else: ?>

            <!-- Kartela për eksplorimin dhe rezervimin e librave. -->
            <article class="dashboard-card dashboard-card-featured">
                <div class="dashboard-card-top"><span class="dashboard-card-icon">▤</span><span class="dashboard-card-number">01</span></div>
                <h3>Eksploro librat</h3>
                <p>Shfleto koleksionin e bibliotekës dhe rezervo librin që dëshiron të lexosh.</p>
                <a href="explorimilibrat.php">Hap katalogun <span>→</span></a>
            </article>

            <!-- Kartela për kontrollimin e huazimeve personale. -->
            <article class="dashboard-card">
                <div class="dashboard-card-top"><span class="dashboard-card-icon">▣</span><span class="dashboard-card-number">02</span></div>
                <h3>Huazimet e mia</h3>
                <p>Kontrollo librat që ke rezervuar ose huazuar.</p>
                <a href="huazimet.php">Shiko huazimet <span>→</span></a>
            </article>

            <!-- Kartela për hapjen e profilit personal. -->
            <article class="dashboard-card">
                <div class="dashboard-card-top"><span class="dashboard-card-icon">◎</span><span class="dashboard-card-number">03</span></div>
                <h3>Profili im</h3>
                <p>Shiko të dhënat e llogarisë tënde personale.</p>
                <a href="profile.php">Hap profilin <span>→</span></a>
            </article>

        <?php endif; ?>
    </section>
</main>

<!-- Footer: shfaq të drejtat e autorit dhe vitin aktual. -->
<footer class="auth-footer dashboard-footer">
    © <?= date("Y") ?> Biblioteka Ime · Të gjitha të drejtat e rezervuara
</footer>

</body>
</html>
