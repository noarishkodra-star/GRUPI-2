<?php // fillon kodi PHP
// Lidhja me databazën
require_once "db.php"; // përfshin skedarin e nevojshëm

$mesazhi = ""; // vendos vlerën e mesazhi
$emri = ""; // vendos vlerën e emri
$username = ""; // vendos vlerën e username
$email = ""; // vendos vlerën e email

// Përpunon formularin e dërguar
if ($_SERVER["REQUEST_METHOD"] === "POST") { // kontrollon kushtin
    $emri = trim($_POST["emri"] ?? ""); // vendos vlerën e emri
    $username = trim($_POST["username"] ?? ""); // vendos vlerën e username
    $email = trim($_POST["email"] ?? ""); // vendos vlerën e email
    $password = $_POST["password"] ?? ""; // vendos vlerën e password
    $roli = "nxenes/e"; // vendos vlerën e roli

    if ($emri === "" || $username === "" || $email === "" || $password === "") { // kontrollon kushtin
        $mesazhi = "Plotëso të gjitha fushat."; // vendos vlerën e mesazhi
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) { // kontrollon kushtin tjetër
        $mesazhi = "Shkruaj një email të vlefshëm."; // vendos vlerën e mesazhi
    } elseif (strlen($password) < 8) { // kontrollon kushtin tjetër
        $mesazhi = "Fjalëkalimi duhet t'i ketë së paku 8 karaktere."; // vendos vlerën e mesazhi
    } else { // rasti përndryshe
        try { // provon veprimin
            $kontrollo = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?"); // përgatit kërkesën SQL
            $kontrollo->bind_param("ss", $username, $email); // lidh vlerat me kërkesën
            $kontrollo->execute(); // ekzekuton kërkesën
            $rezultati = $kontrollo->get_result(); // vendos vlerën e rezultati

            if ($rezultati->num_rows > 0) { // kontrollon kushtin
                $mesazhi = "Ky username ose email ekziston."; // vendos vlerën e mesazhi
            } else { // rasti përndryshe
                // Fjalëkalimi ruhet i enkriptuar (hash)
                $hash = password_hash($password, PASSWORD_DEFAULT); // vendos vlerën e hash
                $shto = $conn->prepare( // përgatit kërkesën SQL
                    "INSERT INTO users (emri, username, email, password, roli) VALUES (?, ?, ?, ?, ?)" // shton të dhëna
                ); // mbyll bllokun
                $shto->bind_param("sssss", $emri, $username, $email, $hash, $roli); // lidh vlerat me kërkesën

                if ($shto->execute()) { // ekzekuton kërkesën
                    $shto->close(); // mbyll kërkesën
                    $kontrollo->close(); // mbyll kërkesën
                    header("Location: login.php?regjistrimi=sukses"); // ridrejton te faqja tjetër
                    exit; // ndalon skriptin
                } else { // rasti përndryshe
                    $mesazhi = "Regjistrimi dështoi. Provo përsëri."; // vendos vlerën e mesazhi
                } // mbyll bllokun
                $shto->close(); // mbyll kërkesën
            } // mbyll bllokun
            $kontrollo->close(); // mbyll kërkesën
        } catch (Throwable $e) { // kap gabimin
            $mesazhi = "Ndodhi një gabim gjatë regjistrimit. Kontrollo databazën."; // vendos vlerën e mesazhi
        } // mbyll bllokun
    } // mbyll bllokun
} // mbyll bllokun
?> <!-- tekst ose element i faqes -->
<!DOCTYPE html> <!-- dokument HTML5 -->
<html lang="sq"> <!-- tekst ose element i faqes -->
<head> <!-- koka e dokumentit -->
    <meta charset="UTF-8"> <!-- të dhëna për shfletuesin -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- të dhëna për shfletuesin -->
    <title>Regjistrohu | Biblioteka Ime</title> <!-- titulli i skedës -->
    <link rel="stylesheet" href="style.css"> <!-- lidh stilet ose fontet -->
<link rel="preconnect" href="https://fonts.googleapis.com"> <!-- lidh stilet ose fontet -->
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@500;700&display=swap" rel="stylesheet"> <!-- lidh stilet ose fontet -->
<link rel="stylesheet" href="theme.css?v=1"> <!-- lidh stilet ose fontet -->
</head> <!-- mbyll elementin head -->
<body class="auth-page"> <!-- trupi i faqes -->
<header class="main-nav auth-nav"> <!-- koka e dokumentit -->
    <a href="index.php" class="brand-mark"> <!-- link -->
        <img src="images/logo.png" alt="Logo e Bibliotekës Ime"> <!-- fotografi -->
        <span>Biblioteka <b>Ime</b></span> <!-- tekst i veçuar -->
    </a> <!-- mbyll elementin a -->
    <nav class="auth-nav-links"> <!-- menyja -->
        <a href="index.php">Ballina</a> <!-- link -->
        <a href="login.php" class="auth-nav-cta">Kyçu</a> <!-- link -->
    </nav> <!-- mbyll elementin nav -->
</header> <!-- mbyll elementin header -->

<main class="auth-layout"> <!-- përmbajtja kryesore -->
    <section class="auth-intro"> <!-- seksion i faqes -->
        <span class="section-kicker">BIBLIOTEKA IME · ANËTARËSIM</span> <!-- tekst i veçuar -->
        <h1>Një llogari.<br><em>Një botë</em> me libra.</h1> <!-- titull -->
        <p>Krijo llogarinë tënde dhe zbulo koleksionin e bibliotekës, ruaj librat që të interesojnë dhe përcilli huazimet.</p> <!-- paragraf -->
        <div class="auth-note"><span>✦</span> Regjistrimi i ri krijon automatikisht llogari nxënësi.</div> <!-- kuti përmbajtjeje -->
        <div class="auth-decoration">READ<br>EXPLORE<br>GROW</div> <!-- kuti përmbajtjeje -->
    </section> <!-- mbyll elementin section -->

    <section class="auth-form-wrap"> <!-- seksion i faqes -->
        <form class="auth-form-card" method="POST" action="register.php"> <!-- formular -->
            <div class="auth-form-heading"> <!-- kuti përmbajtjeje -->
                <span class="auth-icon">✦</span> <!-- tekst i veçuar -->
                <div class="section-kicker">FILLIMI I RI</div> <!-- kuti përmbajtjeje -->
                <h2>Krijo llogari</h2> <!-- titull -->
                <p>Plotëso të dhënat për t'u bërë pjesë e bibliotekës.</p> <!-- paragraf -->
            </div> <!-- mbyll elementin div -->

            <?php if ($mesazhi !== ""): ?> <!-- fillon kodi PHP -->
                <div class="auth-alert"><?= htmlspecialchars($mesazhi, ENT_QUOTES, 'UTF-8') ?></div> <!-- kuti përmbajtjeje -->
            <?php endif; ?> <!-- fillon kodi PHP -->

            <div class="auth-field"> <!-- kuti përmbajtjeje -->
                <label for="emri">Emri i plotë</label> <!-- etiketë e fushës -->
                <input type="text" id="emri" name="emri" placeholder="p.sh. Arta Krasniqi"
                       value="<?= htmlspecialchars($emri, ENT_QUOTES, 'UTF-8') ?>"
                       maxlength="100" autocomplete="name" required> <!-- tekst ose element i faqes -->
            </div> <!-- mbyll elementin div -->
            <div class="auth-field"> <!-- kuti përmbajtjeje -->
                <label for="username">Emri i përdoruesit</label> <!-- etiketë e fushës -->
                <input type="text" id="username" name="username" placeholder="Zgjedh një username"
                       value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>"
                       maxlength="50" autocomplete="username" required> <!-- tekst ose element i faqes -->
            </div> <!-- mbyll elementin div -->
            <div class="auth-field"> <!-- kuti përmbajtjeje -->
                <label for="email">Email</label> <!-- etiketë e fushës -->
                <input type="email" id="email" name="email" placeholder="emri@email.com"
                       value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                       maxlength="100" autocomplete="email" required> <!-- tekst ose element i faqes -->
            </div> <!-- mbyll elementin div -->
            <div class="auth-field"> <!-- kuti përmbajtjeje -->
                <label for="password">Fjalëkalimi</label> <!-- etiketë e fushës -->
                <input type="password" id="password" name="password" placeholder="Të paktën 8 karaktere"
                       minlength="8" autocomplete="new-password" required> <!-- tekst ose element i faqes -->
                <small>Përdor së paku 8 karaktere.</small> <!-- tekst ose element i faqes -->
            </div> <!-- mbyll elementin div -->
            <div class="auth-role"><span>Roli i llogarisë</span><b>NXËNËS</b></div> <!-- kuti përmbajtjeje -->
            <button type="submit" class="auth-submit">Krijo llogarinë <span>→</span></button> <!-- buton -->
            <p class="auth-switch">Ke tashmë llogari? <a href="login.php">Kyçu këtu</a></p> <!-- paragraf -->
        </form> <!-- mbyll elementin form -->
    </section> <!-- mbyll elementin section -->
</main> <!-- mbyll elementin main -->
<footer class="auth-footer">© <?= date("Y") ?> Biblioteka Ime · Të gjitha të drejtat e rezervuara</footer> <!-- fundi i faqes -->
</body> <!-- mbyll elementin body -->
</html> <!-- mbyll elementin html -->
