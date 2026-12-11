
<?php // Hap bllokun e kodit PHP.

// Përfshin lidhjen me databazën, në mënyrë që të mund të ruhen të dhënat e përdoruesve.
require_once "db.php";

// Krijon variabla që ruajnë mesazhin dhe të dhënat e shkruara nga përdoruesi.
$mesazhi = ""; // Ruhet mesazhi i suksesit ose gabimit.
$emri = ""; // Ruhet emri i plotë i përdoruesit.
$username = ""; // Ruhet emri i përdoruesit.
$email = ""; // Ruhet adresa e email-it.

// Kontrollon nëse formulari është dërguar përmes metodës POST.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Merr emrin nga formulari dhe largon hapësirat në fillim dhe në fund.
    $emri = trim($_POST["emri"] ?? "");

    // Merr username-in e shkruar nga përdoruesi.
    $username = trim($_POST["username"] ?? "");

    // Merr email-in e shkruar dhe largon hapësirat e panevojshme.
    $email = trim($_POST["email"] ?? "");

    // Merr fjalëkalimin e përdoruesit pa ndryshuar përmbajtjen e tij.
    $password = $_POST["password"] ?? "";

    // Cakton rolin fillestar të çdo llogarie të re si nxënës/e.
    $roli = "nxenes/e";

    // Kontrollon nëse ndonjëra nga fushat e formularit është lënë bosh.
    if ($emri === "" || $username === "" || $email === "" || $password === "") {

        // Vendos mesazh që kërkon plotësimin e të gjitha fushave.
        $mesazhi = "Plotëso të gjitha fushat.";

    // Kontrollon nëse email-i ka format të vlefshëm.
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        // Shfaq mesazh nëse adresa e email-it nuk është shkruar saktë.
        $mesazhi = "Shkruaj një email të vlefshëm.";

    // Kontrollon nëse fjalëkalimi ka së paku 8 karaktere.
    } elseif (strlen($password) < 8) {

        // Njofton përdoruesin se fjalëkalimi është më i shkurtër se gjatësia e kërkuar.
        $mesazhi = "Fjalëkalimi duhet t'i ketë së paku 8 karaktere.";

    // Nëse të gjitha kontrollet kalojnë, vazhdon procesi i regjistrimit.
    } else {

        // Fillon blloku try për të kapur gabimet që mund të ndodhin gjatë regjistrimit.
        try {

            // Përgatit një kërkesë SQL që kontrollon nëse username-i ose email-i ekziston në databazë.
            $kontrollo = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");

            // Lidh username-in dhe email-in me parametrat e kërkesës SQL si vlera tekstuale.
            $kontrollo->bind_param("ss", $username, $email);

            // Ekzekuton kërkesën për kontrollimin e llogarive ekzistuese.
            $kontrollo->execute();

            // Merr rezultatet e kërkimit nga databaza.
            $rezultati = $kontrollo->get_result();

            // Kontrollon nëse është gjetur ndonjë llogari me të njëjtin username ose email.
            if ($rezultati->num_rows > 0) {

                // Ndalon krijimin e një llogarie të dyfishtë dhe shfaq mesazh gabimi.
                $mesazhi = "Ky username ose email ekziston.";

            // Nëse nuk ekziston llogari e tillë, vazhdon krijimi i përdoruesit të ri.
            } else {

                // Përdor password_hash për ta ruajtur fjalëkalimin në formë hash-i të sigurt.
                $hash = password_hash($password, PASSWORD_DEFAULT);

                // Përgatit kërkesën SQL për të shtuar përdoruesin e ri në tabelën users.
                $shto = $conn->prepare(

                    // Përcakton kolonat ku do të ruhen të dhënat e përdoruesit.
                    "INSERT INTO users (emri, username, email, password, roli) VALUES (?, ?, ?, ?, ?)"

                ); // Përfundon përgatitjen e kërkesës SQL.

                // Lidh pesë vlerat me parametrat e kërkesës SQL, të gjitha si tekst.
                $shto->bind_param("sssss", $emri, $username, $email, $hash, $roli);

                // Ekzekuton kërkesën për ruajtjen e llogarisë së re në databazë.
                if ($shto->execute()) {

                    // Mbyll kërkesën SQL për shtimin e përdoruesit.
                    $shto->close();

                    // Mbyll kërkesën SQL që kontrolloi username-in dhe email-in.
                    $kontrollo->close();

                    // Ridrejton përdoruesin te faqja e kyçjes me një parametër që tregon regjistrimin e suksesshëm.
                    header("Location: login.php?regjistrimi=sukses");

                    // Ndalon ekzekutimin e mëtejshëm të kodit pas ridrejtimit.
                    exit;

                // Nëse ekzekutimi i kërkesës dështon, hyn në këtë pjesë.
                } else {

                    // Shfaq mesazh që njofton përdoruesin se regjistrimi nuk u realizua.
                    $mesazhi = "Regjistrimi dështoi. Provo përsëri.";

                } // Përfundon kontrollin e ruajtjes së llogarisë.

                // Mbyll kërkesën për shtimin e përdoruesit.
                $shto->close();

            } // Përfundon kontrollin nëse llogaria ekziston.

            // Mbyll kërkesën që kontrolloi username-in dhe email-in.
            $kontrollo->close();

        // Kap çdo gabim që ndodh gjatë procesit të regjistrimit.
        } catch (Throwable $e) {

            // Shfaq një mesazh të përgjithshëm pa zbuluar hollësi teknike të gabimit.
            $mesazhi = "Ndodhi një gabim gjatë regjistrimit. Kontrollo databazën.";

        } // Përfundon blloku try-catch.

    } // Përfundon kontrollimi i të dhënave të formularit.

} // Përfundon përpunimi i formularit POST.

?> <!-- Përfundon blloku PHP. -->

<!DOCTYPE html> <!-- Deklaron se dokumenti përdor standardin HTML5. -->
<html lang="sq"> <!-- Fillon dokumentin HTML dhe përcakton gjuhën shqipe. -->

<head> <!-- Fillon pjesën head, ku vendosen të dhënat dhe lidhjet e faqes. -->

    <meta charset="UTF-8"> <!-- Mundëson shfaqjen e saktë të shkronjave shqipe ë dhe ç. -->

    <meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- Bën që faqja të përshtatet me madhësinë e ekranit të pajisjes. -->

    <title>Regjistrohu | Biblioteka Ime</title> <!-- Përcakton titullin që shfaqet në skedën e shfletuesit. -->

    <link rel="stylesheet" href="style.css"> <!-- Lidh dokumentin me CSS-in kryesor të faqes. -->

    <link rel="preconnect" href="https://fonts.googleapis.com"> <!-- Përgatit lidhjen me serverin e Google Fonts për ngarkim më të shpejtë të fonteve. -->

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@500;700&display=swap" rel="stylesheet"> <!-- Importon fontet DM Sans dhe Playfair Display për pamjen e tekstit. -->

    <link rel="stylesheet" href="theme.css?v=1"> <!-- Lidh skedarin e temës që përcakton ngjyrat dhe paraqitjen vizuale. -->

</head> <!-- Përfundon pjesën head. -->

<body class="auth-page"> <!-- Fillon përmbajtja e dukshme e faqes dhe cakton klasën për dizajnin e autentifikimit. -->

<header class="main-nav auth-nav"> <!-- Krijon shiritin e sipërm të navigimit për faqen e regjistrimit. -->

    <a href="index.php" class="brand-mark"> <!-- Krijon logon si lidhje që e dërgon përdoruesin në ballinë. -->

        <img src="images/logo.png" alt="Logo e Bibliotekës Ime"> <!-- Shfaq fotografinë e logos dhe përshkrimin alternativ të saj. -->

        <span>Biblioteka <b>Ime</b></span> <!-- Shfaq emrin e bibliotekës dhe thekson fjalën Ime me shkronja të trasha. -->

    </a> <!-- Përfundon lidhjen e logos. -->

    <nav class="auth-nav-links"> <!-- Fillon menynë me lidhjet e navigimit. -->

        <a href="index.php">Ballina</a> <!-- Krijon lidhjen që dërgon te faqja kryesore. -->

        <a href="login.php" class="auth-nav-cta">Kyçu</a> <!-- Krijon lidhjen për faqen e kyçjes me stil të veçantë. -->

    </nav> <!-- Përfundon menynë e navigimit. -->

</header> <!-- Përfundon shiritin e sipërm. -->

<main class="auth-layout"> <!-- Fillon përmbajtjen kryesore të faqes, e organizuar në dy kolona. -->

    <section class="auth-intro"> <!-- Krijon kolonën e majtë me informacione rreth bibliotekës. -->

        <span class="section-kicker">BIBLIOTEKA IME · ANËTARËSIM</span> <!-- Shfaq një tekst të vogël që tregon pjesën e anëtarësimit. -->

        <h1>Një llogari.<br><em>Një botë</em> me libra.</h1> <!-- Shfaq titullin kryesor dhe përdor em për ta theksuar tekstin; br krijon rresht të ri. -->

        <p>Krijo llogarinë tënde dhe zbulo koleksionin e bibliotekës, ruaj librat që të interesojnë dhe përcilli huazimet.</p> <!-- Jep një përshkrim të shkurtër për mundësitë që ofron llogaria. -->

        <div class="auth-note"><span>✦</span> Regjistrimi i ri krijon automatikisht llogari nxënësi.</div> <!-- Shfaq një njoftim se llogaritë e reja regjistrohen me rolin nxënës. -->

        <div class="auth-decoration">READ<br>EXPLORE<br>GROW</div> <!-- Krijon një element dekorues me tri fjalë në rreshta të ndryshëm. -->

    </section> <!-- Përfundon kolonën informuese. -->

    <section class="auth-form-wrap"> <!-- Krijon kolonën e djathtë ku vendoset formulari i regjistrimit. -->

        <form class="auth-form-card" method="POST" action="register.php"> <!-- Krijon formularin që i dërgon të dhënat te register.php përmes metodës POST. -->

            <div class="auth-form-heading"> <!-- Fillon pjesën e sipërme të formularit. -->

                <span class="auth-icon">✦</span> <!-- Shfaq një simbol dekorues në formular. -->

                <div class="section-kicker">FILLIMI I RI</div> <!-- Shfaq nëntitullin e formularit. -->

                <h2>Krijo llogari</h2> <!-- Shfaq titullin kryesor të formularit. -->

                <p>Plotëso të dhënat për t'u bërë pjesë e bibliotekës.</p> <!-- Jep udhëzime për plotësimin e formularit. -->

            </div> <!-- Përfundon pjesën e titullit të formularit. -->

            <?php if ($mesazhi !== ""): ?> <!-- Kontrollon nëse ekziston një mesazh që duhet t'i shfaqet përdoruesit. -->

                <div class="auth-alert"><?= htmlspecialchars($mesazhi, ENT_QUOTES, 'UTF-8') ?></div> <!-- Shfaq mesazhin duke i neutralizuar karakteret HTML për të parandaluar ekzekutimin e kodit të padëshiruar. -->

            <?php endif; ?> <!-- Përfundon kushtin e shfaqjes së mesazhit. -->

            <div class="auth-field"> <!-- Krijon bllokun e parë të formularit për emrin e plotë. -->

                <label for="emri">Emri i plotë</label> <!-- Krijon etiketën që lidhet me fushën emri. -->

                <input type="text" id="emri" name="emri" placeholder="p.sh. Arta Krasniqi"
                       value="<?= htmlspecialchars($emri, ENT_QUOTES, 'UTF-8') ?>"
                       maxlength="100" autocomplete="name" required> <!-- Krijon fushën për emrin, ruan vlerën e shkruar, kufizon gjatësinë në 100 karaktere dhe e bën të detyrueshme. -->

            </div> <!-- Përfundon bllokun e emrit. -->

            <div class="auth-field"> <!-- Krijon bllokun e dytë të formularit për username-in. -->

                <label for="username">Emri i përdoruesit</label> <!-- Krijon etiketën për fushën e username-it. -->

                <input type="text" id="username" name="username" placeholder="Zgjedh një username"
                       value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>"
                       maxlength="50" autocomplete="username" required> <!-- Krijon fushën e username-it, kufizon gjatësinë në 50 karaktere dhe mundëson plotësimin automatik. -->

            </div> <!-- Përfundon bllokun e username-it. -->

            <div class="auth-field"> <!-- Krijon bllokun e tretë të formularit për email-in. -->

                <label for="email">Email</label> <!-- Krijon etiketën për fushën e email-it. -->

                <input type="email" id="email" name="email" placeholder="emri@email.com"
                       value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                       maxlength="100" autocomplete="email" required> <!-- Krijon fushën e email-it, kontrollon formatin bazë, kufizon gjatësinë dhe e bën të detyrueshme. -->

            </div> <!-- Përfundon bllokun e email-it. -->

            <div class="auth-field"> <!-- Krijon bllokun e katërt të formularit për fjalëkalimin. -->

                <label for="password">Fjalëkalimi</label> <!-- Krijon etiketën e fushës së fjalëkalimit. -->

                <input type="password" id="password" name="password" placeholder="Të paktën 8 karaktere"
                       minlength="8" autocomplete="new-password" required> <!-- Krijon fushën e fshehur të fjalëkalimit, kërkon së paku 8 karaktere dhe mundëson plotësimin automatik të një fjalëkalimi të ri. -->

                <small>Përdor së paku 8 karaktere.</small> <!-- Shfaq një udhëzim të shkurtër për gjatësinë e fjalëkalimit. -->

            </div> <!-- Përfundon bllokun e fjalëkalimit. -->

            <div class="auth-role"><span>Roli i llogarisë</span><b>NXËNËS</b></div> <!-- Tregon se llogaria e krijuar automatikisht do ta ketë rolin nxënës. -->

            <button type="submit" class="auth-submit">Krijo llogarinë <span>→</span></button> <!-- Krijon butonin që dërgon të dhënat e formularit për regjistrim. -->

            <p class="auth-switch">Ke tashmë llogari? <a href="login.php">Kyçu këtu</a></p> <!-- Jep mundësinë që përdoruesi me llogari ekzistuese të kalojë te faqja e kyçjes. -->

        </form> <!-- Përfundon formularin e regjistrimit. -->

    </section> <!-- Përfundon kolonën e formularit. -->

</main> <!-- Përfundon përmbajtjen kryesore të faqes. -->

<footer class="auth-footer">© <?= date("Y") ?> Biblioteka Ime · Të gjitha të drejtat e rezervuara</footer> <!-- Shfaq vitin aktual automatikisht dhe tekstin e të drejtave të rezervuara. -->

</body> <!-- Përfundon pjesën e dukshme të dokumentit HTML. -->

</html> <!-- Përfundon dokumentin HTML. -->
