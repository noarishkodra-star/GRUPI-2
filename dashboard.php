<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];
$stmt = $conn->prepare("SELECT emri, roli FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$rezultati = $stmt->get_result();
$perdoruesi = $rezultati->fetch_assoc();
$stmt->close();

if (!$perdoruesi) {
    session_destroy();
    header("Location: login.php");
    exit;
}

$emri = $perdoruesi["emri"] ?? "Përdorues";
$roli = strtolower(trim($perdoruesi["roli"] ?? ""));

if (in_array($roli, ["administrator", "admin"], true)) {
    $roli = "administrator";
} elseif (in_array($roli, ["punetor", "punetor/e", "punëtor/e", "puntor/e"], true)) {
    $roli = "punetor/e";
} else {
    $roli = "nxenes/e";
}

if (empty($perdoruesi["roli"]) || strtolower(trim($perdoruesi["roli"])) === "pa rol") {
    $ndrysho = $conn->prepare("UPDATE users SET roli = ? WHERE id = ?");
    $roliRi = "nxenes/e";
    $ndrysho->bind_param("si", $roliRi, $user_id);
    $ndrysho->execute();
    $ndrysho->close();
}

$_SESSION["emri"] = $emri;
$_SESSION["roli"] = $roli;

$eshteAdmin = ($roli === "administrator");
$roliShfaq = $eshteAdmin ? "Administrator" : (($roli === "punetor/e") ? "Punëtor" : "Nxënës");
$shkronja = function_exists("mb_substr") ? mb_strtoupper(mb_substr(trim($emri), 0, 1, "UTF-8"), "UTF-8") : strtoupper(substr(trim($emri), 0, 1));
?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paneli | Biblioteka Ime</title>
    <link rel="stylesheet" href="style.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="theme.css?v=1">
</head>
<body class="dashboard-page">
<header class="main-nav dashboard-nav">
    <a href="index.php" class="brand-mark">
        <img src="images/logo.png" alt="Logo e Bibliotekës Ime">
        <span>Biblioteka <b>Ime</b></span>
    </a>
    <nav class="dashboard-nav-links">
        <a href="index.php">Ballina</a>
        <a href="dashboard.php" class="active">Paneli</a>
        <a href="logout.php" class="dashboard-logout">Dil nga llogaria ↗</a>
    </nav>
</header>

<main class="dashboard-main">
    <section class="dashboard-welcome">
        <div class="dashboard-welcome-copy">
            <span class="section-kicker">HAPËSIRA JOTE · BIBLIOTEKA IME</span>
            <h1>Përshëndetje,<br><em><?= htmlspecialchars($emri, ENT_QUOTES, 'UTF-8') ?>.</em></h1>
            <p>Mirë se erdhe në hapësirën tënde të bibliotekës. Gjithçka që të duhet, në një vend.</p>
            <span class="dashboard-role"><i></i><?= htmlspecialchars($roliShfaq, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <div class="dashboard-profile-art">
            <div class="dashboard-avatar"><?= htmlspecialchars($shkronja, ENT_QUOTES, 'UTF-8') ?></div>
            <span class="dashboard-art-label">LEXO · MËSO · ZBULO</span>
            <div class="dashboard-art-book">B.</div>
        </div>
    </section>

    <div class="dashboard-section-head">
        <div>
            <span class="section-kicker"><?= $eshteAdmin ? "MENAXHIMI" : "ZBULO BIBLIOTEKËN" ?></span>
            <h2><?= $eshteAdmin ? "Qendra e menaxhimit" : "Shërbimet e tua" ?></h2>
        </div>
        <span class="dashboard-section-caption"><?= $eshteAdmin ? "Kontrollo aktivitetin e bibliotekës" : "Vazhdo udhëtimin tënd me libra" ?></span>
    </div>

    <section class="dashboard-grid">
        <?php if ($eshteAdmin): ?>
            <article class="dashboard-card">
                <div class="dashboard-card-top"><span class="dashboard-card-icon">↗</span><span class="dashboard-card-number">01</span></div>
                <h3>Menaxho huazimet</h3>
                <p>Shiko kërkesat për kthimin e librave dhe konfirmo kthimet.</p>
                <a href="menaxhohuazimet.php">Hap menaxhimin <span>→</span></a>
            </article>
            <article class="dashboard-card">
                <div class="dashboard-card-top"><span class="dashboard-card-icon">▤</span><span class="dashboard-card-number">02</span></div>
                <h3>Menaxho librat</h3>
                <p>Shto, ndrysho dhe largo libra nga koleksioni i bibliotekës.</p>
                <a href="book.php">Hap katalogun <span>→</span></a>
            </article>
            <article class="dashboard-card">
                <div class="dashboard-card-top"><span class="dashboard-card-icon">♙</span><span class="dashboard-card-number">03</span></div>
                <h3>Menaxho përdoruesit</h3>
                <p>Shiko llogaritë dhe menaxho anëtarët e bibliotekës.</p>
                <a href="users.php">Shiko përdoruesit <span>→</span></a>
            </article>
            <article class="dashboard-card">
                <div class="dashboard-card-top"><span class="dashboard-card-icon">▣</span><span class="dashboard-card-number">04</span></div>
                <h3>Huazimet</h3>
                <p>Kontrollo rezervimet dhe huazimet e regjistruara.</p>
                <a href="huazimet.php">Shiko huazimet <span>→</span></a>
            </article>
            <article class="dashboard-card">
                <div class="dashboard-card-top"><span class="dashboard-card-icon">◎</span><span class="dashboard-card-number">05</span></div>
                <h3>Profili im</h3>
                <p>Shiko të dhënat e llogarisë tënde personale.</p>
                <a href="profile.php">Hap profilin <span>→</span></a>
            </article>
        <?php else: ?>
            <article class="dashboard-card dashboard-card-featured">
                <div class="dashboard-card-top"><span class="dashboard-card-icon">▤</span><span class="dashboard-card-number">01</span></div>
                <h3>Eksploro librat</h3>
                <p>Shfleto koleksionin e bibliotekës dhe rezervo librin që dëshiron të lexosh.</p>
                <a href="explorimilibrat.php">Hap katalogun <span>→</span></a>
            </article>
            <article class="dashboard-card">
                <div class="dashboard-card-top"><span class="dashboard-card-icon">▣</span><span class="dashboard-card-number">02</span></div>
                <h3>Huazimet e mia</h3>
                <p>Kontrollo librat që ke rezervuar ose huazuar.</p>
                <a href="huazimet.php">Shiko huazimet <span>→</span></a>
            </article>
            <article class="dashboard-card">
                <div class="dashboard-card-top"><span class="dashboard-card-icon">◎</span><span class="dashboard-card-number">03</span></div>
                <h3>Profili im</h3>
                <p>Shiko të dhënat e llogarisë tënde personale.</p>
                <a href="profile.php">Hap profilin <span>→</span></a>
            </article>
        <?php endif; ?>
    </section>
</main>
<footer class="auth-footer dashboard-footer">© <?= date("Y") ?> Biblioteka Ime · Të gjitha të drejtat e rezervuara</footer>
</body>
</html>
