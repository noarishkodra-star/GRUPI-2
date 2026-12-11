<?php
require_once "db.php";

$mesazhi = "";
$emri = "";
$username = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $emri = trim($_POST["emri"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $roli = "nxenes/e";

    if ($emri === "" || $username === "" || $email === "" || $password === "") {
        $mesazhi = "Plotëso të gjitha fushat.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mesazhi = "Shkruaj një email të vlefshëm.";
    } elseif (strlen($password) < 8) {
        $mesazhi = "Fjalëkalimi duhet t'i ketë së paku 8 karaktere.";
    } else {
        try {
            $kontrollo = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $kontrollo->bind_param("ss", $username, $email);
            $kontrollo->execute();
            $rezultati = $kontrollo->get_result();

            if ($rezultati->num_rows > 0) {
                $mesazhi = "Ky username ose email ekziston.";
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $shto = $conn->prepare(
                    "INSERT INTO users (emri, username, email, password, roli) VALUES (?, ?, ?, ?, ?)"
                );
                $shto->bind_param("sssss", $emri, $username, $email, $hash, $roli);

                if ($shto->execute()) {
                    $shto->close();
                    $kontrollo->close();
                    header("Location: login.php?regjistrimi=sukses");
                    exit;
                } else {
                    $mesazhi = "Regjistrimi dështoi. Provo përsëri.";
                }
                $shto->close();
            }
            $kontrollo->close();
        } catch (Throwable $e) {
            $mesazhi = "Ndodhi një gabim gjatë regjistrimit. Kontrollo databazën.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Regjistrohu | Biblioteka Ime</title>
    <link rel="stylesheet" href="style.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="theme.css?v=1">
</head>
<body class="auth-page">
<header class="main-nav auth-nav">
    <a href="index.php" class="brand-mark">
        <img src="images/logo.png" alt="Logo e Bibliotekës Ime">
        <span>Biblioteka <b>Ime</b></span>
    </a>
    <nav class="auth-nav-links">
        <a href="index.php">Ballina</a>
        <a href="login.php" class="auth-nav-cta">Kyçu</a>
    </nav>
</header>

<main class="auth-layout">
    <section class="auth-intro">
        <span class="section-kicker">BIBLIOTEKA IME · ANËTARËSIM</span>
        <h1>Një llogari.<br><em>Një botë</em> me libra.</h1>
        <p>Krijo llogarinë tënde dhe zbulo koleksionin e bibliotekës, ruaj librat që të interesojnë dhe përcilli huazimet.</p>
        <div class="auth-note"><span>✦</span> Regjistrimi i ri krijon automatikisht llogari nxënësi.</div>
        <div class="auth-decoration">READ<br>EXPLORE<br>GROW</div>
    </section>

    <section class="auth-form-wrap">
        <form class="auth-form-card" method="POST" action="register.php">
            <div class="auth-form-heading">
                <span class="auth-icon">✦</span>
                <div class="section-kicker">FILLIMI I RI</div>
                <h2>Krijo llogari</h2>
                <p>Plotëso të dhënat për t'u bërë pjesë e bibliotekës.</p>
            </div>

            <?php if ($mesazhi !== ""): ?>
                <div class="auth-alert"><?= htmlspecialchars($mesazhi, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <div class="auth-field">
                <label for="emri">Emri i plotë</label>
                <input type="text" id="emri" name="emri" placeholder="p.sh. Arta Krasniqi"
                       value="<?= htmlspecialchars($emri, ENT_QUOTES, 'UTF-8') ?>"
                       maxlength="100" autocomplete="name" required>
            </div>
            <div class="auth-field">
                <label for="username">Emri i përdoruesit</label>
                <input type="text" id="username" name="username" placeholder="Zgjedh një username"
                       value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>"
                       maxlength="50" autocomplete="username" required>
            </div>
            <div class="auth-field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="emri@email.com"
                       value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                       maxlength="100" autocomplete="email" required>
            </div>
            <div class="auth-field">
                <label for="password">Fjalëkalimi</label>
                <input type="password" id="password" name="password" placeholder="Të paktën 8 karaktere"
                       minlength="8" autocomplete="new-password" required>
                <small>Përdor së paku 8 karaktere.</small>
            </div>
            <div class="auth-role"><span>Roli i llogarisë</span><b>NXËNËS</b></div>
            <button type="submit" class="auth-submit">Krijo llogarinë <span>→</span></button>
            <p class="auth-switch">Ke tashmë llogari? <a href="login.php">Kyçu këtu</a></p>
        </form>
    </section>
</main>
<footer class="auth-footer">© <?= date("Y") ?> Biblioteka Ime · Të gjitha të drejtat e rezervuara</footer>
</body>
</html>
