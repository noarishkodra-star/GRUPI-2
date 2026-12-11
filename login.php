
<?php
// Fillon kodi PHP

// Kontrollon nëse sesioni nuk është ende aktiv
if (session_status() === PHP_SESSION_NONE) {
    session_start(); // Nis sesionin për përdoruesin
}

// Lidhja me databazën
require_once "db.php"; // Përfshin skedarin që krijon lidhjen $conn

$mesazhi = ""; // Variabla ku ruhet mesazhi që do t'i shfaqet përdoruesit
$klasaMesazhit = ""; // Variabla që përcakton stilin CSS të mesazhit

// Kontrollon nëse përdoruesi vjen nga një regjistrim i suksesshëm
if (isset($_GET["regjistrimi"]) && $_GET["regjistrimi"] === "sukses") {
    $mesazhi = "Regjistrimi u krye me sukses! Tani mund të kyçesh."; // Mesazhi i suksesit
    $klasaMesazhit = "success"; // Përdor klasën CSS për mesazhin e suksesit
}

// Kontrollon nëse formulari është dërguar me metodën POST
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Merr username-in ose email-in dhe largon hapësirat në fillim dhe fund
    $username = trim($_POST["username"] ?? "");

    // Merr fjalëkalimin e shkruar nga përdoruesi
    $password = $_POST["password"] ?? "";

    // Kontrollon nëse ndonjëra nga fushat është bosh
    if ($username === "" || $password === "") {

        $mesazhi = "Plotëso username/email dhe fjalëkalimin."; // Mesazhi i gabimit
        $klasaMesazhit = "error"; // Përdor klasën CSS për gabimet

    } else {

        // Përgatit një kërkesë SQL për të kërkuar përdoruesin
        // Kërkimi bëhet sipas username-it ose email-it
        $stmt = $conn->prepare(
            "SELECT id, emri, username, password, roli
             FROM users
             WHERE username = ? OR email = ?
             LIMIT 1"
        );

        // Kontrollon nëse kërkesa SQL është përgatitur me sukses
        if ($stmt) {

            // Lidh username-in me të dy parametrat e kërkesës SQL
            $stmt->bind_param("ss", $username, $username);

            // Ekzekuton kërkesën SQL
            $stmt->execute();

            // Merr rezultatin dhe e ruan përdoruesin në formë array
            $user = $stmt->get_result()->fetch_assoc();

            // Kontrollon nëse përdoruesi ekziston dhe fjalëkalimi është i saktë
            if ($user && password_verify($password, $user["password"])) {

                // Gjeneron ID të re të sesionit për siguri
                session_regenerate_id(true);

                // Ruajnë të dhënat e përdoruesit në sesion
                $_SESSION["user_id"] = (int)$user["id"]; // Ruhet ID-ja e përdoruesit
                $_SESSION["emri"] = $user["emri"]; // Ruhet emri i përdoruesit
                $_SESSION["username"] = $user["username"]; // Ruhet username-i
                $_SESSION["roli"] = $user["roli"]; // Ruhet roli i përdoruesit

                $stmt->close(); // Mbyll kërkesën SQL

                // Ridrejton përdoruesin në panelin kryesor
                header("Location: dashboard.php");

                exit; // Ndalon ekzekutimin e mëtejshëm të kodit
            }

            $stmt->close(); // Mbyll kërkesën SQL pas kontrollit
        }

        // Shfaq mesazh të përgjithshëm nëse të dhënat nuk janë të sakta
        $mesazhi = "Të dhënat e kyçjes nuk janë të sakta.";
        $klasaMesazhit = "error"; // Përdor stilin CSS për gabimet
    }
}
?>

<!DOCTYPE html>
<!-- Përcakton se dokumenti përdor HTML5 -->
<html lang="sq">
<!-- Përcakton gjuhën shqipe për faqen -->

<head>
    <!-- Fillon pjesa e konfigurimit të faqes -->
    <meta charset="UTF-8"> <!-- Mundëson përdorimin e shkronjave ë dhe ç -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- Përshtat faqen me ekranet e telefonave -->
    <title>Kyçu | Biblioteka Ime</title> <!-- Titulli që shfaqet në skedën e shfletuesit -->

    <link rel="stylesheet" href="style.css"> <!-- Lidh faqen me skedarin kryesor CSS -->

    <link rel="preconnect" href="https://fonts.googleapis.com"> <!-- Përshpejton lidhjen me Google Fonts -->

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@500;700&display=swap" rel="stylesheet"> <!-- Importon fontet DM Sans dhe Playfair Display -->

    <link rel="stylesheet" href="theme.css?v=1"> <!-- Lidh skedarin që përmban ngjyrat dhe temën e faqes -->
</head>

<body class="auth-page">
<!-- Fillon pjesa vizuale e faqes -->

<header class="main-nav auth-nav">
    <!-- Shiriti i sipërm i navigimit -->

    <a href="index.php" class="brand-mark">
        <!-- Logoja dhe emri i bibliotekës, që të çojnë te ballina -->

        <img src="images/logo.png" alt="Logo e Bibliotekës Ime"> <!-- Shfaq fotografinë e logos -->

        <span>Biblioteka <b>Ime</b></span> <!-- Shfaq emrin e bibliotekës -->
    </a>

    <nav class="auth-nav-links">
        <!-- Menyja e navigimit -->

        <a href="index.php">Ballina</a> <!-- Linku që hap faqen kryesore -->

        <a href="register.php" class="auth-nav-cta">Regjistrohu</a> <!-- Linku për krijimin e llogarisë -->
    </nav>
</header>

<main class="auth-layout">
    <!-- Përmbajtja kryesore e faqes, e organizuar në dy kolona -->

    <section class="auth-intro">
        <!-- Kolona e majtë me përshkrimin e bibliotekës -->

        <span class="section-kicker">BIBLIOTEKA IME · MIRË SE U KTHEVE</span> <!-- Teksti i vogël mbi titull -->

        <h1>Vazhdo aty<br>ku <em>e le.</em></h1> <!-- Titulli kryesor i faqes -->

        <p>Kyçu në llogarinë tënde për të eksploruar librat, për të menaxhuar huazimet dhe për të vazhduar udhëtimin tënd me dije.</p> <!-- Përshkrimi i faqes -->

        <div class="auth-note">
            <span>✦</span> Një vend për histori të reja, ide të mëdha dhe zbulime të përditshme.
        </div> <!-- Shënim motivues për përdoruesin -->

        <div class="auth-decoration">READ<br>EXPLORE<br>GROW</div> <!-- Tekst dekorues në anën e majtë -->
    </section>

    <section class="auth-form-wrap">
        <!-- Kolona e djathtë ku vendoset formulari i kyçjes -->

        <form class="auth-form-card" method="POST" action="login.php">
            <!-- Formulari dërgon të dhënat me metodën POST në login.php -->

            <div class="auth-form-heading">
                <!-- Pjesa e sipërme e formularit -->

                <span class="auth-icon">✦</span> <!-- Ikona dekoruese -->

                <div class="section-kicker">HYR NË HAPËSIRËN TËNDE</div> <!-- Teksti i vogël mbi titull -->

                <h2>Mirë se u ktheve</h2> <!-- Titulli i formularit -->

                <p>Shkruaj të dhënat e llogarisë për të vazhduar.</p> <!-- Udhëzimi për përdoruesin -->
            </div>

            <?php if ($mesazhi !== ""): ?>
                <!-- Kontrollon nëse ekziston një mesazh për t'u shfaqur -->

                <div class="auth-alert <?= htmlspecialchars($klasaMesazhit, ENT_QUOTES, 'UTF-8') ?>">
                    <!-- Shfaq kutinë e mesazhit me klasën përkatëse CSS -->

                    <?= htmlspecialchars($mesazhi, ENT_QUOTES, 'UTF-8') ?>
                    <!-- Shfaq mesazhin duke mbrojtur përmbajtjen nga XSS -->
                </div>
            <?php endif; ?>
            <!-- Përfundon kushtin për shfaqjen e mesazhit -->

            <div class="auth-field">
                <!-- Fusha për username ose email -->

                <label for="username">Username ose email</label> <!-- Etiketa e fushës -->

                <!-- Input për username ose email -->
                <input type="text" id="username" name="username"
                       placeholder="Shkruaj username ose email"
                       value="<?= htmlspecialchars($_POST["username"] ?? "", ENT_QUOTES, 'UTF-8') ?>"
                       autocomplete="username" required>
                <!-- Ruhet vlera e shkruar më parë dhe fusha është e detyrueshme -->
            </div>

            <div class="auth-field">
                <!-- Fusha për fjalëkalimin -->

                <label for="password">Fjalëkalimi</label> <!-- Etiketa e fushës -->

                <!-- Input për fjalëkalimin -->
                <input type="password" id="password" name="password"
                       placeholder="Shkruaj fjalëkalimin"
                       autocomplete="current-password" required>
                <!-- Fjalëkalimi shfaqet i fshehur dhe fusha është e detyrueshme -->
            </div>

            <button type="submit" class="auth-submit">
                Kyçu në llogari <span>→</span>
            </button>
            <!-- Butoni që dërgon formularin për kontroll -->

            <p class="auth-switch">
                Nuk ke ende llogari? <a href="register.php">Regjistrohu këtu</a>
            </p>
            <!-- Linku që e dërgon përdoruesin te regjistrimi -->

        </form>
    </section>
</main>

<footer class="auth-footer">
    <!-- Pjesa e poshtme e faqes -->

    © <?= date("Y") ?> Biblioteka Ime · Të gjitha të drejtat e rezervuara
    <!-- Shfaq vitin aktual automatikisht dhe emrin e bibliotekës -->
</footer>

</body>
<!-- Përfundon trupi i faqes -->

</html>
<!-- Përfundon dokumenti HTML -->

