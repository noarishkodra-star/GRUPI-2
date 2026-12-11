
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "db.php";

// Vetëm administratori
if (
    !isset($_SESSION["user_id"]) ||
    strtolower(trim($_SESSION["roli"] ?? "")) !== "administrator"
) {
    http_response_code(403);
    exit("Nuk ke leje për ta hapur këtë faqe.");
}

// CSRF
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$mesazhi = "";
$gabim = "";

function h($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8");
}

// Normalizimi i roleve të vjetra
function normalizoRolin($roli) {
    $roli = strtolower(trim((string)$roli));

    if (in_array($roli, ["nxenes", "nxenes/e", "nxënës", "nxënës/e"], true)) {
        return "nxenes/e";
    }

    if (in_array($roli, ["punetor", "punetor/e", "puntor", "puntor/e", "punëtor", "punëtor/e"], true)) {
        return "punetor/e";
    }

    if ($roli === "administrator") {
        return "administrator";
    }

    return $roli;
}

// Ndryshimi i rolit
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (
        !is_string($token) ||
        !hash_equals($_SESSION["csrf_token"], $token)
    ) {
        $gabim = "Kërkesa nuk është e vlefshme. Rifresko faqen.";

    } else {

        $user_id = (int)($_POST["user_id"] ?? 0);
        $roli = $_POST["roli"] ?? "";

        $roletLejuara = ["nxenes/e", "punetor/e", "administrator"];

        if ($user_id <= 0) {
            $gabim = "Përdoruesi nuk është i vlefshëm.";

        } elseif ($user_id === (int)$_SESSION["user_id"]) {
            $gabim = "Nuk mund ta ndryshosh rolin e llogarisë sate.";

        } elseif (!in_array($roli, $roletLejuara, true)) {
            $gabim = "Roli i zgjedhur nuk është i vlefshëm.";

        } else {

            try {
                $kontrollo = $conn->prepare(
                    "SELECT id FROM users WHERE id = ?"
                );

                $kontrollo->bind_param("i", $user_id);
                $kontrollo->execute();

                $ekziston = $kontrollo->get_result()->num_rows > 0;
                $kontrollo->close();

                if (!$ekziston) {
                    throw new Exception("Përdoruesi nuk u gjet.");
                }

                $stmt = $conn->prepare(
                    "UPDATE users SET roli = ? WHERE id = ?"
                );

                $stmt->bind_param("si", $roli, $user_id);
                $stmt->execute();
                $stmt->close();

                $mesazhi = "Roli u ruajt me sukses.";

            } catch (Throwable $e) {
                $gabim = "Gabim gjatë ndryshimit të rolit. Kontrollo databazën.";
            }
        }
    }
}

// Merr përdoruesit
$perdoruesit = [];

try {
    $rezultati = $conn->query(
        "SELECT id, emri, username, email, roli
         FROM users
         ORDER BY id ASC"
    );

    while ($user = $rezultati->fetch_assoc()) {
        $user["roli_normalizuar"] = normalizoRolin($user["roli"]);
        $perdoruesit[] = $user;
    }

} catch (Throwable $e) {
    exit("Gabim gjatë marrjes së përdoruesve nga databaza.");
}

// Statistikat
$numriNxenesve = 0;
$numriPunetoreve = 0;
$numriAdministratoreve = 0;

foreach ($perdoruesit as $user) {
    if ($user["roli_normalizuar"] === "nxenes/e") {
        $numriNxenesve++;
    } elseif ($user["roli_normalizuar"] === "punetor/e") {
        $numriPunetoreve++;
    } elseif ($user["roli_normalizuar"] === "administrator") {
        $numriAdministratoreve++;
    }
}
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrimi | Biblioteka Ime</title>
    <link rel="stylesheet" href="style.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="theme.css?v=1">
</head>
<body class="dashboard-page admin-users-page">
<header class="main-nav dashboard-nav">
    <a href="index.php" class="brand-mark">
        <img src="images/logo.png" alt="Logo e Bibliotekës Ime">
        <span>Biblioteka <b>Ime</b></span>
    </a>
    <nav class="dashboard-nav-links">
        <a href="index.php">Ballina</a>
        <a href="dashboard.php">Paneli</a>
        <a href="users.php" class="active">Përdoruesit</a>
        <a href="logout.php" class="dashboard-logout">Dil nga llogaria ↗</a>
    </nav>
</header>

<main class="admin-users-main">
    <section class="admin-users-hero">
        <div>
            <span class="section-kicker">BIBLIOTEKA IME · ADMINISTRIM</span>
            <h1>Menaxhimi i<br><em>anëtarëve.</em></h1>
            <p>Kontrollo llogaritë e bibliotekës dhe cakto rolin e duhur për secilin përdorues.</p>
        </div>
        <div class="admin-users-hero-mark"><span>BI</span><small>ADMIN<br>CONTROL</small></div>
    </section>

    <?php if ($mesazhi !== ""): ?>
        <div class="auth-alert success"><?= h($mesazhi) ?></div>
    <?php endif; ?>
    <?php if ($gabim !== ""): ?>
        <div class="auth-alert error"><?= h($gabim) ?></div>
    <?php endif; ?>

    <section class="admin-stats">
        <article class="admin-stat"><span class="admin-stat-icon">♙</span><small>Gjithsej përdorues</small><strong><?= count($perdoruesit) ?></strong></article>
        <article class="admin-stat"><span class="admin-stat-icon">▤</span><small>Nxënës</small><strong><?= $numriNxenesve ?></strong></article>
        <article class="admin-stat"><span class="admin-stat-icon">✦</span><small>Punëtorë</small><strong><?= $numriPunetoreve ?></strong></article>
        <article class="admin-stat"><span class="admin-stat-icon">♜</span><small>Administratorë</small><strong><?= $numriAdministratoreve ?></strong></article>
    </section>

    <section class="admin-users-table-card">
        <div class="admin-table-title">
            <div>
                <span class="section-kicker">LLOGARITË E REGJISTRUARA</span>
                <h2>Lista e përdoruesve</h2>
            </div>
            <span class="admin-total"><?= count($perdoruesit) ?> llogari</span>
        </div>
        <div class="admin-table-scroll">
            <table class="admin-users-table">
                <thead>
                    <tr><th>ID</th><th>Emri</th><th>Username</th><th>Email</th><th>Roli</th><th>Ndrysho rolin</th></tr>
                </thead>
                <tbody>
                <?php if (count($perdoruesit) > 0): ?>
                    <?php foreach ($perdoruesit as $user): ?>
                        <?php
                        $roliAktual = $user["roli_normalizuar"];
                        $klasa = "other";
                        $etiketa = $user["roli"];
                        if ($roliAktual === "administrator") {
                            $klasa = "admin"; $etiketa = "Administrator";
                        } elseif ($roliAktual === "punetor/e") {
                            $klasa = "worker"; $etiketa = "Punëtor/e";
                        } elseif ($roliAktual === "nxenes/e") {
                            $klasa = "student"; $etiketa = "Nxënës";
                        }
                        ?>
                        <tr>
                            <td class="admin-id">#<?= (int)$user["id"] ?></td>
                            <td class="admin-name"><?= h($user["emri"]) ?></td>
                            <td><?= h($user["username"]) ?></td>
                            <td class="admin-email"><?= h($user["email"]) ?></td>
                            <td><span class="admin-role <?= h($klasa) ?>"><?= h($etiketa) ?></span></td>
                            <td>
                                <?php if ((int)$user["id"] === (int)$_SESSION["user_id"]): ?>
                                    <span class="admin-self">Llogaria jote · e mbrojtur</span>
                                <?php else: ?>
                                    <form method="POST" action="users.php" class="admin-role-form">
                                        <input type="hidden" name="csrf_token" value="<?= h($_SESSION["csrf_token"]) ?>">
                                        <input type="hidden" name="user_id" value="<?= (int)$user["id"] ?>">
                                        <select name="roli" required>
                                            <option value="nxenes/e" <?= $roliAktual === "nxenes/e" ? "selected" : "" ?>>Nxënës</option>
                                            <option value="punetor/e" <?= $roliAktual === "punetor/e" ? "selected" : "" ?>>Punëtor/e</option>
                                            <option value="administrator" <?= $roliAktual === "administrator" ? "selected" : "" ?>>Administrator</option>
                                        </select>
                                        <button type="submit">Ruaj</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="admin-empty">Nuk ka përdorues për t'u shfaqur.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
<footer class="auth-footer">© <?= date("Y") ?> Biblioteka Ime · Paneli i administrimit</footer>
</body>
</html>
