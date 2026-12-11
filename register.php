<?php // fillon PHP
// Lidhja me databazën
require_once "db.php"; // përfshin lidhjen me databazën

$mesazhi = ""; // mesazhi për përdoruesin, fillimisht bosh
$emri = ""; // vlera e fushës së emrit
$username = ""; // vlera e username-it
$email = ""; // vlera e email-it

// Përpunon formularin e dërguar
if ($_SERVER["REQUEST_METHOD"] === "POST") { // a u dërgua formulari
    $emri = trim($_POST["emri"] ?? ""); // emri pa hapësira anash
    $username = trim($_POST["username"] ?? ""); // username-i i shkruar
    $email = trim($_POST["email"] ?? ""); // email-i i shkruar
    $password = $_POST["password"] ?? ""; // fjalëkalimi siç është shkruar
    $roli = "nxenes/e"; // çdo llogari e re është nxënës

    if ($emri === "" || $username === "" || $email === "" || $password === "") { // a ka ndonjë fushë bosh
        $mesazhi = "Plotëso të gjitha fushat."; // kërko plotësimin e fushave
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) { // a është email-i në formë të saktë
        $mesazhi = "Shkruaj një email të vlefshëm."; // gabimi për email
    } elseif (strlen($password) < 8) { // a është fjalëkalimi i shkurtër
        $mesazhi = "Fjalëkalimi duhet t'i ketë së paku 8 karaktere."; // gabimi për gjatësinë
    } else { // të dhënat janë në rregull
        try { // provo regjistrimin
            $kontrollo = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?"); // kërko llogari me të njëjtin username ose email
            $kontrollo->bind_param("ss", $username, $email); // lidh dy vlerat me pyetjen
            $kontrollo->execute(); // ekzekuto kërkimin
            $rezultati = $kontrollo->get_result(); // merr rezultatin

            if ($rezultati->num_rows > 0) { // a u gjet llogari ekzistuese
                $mesazhi = "Ky username ose email ekziston."; // mos lejo dublikatë
            } else { // përndryshe krijo llogarinë
                // Fjalëkalimi ruhet i enkriptuar (hash)
                $hash = password_hash($password, PASSWORD_DEFAULT); // enkripto fjalëkalimin
                $shto = $conn->prepare( // përgatit shtimin e përdoruesit
                    "INSERT INTO users (emri, username, email, password, roli) VALUES (?, ?, ?, ?, ?)" // shton të dhëna
                ); // mbyll përgatitjen
                $shto->bind_param("sssss", $emri, $username, $email, $hash, $roli); // lidh pesë vlerat si tekst

                if ($shto->execute()) { // a u ruajt llogaria
                    $shto->close(); // mbyll kërkesën e shtimit
                    $kontrollo->close(); // mbyll kërkesën e kontrollit
                    header("Location: login.php?regjistrimi=sukses"); // dërgo te kyçja me mesazh suksesi
                    exit; // ndalo skriptin
                } else { // nëse ruajtja dështoi
                    $mesazhi = "Regjistrimi dështoi. Provo përsëri."; // njofto përdoruesin
                } // mbyll kushtin e ruajtjes
                $shto->close(); // mbyll kërkesën e shtimit
            } // mbyll bllokun e llogarisë së re
            $kontrollo->close(); // mbyll kërkesën e kontrollit
        } catch (Throwable $e) { // kap çdo gabim të databazës
            $mesazhi = "Ndodhi një gabim gjatë regjistrimit. Kontrollo databazën."; // mesazh pa detaje teknike
        } // mbyll kapjen e gabimit
    } // mbyll validimin
} // mbyll përpunimin e formularit
?> // mbaron PHP
<!DOCTYPE html> <!-- dokument HTML5 -->
<html lang="sq"> <!-- gjuha shqipe -->
<head> <!-- fillon koka -->
    <meta charset="UTF-8"> <!-- mbështet ë dhe ç -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- përshtatet në telefon -->
    <title>Regjistrohu | Biblioteka Ime</title> <!-- titulli i skedës -->
    <link rel="stylesheet" href="style.css"> <!-- stilet kryesore -->
<link rel="preconnect" href="https://fonts.googleapis.com"> <!-- përgatit lidhjen me Google Fonts -->
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@500;700&display=swap" rel="stylesheet"> <!-- fontet DM Sans dhe Playfair -->
<link rel="stylesheet" href="theme.css?v=1"> <!-- ngjyrat e temës -->
</head> <!-- mbaron koka -->
<body class="auth-page"> <!-- fillon trupi -->
<header class="main-nav auth-nav"> <!-- shiriti i sipërm -->
    <a href="index.php" class="brand-mark"> <!-- logoja të çon në ballinë -->
        <img src="images/logo.png" alt="Logo e Bibliotekës Ime"> <!-- fotografia e logos -->
        <span>Biblioteka <b>Ime</b></span> <!-- emri i bibliotekës -->
    </a> <!-- mbyll linkun -->
    <nav class="auth-nav-links"> <!-- menyja -->
        <a href="index.php">Ballina</a> <!-- linku i ballinës -->
        <a href="login.php" class="auth-nav-cta">Kyçu</a> <!-- butoni i kyçjes -->
    </nav> <!-- mbyll menynë -->
</header> <!-- mbyll shiritin -->

<main class="auth-layout"> <!-- përmbajtja me dy kolona -->
    <section class="auth-intro"> <!-- kolona e majtë -->
        <span class="section-kicker">BIBLIOTEKA IME · ANËTARËSIM</span> <!-- teksti i vogël lart -->
        <h1>Një llogari.<br><em>Një botë</em> me libra.</h1> <!-- titulli kryesor -->
        <p>Krijo llogarinë tënde dhe zbulo koleksionin e bibliotekës, ruaj librat që të interesojnë dhe përcilli huazimet.</p> <!-- përshkrimi -->
        <div class="auth-note"><span>✦</span> Regjistrimi i ri krijon automatikisht llogari nxënësi.</div> <!-- shënim për rolin -->
        <div class="auth-decoration">READ<br>EXPLORE<br>GROW</div> <!-- dekorim -->
    </section> <!-- mbyll kolonën e majtë -->

    <section class="auth-form-wrap"> <!-- kolona e djathtë -->
        <form class="auth-form-card" method="POST" action="register.php"> <!-- formulari dërgohet me POST -->
            <div class="auth-form-heading"> <!-- koka e formularit -->
                <span class="auth-icon">✦</span> <!-- ikona -->
                <div class="section-kicker">FILLIMI I RI</div> <!-- nëntitulli -->
                <h2>Krijo llogari</h2> <!-- titulli -->
                <p>Plotëso të dhënat për t'u bërë pjesë e bibliotekës.</p> <!-- udhëzimi -->
            </div> <!-- mbyll kokën -->

            <?php if ($mesazhi !== ""): ?> <?php /* nëse ka mesazh */ ?>
                <div class="auth-alert"><?= htmlspecialchars($mesazhi, ENT_QUOTES, 'UTF-8') ?></div> <!-- shfaq mesazhin e pastruar -->
            <?php endif; ?> <?php /* mbyll kushtin */ ?>

            <div class="auth-field"> <!-- blloku i emrit -->
                <label for="emri">Emri i plotë</label> <!-- etiketa e emrit -->
                <input type="text" id="emri" name="emri" placeholder="p.sh. Arta Krasniqi"
                       value="<?= htmlspecialchars($emri, ENT_QUOTES, 'UTF-8') ?>"
                       maxlength="100" autocomplete="name" required> <!-- gjatësia maksimale dhe plotësimi automatik -->
            </div> <!-- mbyll bllokun -->
            <div class="auth-field"> <!-- blloku i username-it -->
                <label for="username">Emri i përdoruesit</label> <!-- etiketa e username-it -->
                <input type="text" id="username" name="username" placeholder="Zgjedh një username"
                       value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>"
                       maxlength="50" autocomplete="username" required> <!-- kufiri 50 shkronja -->
            </div> <!-- mbyll bllokun -->
            <div class="auth-field"> <!-- blloku i email-it -->
                <label for="email">Email</label> <!-- etiketa e email-it -->
                <input type="email" id="email" name="email" placeholder="emri@email.com"
                       value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                       maxlength="100" autocomplete="email" required> <!-- kufiri 100 shkronja -->
            </div> <!-- mbyll bllokun -->
            <div class="auth-field"> <!-- blloku i fjalëkalimit -->
                <label for="password">Fjalëkalimi</label> <!-- etiketa e fjalëkalimit -->
                <input type="password" id="password" name="password" placeholder="Të paktën 8 karaktere"
                       minlength="8" autocomplete="new-password" required> <!-- së paku 8 karaktere -->
                <small>Përdor së paku 8 karaktere.</small> <!-- ndihmë për përdoruesin -->
            </div> <!-- mbyll bllokun -->
            <div class="auth-role"><span>Roli i llogarisë</span><b>NXËNËS</b></div> <!-- tregon rolin e llogarisë -->
            <button type="submit" class="auth-submit">Krijo llogarinë <span>→</span></button> <!-- butoni i regjistrimit -->
            <p class="auth-switch">Ke tashmë llogari? <a href="login.php">Kyçu këtu</a></p> <!-- link për kyçje -->
        </form> <!-- mbyll formularin -->
    </section> <!-- mbyll kolonën -->
</main> <!-- mbyll përmbajtjen -->
<footer class="auth-footer">© <?= date("Y") ?> Biblioteka Ime · Të gjitha të drejtat e rezervuara</footer> <!-- fundi i faqes me vitin aktual -->
</body> <!-- mbaron trupi -->
</html> <!-- mbaron dokumenti -->
