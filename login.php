<?php

// Kontrollon nëse sesioni nuk është aktiv dhe e fillon atë.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Përfshin lidhjen me databazën.
require_once "db.php";

// Inicializon variablat për mesazhin dhe klasën e tij.
$mesazhi = "";
$klasaMesazhit = "";

// Kontrollon nëse përdoruesi është regjistruar me sukses.
if (isset($_GET["regjistrimi"]) && $_GET["regjistrimi"] === "sukses") {

    // Shfaq mesazhin e suksesit pas regjistrimit.
    $mesazhi = "Regjistrimi u krye me sukses! Tani mund të kyçesh.";

    // Përcakton klasën CSS për mesazhin e suksesit.
    $klasaMesazhit = "success";
}

// Kontrollon nëse formulari është dërguar me metodën POST.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Merr username-in dhe largon hapësirat e panevojshme.
    $username = trim($_POST["username"] ?? "");

    // Merr fjalëkalimin e shkruar nga përdoruesi.
    $password = $_POST["password"] ?? "";

    // Kontrollon nëse username-i ose fjalëkalimi janë bosh.
    if ($username === "" || $password === "") {

        // Shfaq mesazh gabimi nëse fushat nuk janë plotësuar.
        $mesazhi = "Plotëso username/email dhe fjalëkalimin.";
        $klasaMesazhit = "error";

    } else {

        // Përgatit kërkesën SQL për të kërkuar përdoruesin në databazë.
        // Kërkimi bëhet sipas username-it ose email-it.
        $stmt = $conn->prepare(
            "SELECT id, emri, username, password, roli
             FROM users
             WHERE username = ? OR email = ?
             LIMIT 1"
        );

        // Kontrollon nëse kërkesa SQL është përgatitur me sukses.
        if ($stmt) {

            // Lidh vlerat e përdoruesit me parametrat e kërkesës SQL.
            $stmt->bind_param("ss", $username, $username);

            // Ekzekuton kërkesën SQL.
            $stmt->execute();

            // Merr të dhënat e përdoruesit nga rezultati.
            $user = $stmt->get_result()->fetch_assoc();

            // Kontrollon nëse përdoruesi ekziston dhe fjalëkalimi është i saktë.
            if ($user && password_verify($password, $user["password"])) {

                // Rigjeneron ID-në e sesionit për siguri më të madhe.
                session_regenerate_id(true);

                // Ruajnë të dhënat e përdoruesit në sesion.
                $_SESSION["user_id"] = (int)$user["id"];
                $_SESSION["emri"] = $user["emri"];
                $_SESSION["username"] = $user["username"];
                $_SESSION["roli"] = $user["roli"];

                // Mbyll kërkesën SQL.
                $stmt->close();

                // Ridrejton përdoruesin në panelin kryesor.
                header("Location: dashboard.php");

                // Ndalon ekzekutimin e mëtejshëm të kodit.
                exit;
            }

            // Mbyll kërkesën SQL pas përfundimit të kontrollit.
            $stmt->close();
        }

        // Shfaq mesazh gabimi nëse të dhënat e kyçjes nuk janë të sakta.
        $mesazhi = "Të dhënat e kyçjes nuk janë të sakta.";
        $klasaMesazhit = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <!-- Përcakton kodimin e karaktereve. -->
    <meta charset="UTF-8">

    <!-- Përshtat faqen për madhësi të ndryshme të ekranit. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Titulli që shfaqet në shfletues. -->
    <title>Kyçu | Biblioteka Ime</title>

    <!-- Lidh dokumentin me skedarin kryesor CSS. -->
    <link rel="stylesheet" href="style.css">

    <!-- Përgatit lidhjen me Google Fonts. -->
    <link rel="preconnect" href="https://fonts.googleapis.com">

    <!-- Importon fontet DM Sans dhe Playfair Display. -->
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@500;700&display=swap" rel="stylesheet">

    <!-- Lidh faqen me skedarin shtesë të dizajnit. -->
    <link rel="stylesheet" href="theme.css?v=1">
</head>

<!-- Trupi i faqes dhe klasa CSS për dizajnin e kyçjes. -->
<body class="auth-page">

<!-- Pjesa e sipërme e faqes me logon dhe navigimin. -->
<header class="main-nav auth-nav">

    <!-- Logoja dhe emri i bibliotekës, që të dërgojnë në ballinë. -->
    <a href="index.php" class="brand-mark">

        <!-- Shfaq logon e bibliotekës. -->
        <img src="images/logo.png" alt="Logo e Bibliotekës Ime">

        <!-- Shfaq emrin e bibliotekës. -->
        <span>Biblioteka <b>Ime</b></span>
    </a>

    <!-- Menyja e navigimit. -->
    <nav class="auth-nav-links">

        <!-- Lidhja për në faqen kryesore. -->
        <a href="index.php">Ballina</a>

        <!-- Lidhja për në faqen e regjistrimit. -->
        <a href="register.php" class="auth-nav-cta">Regjistrohu</a>
    </nav>
</header>

<!-- Pjesa kryesore e faqes së kyçjes. -->
<main class="auth-layout">

    <!-- Pjesa informuese në anën e majtë. -->
    <section class="auth-intro">

        <!-- Teksti hyrës i bibliotekës. -->
        <span class="section-kicker">BIBLIOTEKA IME · MIRË SE U KTHEVE</span>

        <!-- Titulli kryesor i faqes. -->
        <h1>Vazhdo aty<br>ku <em>e le.</em></h1>

        <!-- Përshkrimi i shërbimeve që ofron biblioteka. -->
        <p>Kyçu në llogarinë tënde për të eksploruar librat, për të menaxhuar huazimet dhe për të vazhduar udhëtimin tënd me dije.</p>

        <!-- Mesazh motivues për përdoruesin. -->
        <div class="auth-note">
            <span>✦</span> Një vend për histori të reja, ide të mëdha dhe zbulime të përditshme.
        </div>

        <!-- Tekst dekorues për dizajnin e faqes. -->
        <div class="auth-decoration">READ<br>EXPLORE<br>GROW</div>
    </section>

    <!-- Pjesa ku ndodhet formulari i kyçjes. -->
    <section class="auth-form-wrap">

        <!-- Formulari dërgon të dhënat në login.php me metodën POST. -->
        <form class="auth-form-card" method="POST" action="login.php">

            <!-- Pjesa hyrëse e formularit. -->
            <div class="auth-form-heading">

                <!-- Ikona dekoruese. -->
                <span class="auth-icon">✦</span>

                <!-- Teksti hyrës i formularit. -->
                <div class="section-kicker">HYR NË HAPËSIRËN TËNDE</div>

                <!-- Titulli i formularit. -->
                <h2>Mirë se u ktheve</h2>

                <!-- Udhëzimi për plotësimin e formularit. -->
                <p>Shkruaj të dhënat e llogarisë për të vazhduar.</p>
            </div>

            <!-- Kontrollon nëse ekziston ndonjë mesazh për përdoruesin. -->
            <?php if ($mesazhi !== ""): ?>

                <!-- Shfaq mesazhin me klasën përkatëse CSS. -->
                <div class="auth-alert <?= htmlspecialchars($klasaMesazhit, ENT_QUOTES, 'UTF-8') ?>">

                    <!-- Shfaq tekstin e mesazhit në mënyrë të sigurt. -->
                    <?= htmlspecialchars($mesazhi, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <!-- Fusha për username ose email. -->
            <div class="auth-field">

                <!-- Etiketa e fushës së username-it. -->
                <label for="username">Username ose email</label>

                <!-- Inputi ku përdoruesi shkruan username-in ose email-in. -->
                <input type="text" id="username" name="username"
                       placeholder="Shkruaj username ose email"

                       <!-- Ruan vlerën e shkruar më parë nëse formulari ridërgohet. -->
                       value="<?= htmlspecialchars($_POST["username"] ?? "", ENT_QUOTES, 'UTF-8') ?>"

                       <!-- Përcakton plotësimin automatik dhe kërkon plotësimin e fushës. -->
                       autocomplete="username" required>
            </div>

            <!-- Fusha për fjalëkalimin. -->
            <div class="auth-field">

                <!-- Etiketa e fushës së fjalëkalimit. -->
                <label for="password">Fjalëkalimi</label>

                <!-- Inputi i fjalëkalimit, ku karakteret shfaqen të fshehura. -->
                <input type="password" id="password" name="password"
                       placeholder="Shkruaj fjalëkalimin"
                       autocomplete="current-password" required>
            </div>

            <!-- Butoni që dërgon formularin për kyçje. -->
            <button type="submit" class="auth-submit">
                Kyçu në llogari <span>→</span>
            </button>

            <!-- Lidhja për përdoruesit që nuk kanë ende llogari. -->
            <p class="auth-switch">
                Nuk ke ende llogari? <a href="register.php">Regjistrohu këtu</a>
            </p>
        </form>
    </section>
</main>

<!-- Footer-i shfaq vitin aktual dhe të drejtat e rezervuara. -->
<footer class="auth-footer">
    © <?= date("Y") ?> Biblioteka Ime · Të gjitha të drejtat e rezervuara
</footer>

</body>
</html>
