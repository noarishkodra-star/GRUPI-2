
<?php

// Lidhja me databazën
require_once "db.php";

// Inicializimi i variablave për mesazhet dhe të dhënat
$mesazhi = "";
$emri = "";
$username = "";
$email = "";

// Kontrollon nëse formulari është dërguar me metodën POST
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Merr të dhënat nga formulari dhe largon hapësirat e panevojshme
    $emri = trim($_POST["emri"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $email = trim($_POST["email"] ?? "");

    // Merr fjalëkalimin e përdoruesit
    $password = $_POST["password"] ?? "";

    // Çdo përdorues i ri regjistrohet automatikisht si nxënës
    $roli = "nxenes/e";

    // Kontrollon nëse ndonjë fushë është lënë bosh
    if ($emri === "" || $username === "" || $email === "" || $password === "") {

        $mesazhi = "Plotëso të gjitha fushat.";

    // Kontrollon nëse emaili është në format të vlefshëm
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $mesazhi = "Shkruaj një email të vlefshëm.";

    // Kontrollon nëse fjalëkalimi ka së paku 8 karaktere
    } elseif (strlen($password) < 8) {

        $mesazhi = "Fjalëkalimi duhet t'i ketë së paku 8 karaktere.";

    } else {

        // Fillon kontrollimin dhe regjistrimin në databazë
        try {

            // Kontrollon nëse username ose email ekziston në databazë
            $kontrollo = $conn->prepare(
                "SELECT id FROM users WHERE username = ? OR email = ?"
            );

            // Lidh username-in dhe emailin me pyetjen SQL
            $kontrollo->bind_param("ss", $username, $email);

            // Ekzekuton kontrollimin
            $kontrollo->execute();

            // Merr rezultatet nga databaza
            $rezultati = $kontrollo->get_result();

            // Nëse username ose email ekziston, nuk lejon regjistrimin
            if ($rezultati->num_rows > 0) {

                $mesazhi = "Ky username ose email ekziston.";

            } else {

                // Enkripton (hashon) fjalëkalimin për ruajtje të sigurt
                $hash = password_hash($password, PASSWORD_DEFAULT);

                // Përgatit pyetjen SQL për regjistrimin e përdoruesit të ri
                $shto = $conn->prepare(
                    "INSERT INTO users (emri, username, email, password, roli) VALUES (?, ?, ?, ?, ?)"
                );

                // Lidh të dhënat me kolonat përkatëse të databazës
                $shto->bind_param("sssss", $emri, $username, $email, $hash, $roli);

                // Ekzekuton regjistrimin në databazë
                if ($shto->execute()) {

                    // Mbyll deklaratat SQL
                    $shto->close();
                    $kontrollo->close();

                    // Nëse regjistrimi ka sukses, e dërgon përdoruesin te kyçja
                    header("Location: login.php?regjistrimi=sukses");
                    exit;

                } else {

                    // Mesazh nëse regjistrimi dështon
                    $mesazhi = "Regjistrimi dështoi. Provo përsëri.";
                }

                // Mbyll deklaratën e regjistrimit
                $shto->close();
            }

            // Mbyll deklaratën e kontrollimit
            $kontrollo->close();

        } catch (Throwable $e) {

            // Shfaq mesazh nëse ndodh ndonjë gabim gjatë regjistrimit
            $mesazhi = "Ndodhi një gabim gjatë regjistrimit. Kontrollo databazën.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="sq">

<head>

    <!-- Përcakton karakteret dhe përshtatjen për pajisje të ndryshme -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Titulli i faqes së regjistrimit -->
    <title>Regjistrohu | Biblioteka Ime</title>

    <!-- Lidhja me CSS për dizajnin e faqes -->
    <link rel="stylesheet" href="style.css">

    <!-- Lidh fontet nga Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@500;700&display=swap" rel="stylesheet">

    <!-- Lidhja me temën kryesore CSS -->
    <link rel="stylesheet" href="theme.css?v=1">

</head>

<!-- Fillimi i trupit të faqes -->
<body class="auth-page">

<!-- Header: pjesa e sipërme e faqes -->
<header class="main-nav auth-nav">

    <!-- Logoja dhe emri i bibliotekës -->
    <a href="index.php" class="brand-mark">

        <img src="images/logo.png" alt="Logo e Bibliotekës Ime">

        <span>Biblioteka <b>Ime</b></span>

    </a>

    <!-- Menyja e navigimit -->
    <nav class="auth-nav-links">

        <a href="index.php">Ballina</a>

        <!-- Lidhja për faqen e kyçjes -->
        <a href="login.php" class="auth-nav-cta">Kyçu</a>

    </nav>

</header>

<!-- Pjesa kryesore e faqes së regjistrimit -->
<main class="auth-layout">

    <!-- Pjesa informuese dhe përshkruese -->
    <section class="auth-intro">

        <span class="section-kicker">
            BIBLIOTEKA IME · ANËTARËSIM
        </span>

        <!-- Titulli kryesor -->
        <h1>Një llogari.<br><em>Një botë</em> me libra.</h1>

        <!-- Përshkrimi i bibliotekës -->
        <p>
            Krijo llogarinë tënde dhe zbulo koleksionin e bibliotekës,
            ruaj librat që të interesojnë dhe përcilli huazimet.
        </p>

        <!-- Njoftimi për rolin automatik -->
        <div class="auth-note">
            <span>✦</span>
            Regjistrimi i ri krijon automatikisht llogari nxënësi.
        </div>

        <!-- Element dekorativ i faqes -->
        <div class="auth-decoration">
            READ<br>
            EXPLORE<br>
            GROW
        </div>

    </section>

    <!-- Pjesa ku ndodhet formulari i regjistrimit -->
    <section class="auth-form-wrap">

        <!-- Formulari për regjistrimin e përdoruesit -->
        <form class="auth-form-card" method="POST" action="register.php">

            <!-- Titulli dhe përshkrimi i formularit -->
            <div class="auth-form-heading">

                <span class="auth-icon">✦</span>

                <div class="section-kicker">FILLIMI I RI</div>

                <h2>Krijo llogari</h2>

                <p>
                    Plotëso të dhënat për t'u bërë pjesë e bibliotekës.
                </p>

            </div>

            <!-- Shfaq mesazhin nëse ka gabim gjatë regjistrimit -->
            <?php if ($mesazhi !== ""): ?>

                <div class="auth-alert">
                    <?= htmlspecialchars($mesazhi, ENT_QUOTES, 'UTF-8') ?>
                </div>

            <?php endif; ?>

            <!-- Fusha për emrin e plotë -->
            <div class="auth-field">

                <label for="emri">Emri i plotë</label>

                <input
                    type="text"
                    id="emri"
                    name="emri"
                    placeholder="p.sh. Arta Krasniqi"
                    value="<?= htmlspecialchars($emri, ENT_QUOTES, 'UTF-8') ?>"
                    maxlength="100"
                    autocomplete="name"
                    required
                >

            </div>

            <!-- Fusha për emrin e përdoruesit -->
            <div class="auth-field">

                <label for="username">Emri i përdoruesit</label>

                <input
                    type="text"
                    id="username"
                    name="username"
                    placeholder="Zgjedh një username"
                    value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>"
                    maxlength="50"
                    autocomplete="username"
                    required
                >

            </div>

            <!-- Fusha për emailin -->
            <div class="auth-field">

                <label for="email">Email</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="emri@email.com"
                    value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                    maxlength="100"
                    autocomplete="email"
                    required
                >

            </div>

            <!-- Fusha për fjalëkalimin -->
            <div class="auth-field">

                <label for="password">Fjalëkalimi</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Të paktën 8 karaktere"
                    minlength="8"
                    autocomplete="new-password"
                    required
                >

                <!-- Informacion për gjatësinë minimale të fjalëkalimit -->
                <small>Përdor së paku 8 karaktere.</small>

            </div>

            <!-- Shfaq rolin që caktohet automatikisht -->
            <div class="auth-role">
                <span>Roli i llogarisë</span>
                <b>NXËNËS</b>
            </div>

            <!-- Butoni për dërgimin e formularit -->
            <button type="submit" class="auth-submit">
                Krijo llogarinë <span>→</span>
            </button>

            <!-- Lidhja për përdoruesit që kanë llogari ekzistuese -->
            <p class="auth-switch">
                Ke tashmë llogari?
                <a href="login.php">Kyçu këtu</a>
            </p>

        </form>

    </section>

</main>

<!-- Footer: pjesa e poshtme e faqes -->
<footer class="auth-footer">

    <!-- Shfaq vitin aktual dhe të drejtat e bibliotekës -->
    © <?= date("Y") ?> Biblioteka Ime · Të gjitha të drejtat e rezervuara

</footer>

</body>
</html>
