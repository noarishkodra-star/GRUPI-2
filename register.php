<?php
// Përfshin lidhjen me databazën nga skedari db.php.
require_once "db.php";

// Variabla që ruan mesazhet e gabimeve ose njoftimet.
$mesazhi = "";

// Variablat që ruajnë të dhënat e përdoruesit.
$emri = "";
$username = "";
$email = "";

// Kontrollon nëse formulari është dërguar me metodën POST.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Merr emrin nga formulari dhe largon hapësirat e panevojshme.
    $emri = trim($_POST["emri"] ?? "");

    // Merr emrin e përdoruesit.
    $username = trim($_POST["username"] ?? "");

    // Merr email-in e përdoruesit.
    $email = trim($_POST["email"] ?? "");

    // Merr fjalëkalimin e shkruar në formular.
    $password = $_POST["password"] ?? "";

    // Çdo llogari e re regjistrohet automatikisht me rolin nxënës.
    $roli = "nxenes/e";

    // Kontrollon nëse ndonjëra nga fushat është lënë bosh.
    if (
        $emri === "" ||
        $username === "" ||
        $email === "" ||
        $password === ""
    ) {
        // Shfaq mesazh nëse nuk janë plotësuar të gjitha fushat.
        $mesazhi = "Plotëso të gjitha fushat.";

    // Kontrollon nëse email-i ka format të vlefshëm.
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mesazhi = "Shkruaj një email të vlefshëm.";

    // Kontrollon nëse fjalëkalimi i ka së paku 8 karaktere.
    } elseif (strlen($password) < 8) {
        $mesazhi = "Fjalëkalimi duhet t'i ketë së paku 8 karaktere.";

    } else {

        // Try përdoret për të kapur gabimet që mund të ndodhin gjatë punës me databazën.
        try {

            // Përgatit një pyetje SQL për të kontrolluar
            // nëse username ose email-i ekziston në databazë.
            $kontrollo = $conn->prepare(
                "SELECT id FROM users WHERE username = ? OR email = ?"
            );

            // Vendos vlerat e username dhe email-it në pyetjen SQL.
            // "ss" tregon se të dy parametrat janë tekst (string).
            $kontrollo->bind_param("ss", $username, $email);

            // Ekzekuton pyetjen SQL.
            $kontrollo->execute();

            // Merr rezultatet e pyetjes.
            $rezultati = $kontrollo->get_result();

            // Kontrollon nëse është gjetur ndonjë përdorues me këto të dhëna.
            if ($rezultati->num_rows > 0) {

                // Nëse username ose email-i ekziston, shfaqet ky mesazh.
                $mesazhi = "Ky username ose email ekziston.";

            } else {

                // Enkripton (hash-on) fjalëkalimin para ruajtjes në databazë.
                // PASSWORD_DEFAULT përdor algoritmin standard të PHP-së.
                $hash = password_hash($password, PASSWORD_DEFAULT);

                // Përgatit pyetjen SQL për regjistrimin e përdoruesit të ri.
                $shto = $conn->prepare(
                    "INSERT INTO users
                    (emri, username, email, password, roli)
                    VALUES (?, ?, ?, ?, ?)"
                );

                // Lidh të dhënat me pesë parametrat e pyetjes SQL.
                // "sssss" tregon se të pesë parametrat janë tekst.
                $shto->bind_param(
                    "sssss",
                    $emri,
                    $username,
                    $email,
                    $hash,
                    $roli
                );

                // Ekzekuton regjistrimin e përdoruesit në databazë.
                if ($shto->execute()) {

                    // Mbyll deklaratat e përgatitura SQL.
                    $shto->close();
                    $kontrollo->close();

                    // Nëse regjistrimi ka sukses, ridrejton përdoruesin te login.php.
                    // Parametri tregon se regjistrimi është kryer me sukses.
                    header("Location: login.php?regjistrimi=sukses");

                    // Ndalon ekzekutimin e mëtejshëm të kodit.
                    exit;

                } else {

                    // Shfaq mesazh nëse regjistrimi nuk është kryer me sukses.
                    $mesazhi = "Regjistrimi dështoi. Provo përsëri.";
                }

                // Mbyll deklaratën e përdorur për regjistrim.
                $shto->close();
            }

            // Mbyll deklaratën e përdorur për kontrollimin e përdoruesit.
            $kontrollo->close();

        // Kap gabimet që mund të ndodhin gjatë procesit të regjistrimit.
        } catch (Throwable $e) {

            // Shfaq mesazh të përgjithshëm për gabimin.
            $mesazhi = "Ndodhi një gabim gjatë regjistrimit. Kontrollo databazën.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <!-- Përcakton kodimin e karaktereve që mbështet edhe shkronjat shqipe. -->
    <meta charset="UTF-8">

    <!-- E bën faqen të përshtatet me madhësinë e ekranit. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Titulli që shfaqet në skedën e shfletuesit. -->
    <title>Regjistrohu - Biblioteka Ime</title>

    <!-- Lidh skedarin CSS për dizajnin e faqes. -->
    <link rel="stylesheet" href="style.css">
</head>

<body>

<!-- HEADER: Pjesa e sipërme e faqes. -->
<header class="topbar">

    <!-- Logoja dhe emri i bibliotekës; klikimi dërgon te ballina. -->
    <a href="index.php" class="brand">

        <!-- Shfaq fotografinë e logos. -->
        <img src="images/logo.png" alt="Biblioteka Ime" class="site-logo">

        <!-- Shfaq emrin e bibliotekës. -->
        <span>Biblioteka Ime</span>
    </a>

    <!-- Menyja e navigimit. -->
    <nav>
        <!-- Lidhja për të shkuar në faqen kryesore. -->
        <a href="index.php">Ballina</a>

        <!-- Lidhja për të shkuar në faqen e kyçjes. -->
        <a href="login.php">Hyr</a>
    </nav>
</header>

<!-- MAIN: Pjesa kryesore ku paraqitet formulari. -->
<main class="auth-container">

    <!-- Formulari për krijimin e një llogarie të re.
         POST përdoret për dërgimin e të dhënave te register.php. -->
    <form class="auth-card" method="POST" action="register.php">

        <!-- Titulli i formularit. -->
        <h1>Krijo llogari</h1>

        <!-- Përshkrimi i formularit. -->
        <p>Regjistrohu në sistemin e bibliotekës.</p>

        <!-- Kontrollon nëse ekziston ndonjë mesazh për përdoruesin. -->
        <?php if ($mesazhi !== ""): ?>

            <!-- Shfaq mesazhin e gabimit. -->
            <div class="message danger">

                <!-- htmlspecialchars mbron shfaqjen e tekstit nga HTML i padëshiruar. -->
                <?= htmlspecialchars($mesazhi, ENT_QUOTES, 'UTF-8') ?>

            </div>
        <?php endif; ?>

        <!-- Etiketa dhe fusha për emrin e plotë. -->
        <label for="emri">Emri i plotë</label>
        <input
            type="text"
            id="emri"
            name="emri"
            placeholder="Shkruaj emrin e plotë"

            <!-- Rikthen emrin e shkruar më parë në rast gabimi. -->
            value="<?= htmlspecialchars($emri, ENT_QUOTES, 'UTF-8') ?>"

            maxlength="100"
            autocomplete="name"
            required
        >

        <!-- Etiketa dhe fusha për emrin e përdoruesit. -->
        <label for="username">Emri i përdoruesit</label>
        <input
            type="text"
            id="username"
            name="username"
            placeholder="Zgjedh username"

            <!-- Rikthen username-in e shkruar më parë. -->
            value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>"

            maxlength="50"
            autocomplete="username"
            required
        >

        <!-- Etiketa dhe fusha për email-in. -->
        <label for="email">Email</label>
        <input
            type="email"
            id="email"
            name="email"
            placeholder="Shkruaj email-in"

            <!-- Rikthen email-in e shkruar më parë. -->
            value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"

            maxlength="100"
            autocomplete="email"
            required
        >

        <!-- Roli caktohet automatikisht si nxënës. -->
        <label>Roli</label>
        <input type="text" value="Nxënës" disabled>

        <!-- Etiketa dhe fusha për fjalëkalimin. -->
        <label for="password">Fjalëkalimi</label>
        <input
            type="password"
            id="password"
            name="password"
            placeholder="Minimum 8 karaktere"
            minlength="8"
            autocomplete="new-password"
            required
        >

        <!-- Butoni që dërgon formularin për regjistrim. -->
        <button type="submit" class="btn">
            Regjistrohu
        </button>

        <!-- Nëse përdoruesi ka llogari, mund të kalojë te faqja e kyçjes. -->
        <p class="auth-link">
            Ke llogari?
            <a href="login.php">Hyr këtu</a>
        </p>

    </form>

</main>

<!-- FOOTER: Pjesa e fundit e faqes. -->
<footer>
    <!-- Shfaq të drejtat e autorit dhe vitin. -->
    <p>© 2026 Biblioteka Ime</p>
</footer>

</body>
</html>
