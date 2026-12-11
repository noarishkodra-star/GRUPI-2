<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "db.php";

$mesazhi = "";
$klasaMesazhit = "";

if (isset($_GET["regjistrimi"]) && $_GET["regjistrimi"] === "sukses") {
    $mesazhi = "Regjistrimi u krye me sukses! Tani mund të kyçesh.";
    $klasaMesazhit = "success";
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "" || $password === "") {
        $mesazhi = "Plotëso username/email dhe fjalëkalimin.";
        $klasaMesazhit = "error";
    } else {
        $stmt = $conn->prepare(
            "SELECT id, emri, username, password, roli
             FROM users
             WHERE username = ? OR email = ?
             LIMIT 1"
        );

        if ($stmt) {
            $stmt->bind_param("ss", $username, $username);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();

            if ($user && password_verify($password, $user["password"])) {
                session_regenerate_id(true);
                $_SESSION["user_id"] = (int)$user["id"];
                $_SESSION["emri"] = $user["emri"];
                $_SESSION["username"] = $user["username"];
                $_SESSION["roli"] = $user["roli"];

                $stmt->close();
                header("Location: dashboard.php");
                exit;
            }

            $stmt->close();
        }

        $mesazhi = "Të dhënat e kyçjes nuk janë të sakta.";
        $klasaMesazhit = "error";
    }
}
?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kyçu | Biblioteka Ime</title>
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
        <a href="register.php" class="auth-nav-cta">Regjistrohu</a>
    </nav>
</header>

<main class="auth-layout">
    <section class="auth-intro">
        <span class="section-kicker">BIBLIOTEKA IME · MIRË SE U KTHEVE</span>
        <h1>Vazhdo aty<br>ku <em>e le.</em></h1>
        <p>Kyçu në llogarinë tënde për të eksploruar librat, për të menaxhuar huazimet dhe për të vazhduar udhëtimin tënd me dije.</p>
        <div class="auth-note"><span>✦</span> Një vend për histori të reja, ide të mëdha dhe zbulime të përditshme.</div>
        <div class="auth-decoration">READ<br>EXPLORE<br>GROW</div>
    </section>

    <section class="auth-form-wrap">
        <form class="auth-form-card" method="POST" action="login.php">
            <div class="auth-form-heading">
                <span class="auth-icon">✦</span>
                <div class="section-kicker">HYR NË HAPËSIRËN TËNDE</div>
                <h2>Mirë se u ktheve</h2>
                <p>Shkruaj të dhënat e llogarisë për të vazhduar.</p>
            </div>

            <?php if ($mesazhi !== ""): ?>
                <div class="auth-alert <?= htmlspecialchars($klasaMesazhit, ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars($mesazhi, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <div class="auth-field">
                <label for="username">Username ose email</label>
                <input type="text" id="username" name="username"
                       placeholder="Shkruaj username ose email"
                       value="<?= htmlspecialchars($_POST["username"] ?? "", ENT_QUOTES, 'UTF-8') ?>"
                       autocomplete="username" required>
            </div>
            <div class="auth-field">
                <label for="password">Fjalëkalimi</label>
                <input type="password" id="password" name="password"
                       placeholder="Shkruaj fjalëkalimin"
                       autocomplete="current-password" required>
            </div>
            <button type="submit" class="auth-submit">Kyçu në llogari <span>→</span></button>
            <p class="auth-switch">Nuk ke ende llogari? <a href="register.php">Regjistrohu këtu</a></p>
        </form>
    </section>
</main>
<footer class="auth-footer">© <?= date("Y") ?> Biblioteka Ime · Të gjitha të drejtat e rezervuara</footer>
</body>
</html>
