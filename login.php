<?php // fillon kodi PHP
if (session_status() === PHP_SESSION_NONE) { // nëse sesioni s'është nisur
    session_start(); // nise sesionin
} // mbyll kushtin
// Lidhja me databazën
require_once "db.php"; // përfshin lidhjen $conn

$mesazhi = ""; // teksti i mesazhit, fillimisht bosh
$klasaMesazhit = ""; // klasa CSS e mesazhit


if (isset($_GET["regjistrimi"]) && $_GET["regjistrimi"] === "sukses") { // a vjen përdoruesi nga regjistrimi i suksesshëm
    $mesazhi = "Regjistrimi u krye me sukses! Tani mund të kyçesh."; // mesazhi i suksesit
    $klasaMesazhit = "success"; // stili i gjelbër
} // mbyll kushtin


// Përpunon formularin e dërguar
if ($_SERVER["REQUEST_METHOD"] === "POST") { // a u dërgua formulari
    $username = trim($_POST["username"] ?? ""); // username/email pa hapësira anash
    $password = $_POST["password"] ?? ""; // fjalëkalimi siç është shkruar

    if ($username === "" || $password === "") { // a ka ndonjë fushë bosh
        $mesazhi = "Plotëso username/email dhe fjalëkalimin."; // mesazh gabimi
        $klasaMesazhit = "error"; // stili i gabimit
    } else { // përndryshe kërko përdoruesin
        // Kërkesë e sigurt: gjej 1 përdorues sipas username ose email
        $stmt = $conn->prepare( // përgatit kërkesën SQL
            "SELECT id, emri, username, password, roli
             FROM users
             WHERE username = ? OR email = ?
             LIMIT 1" // instruksion PHP
        ); // mbyll bllokun

        if ($stmt) { // nëse kërkesa u përgatit
            $stmt->bind_param("ss", $username, $username); // lidh vlerat me dy pikëpyetjet
            $stmt->execute(); // ekzekuto kërkesën
            $user = $stmt->get_result()->fetch_assoc(); // merr rreshtin e gjetur

            // Kontrollo fjalëkalimin
            if ($user && password_verify($password, $user["password"])) { // kontrollon kushtin
                // ID e re sesioni për siguri
                session_regenerate_id(true); // menaxhon sesionin e përdoruesit
                $_SESSION["user_id"] = (int)$user["id"]; // ruaj ID-në në sesion
                $_SESSION["emri"] = $user["emri"]; // ruaj emrin
                $_SESSION["username"] = $user["username"]; // ruaj username-in
                $_SESSION["roli"] = $user["roli"]; // ruaj rolin

                $stmt->close(); // mbyll kërkesën
                header("Location: dashboard.php"); // dërgo te paneli
                exit; // ndalo skriptin
            } // mbyll kontrollin e fjalëkalimit

            $stmt->close(); // mbyll kërkesën
        } // mbyll kushtin e kërkesës

        $mesazhi = "Të dhënat e kyçjes nuk janë të sakta."; // mesazh i njëjtë, që të mos zbulohet çka ishte gabim
        $klasaMesazhit = "error"; // stili i gabimit
    } // mbyll bllokun else
} // mbyll përpunimin e formularit
// mbaron PHP, fillon HTML
?> <!-- tekst ose element i faqes -->
<!DOCTYPE html> <!-- dokument HTML5 -->
<html lang="sq"> <!-- gjuha shqipe -->
<head> <!-- fillon koka -->
    <meta charset="UTF-8"> <!-- mbështet shkronjat ë dhe ç -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- përshtatet në telefon -->
    <title>Kyçu | Biblioteka Ime</title> <!-- titulli i skedës -->
    <link rel="stylesheet" href="style.css"> <!-- stilet kryesore -->
<link rel="preconnect" href="https://fonts.googleapis.com"> <!-- lidhje më e shpejtë me Google Fonts -->
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@500;700&display=swap" rel="stylesheet"> <!-- fontet DM Sans dhe Playfair -->
<link rel="stylesheet" href="theme.css?v=1"> <!-- ngjyrat dhe tema -->
</head> <!-- mbaron koka -->
<body class="auth-page"> <!-- fillon trupi i faqes -->
<header class="main-nav auth-nav"> <!-- shiriti i sipërm -->
    <a href="index.php" class="brand-mark"> <!-- logoja të çon në ballinë -->
        <img src="images/logo.png" alt="Logo e Bibliotekës Ime"> <!-- fotografia e logos -->
        <span>Biblioteka <b>Ime</b></span> <!-- emri i bibliotekës -->
    </a> <!-- mbyll linkun e logos -->
    <nav class="auth-nav-links"> <!-- menyja -->
        <a href="index.php">Ballina</a> <!-- linku i ballinës -->
        <a href="register.php" class="auth-nav-cta">Regjistrohu</a> <!-- butoni i regjistrimit -->
    </nav> <!-- mbyll menynë -->
</header> <!-- mbyll shiritin -->

<main class="auth-layout"> <!-- përmbajtja me dy kolona -->
    <section class="auth-intro"> <!-- kolona e majtë -->
        <span class="section-kicker">BIBLIOTEKA IME · MIRË SE U KTHEVE</span> <!-- teksti i vogël lart -->
        <h1>Vazhdo aty<br>ku <em>e le.</em></h1> <!-- titulli kryesor -->
        <p>Kyçu në llogarinë tënde për të eksploruar librat, për të menaxhuar huazimet dhe për të vazhduar udhëtimin tënd me dije.</p> <!-- përshkrimi -->
        <div class="auth-note"><span>✦</span> Një vend për histori të reja, ide të mëdha dhe zbulime të përditshme.</div> <!-- shënim motivues -->
        <div class="auth-decoration">READ<br>EXPLORE<br>GROW</div> <!-- dekorim -->
    </section> <!-- mbyll kolonën e majtë -->

    <section class="auth-form-wrap"> <!-- kolona e djathtë -->
        <form class="auth-form-card" method="POST" action="login.php"> <!-- formulari dërgohet me POST -->
            <div class="auth-form-heading"> <!-- koka e formularit -->
                <span class="auth-icon">✦</span> <!-- ikona -->
                <div class="section-kicker">HYR NË HAPËSIRËN TËNDE</div> <!-- nëntitulli -->
                <h2>Mirë se u ktheve</h2> <!-- titulli -->
                <p>Shkruaj të dhënat e llogarisë për të vazhduar.</p> <!-- udhëzimi -->
            </div> <!-- mbyll kokën -->

            <?php if ($mesazhi !== ""): ?> <!-- shfaq mesazhin vetëm nëse ekziston -->
                <div class="auth-alert <?= htmlspecialchars($klasaMesazhit, ENT_QUOTES, 'UTF-8') ?>"> <!-- kutia me ngjyrë sipas llojit -->
                    <?= htmlspecialchars($mesazhi, ENT_QUOTES, 'UTF-8') ?> <!-- teksti i pastruar nga XSS -->
                </div> <!-- mbyll kutinë -->
            <?php endif; ?> <!-- mbyll kushtin -->

            <div class="auth-field"> <!-- fusha e parë -->
                <label for="username">Username ose email</label> <!-- etiketa e username -->
                <!-- Fusha e username: e mban vlerën e shkruar dhe është e detyrueshme -->
                <input type="text" id="username" name="username"
                       placeholder="Shkruaj username ose email"
                       value="<?= htmlspecialchars($_POST["username"] ?? "", ENT_QUOTES, 'UTF-8') ?>"
                       autocomplete="username" required> <!-- tekst ose element i faqes -->
            </div> <!-- mbyll fushën -->
            <div class="auth-field"> <!-- fusha e dytë -->
                <label for="password">Fjalëkalimi</label> <!-- etiketa e fjalëkalimit -->
                <!-- Fusha e fjalëkalimit: teksti fshihet dhe është i detyrueshëm -->
                <input type="password" id="password" name="password"
                       placeholder="Shkruaj fjalëkalimin"
                       autocomplete="current-password" required> <!-- tekst ose element i faqes -->
            </div> <!-- mbyll fushën -->
            <button type="submit" class="auth-submit">Kyçu në llogari <span>→</span></button> <!-- butoni i kyçjes -->
            <p class="auth-switch">Nuk ke ende llogari? <a href="register.php">Regjistrohu këtu</a></p> <!-- link për regjistrim -->
        </form> <!-- mbyll formularin -->
    </section> <!-- mbyll kolonën -->
</main> <!-- mbyll përmbajtjen -->
<footer class="auth-footer">© <?= date("Y") ?> Biblioteka Ime · Të gjitha të drejtat e rezervuara</footer> <!-- fundi i faqes me vitin aktual -->
</body> <!-- mbaron trupi -->
</html> <!-- mbaron dokumenti -->
