
<?php

// Kontrollon nëse sesioni është aktiv. Nëse jo, e fillon atë.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Lidhja me databazën
require_once "db.php";

// Kontrollon nëse përdoruesi është i kyçur dhe nëse ka rolin administrator
// Nëse nuk i plotëson kushtet, nuk lejohet hyrja në këtë faqe.
if (
    !isset($_SESSION["user_id"]) ||
    strtolower(trim($_SESSION["roli"] ?? "")) !== "administrator"
) {
    // Kthen kodin HTTP 403 (Qasja e ndaluar)
    http_response_code(403);
    exit("Nuk ke leje për ta hapur këtë faqe.");
}

// Krijon një token CSRF nëse nuk ekziston.
// Ky token mbron formularët nga kërkesat e paautorizuara.
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Inicializimi i mesazheve
$mesazhi = "";
$gabim = "";

// Funksioni për sigurinë e tekstit
function h($v) {
    // Parandalon ekzekutimin e kodeve të dëmshme HTML
    return htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8");
}

// Funksioni për normalizimin e roleve të përdoruesve
// Rregullon emërtimet e ndryshme të roleve të vjetra.
function normalizoRolin($roli) {

    // Shndërron rolin në shkronja të vogla dhe largon hapësirat
    $roli = strtolower(trim((string)$roli));

    // Kontrollon nëse përdoruesi është nxënës
    if (in_array($roli, ["nxenes", "nxenes/e", "nxënës", "nxënës/e"], true)) {
        return "nxenes/e";
    }

    // Kontrollon nëse përdoruesi është punëtor
    if (in_array($roli, ["punetor", "punetor/e", "puntor", "puntor/e", "punëtor", "punëtor/e"], true)) {
        return "punetor/e";
    }

    // Kontrollon nëse përdoruesi është administrator
    if ($roli === "administrator") {
        return "administrator";
    }

    // Nëse nuk përputhet me asnjë rol, e kthen rolin origjinal
    return $roli;
}

// Kontrollon nëse është dërguar formulari për ndryshimin e rolit
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Merr tokenin CSRF nga formulari
    $token = $_POST["csrf_token"] ?? "";

    // Kontrollon nëse tokeni është i vlefshëm
    if (
        !is_string($token) ||
        !hash_equals($_SESSION["csrf_token"], $token)
    ) {
        $gabim = "Kërkesa nuk është e vlefshme. Rifresko faqen.";

    } else {

        // Merr ID-në e përdoruesit dhe rolin e ri nga formulari
        $user_id = (int)($_POST["user_id"] ?? 0);
        $roli = $_POST["roli"] ?? "";

        // Përcakton rolet që lejohen të caktohen
        $roletLejuara = ["nxenes/e", "punetor/e", "administrator"];

        // Kontrollon nëse ID-ja është e vlefshme
        if ($user_id <= 0) {
            $gabim = "Përdoruesi nuk është i vlefshëm.";

        // Administratori nuk mund ta ndryshojë rolin e llogarisë së vet
        } elseif ($user_id === (int)$_SESSION["user_id"]) {
            $gabim = "Nuk mund ta ndryshosh rolin e llogarisë sate.";

        // Kontrollon nëse roli i zgjedhur është në listën e lejuar
        } elseif (!in_array($roli, $roletLejuara, true)) {
            $gabim = "Roli i zgjedhur nuk është i vlefshëm.";

        } else {

            try {

                // Kontrollon nëse përdoruesi ekziston në databazë
                $kontrollo = $conn->prepare(
                    "SELECT id FROM users WHERE id = ?"
                );

                // Lidh ID-në me pyetjen SQL
                $kontrollo->bind_param("i", $user_id);
                $kontrollo->execute();

                // Kontrollon nëse është gjetur përdoruesi
                $ekziston = $kontrollo->get_result()->num_rows > 0;
                $kontrollo->close();

                // Nëse përdoruesi nuk ekziston, shfaq gabim
                if (!$ekziston) {
                    throw new Exception("Përdoruesi nuk u gjet.");
                }

                // Përgatit pyetjen SQL për ndryshimin e rolit
                $stmt = $conn->prepare(
                    "UPDATE users SET roli = ? WHERE id = ?"
                );

                // Lidh rolin e ri dhe ID-në e përdoruesit
                $stmt->bind_param("si", $roli, $user_id);

                // Ekzekuton ndryshimin në databazë
                $stmt->execute();
                $stmt->close();

                // Mesazh nëse ndryshimi është kryer me sukses
                $mesazhi = "Roli u ruajt me sukses.";

            } catch (Throwable $e) {

                // Shfaq mesazh nëse ndodh ndonjë gabim
                $gabim = "Gabim gjatë ndryshimit të rolit. Kontrollo databazën.";
            }
        }
    }
}

// Krijon një listë bosh për përdoruesit
$perdoruesit = [];

try {

    // Merr të gjithë përdoruesit nga tabela users
    // Renditja bëhet sipas ID-së në rritje.
    $rezultati = $conn->query(
        "SELECT id, emri, username, email, roli
         FROM users
         ORDER BY id ASC"
    );

    // Kalon nëpër secilin përdorues të databazës
    while ($user = $rezultati->fetch_assoc()) {

        // Normalizon rolin e përdoruesit
        $user["roli_normalizuar"] = normalizoRolin($user["roli"]);

        // Shton përdoruesin në listë
        $perdoruesit[] = $user;
    }

} catch (Throwable $e) {

    // Në rast gabimi, ndalon programin dhe shfaq mesazhin
    exit("Gabim gjatë marrjes së përdoruesve nga databaza.");
}

// Inicializimi i statistikave
$numriNxenesve = 0;
$numriPunetoreve = 0;
$numriAdministratoreve = 0;

// Kalon nëpër të gjithë përdoruesit për të numëruar rolet
foreach ($perdoruesit as $user) {

    // Numëron nxënësit
    if ($user["roli_normalizuar"] === "nxenes/e") {
        $numriNxenesve++;

    // Numëron punëtorët
    } elseif ($user["roli_normalizuar"] === "punetor/e") {
        $numriPunetoreve++;

    // Numëron administratorët
    } elseif ($user["roli_normalizuar"] === "administrator") {
        $numriAdministratoreve++;
    }
}
?>

<!DOCTYPE html>
<html lang="sq">

<head>

    <!-- Përcakton karakteret dhe përshtatjen për telefona -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Titulli i faqes -->
    <title>Administrimi | Biblioteka Ime</title>

    <!-- Lidhja me CSS për dizajnin -->
    <link rel="stylesheet" href="style.css">

    <!-- Lidh fontet nga Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@500;700&display=swap" rel="stylesheet">

    <!-- Lidhja me temën kryesore CSS -->
    <link rel="stylesheet" href="theme.css?v=1">

</head>

<!-- Fillimi i trupit të faqes -->
<body class="dashboard-page admin-users-page">

<!-- Header: pjesa e sipërme e faqes -->
<header class="main-nav dashboard-nav">

    <!-- Logoja dhe emri i bibliotekës -->
    <a href="index.php" class="brand-mark">

        <img src="images/logo.png" alt="Logo e Bibliotekës Ime">

        <span>Biblioteka <b>Ime</b></span>

    </a>

    <!-- Menyja e navigimit -->
    <nav class="dashboard-nav-links">

        <a href="index.php">Ballina</a>

        <a href="dashboard.php">Paneli</a>

        <!-- Faqja aktuale e përdoruesve -->
        <a href="users.php" class="active">Përdoruesit</a>

        <!-- Butoni për daljen nga llogaria -->
        <a href="logout.php" class="dashboard-logout">
            Dil nga llogaria ↗
        </a>

    </nav>

</header>

<!-- Pjesa kryesore e panelit të administratorit -->
<main class="admin-users-main">

    <!-- Titulli dhe përshkrimi i faqes -->
    <section class="admin-users-hero">

        <div>

            <span class="section-kicker">
                BIBLIOTEKA IME · ADMINISTRIM
            </span>

            <h1>Menaxhimi i<br><em>anëtarëve.</em></h1>

            <p>
                Kontrollo llogaritë e bibliotekës dhe cakto rolin e duhur për secilin përdorues.
            </p>

        </div>

        <!-- Logoja dekorative e panelit -->
        <div class="admin-users-hero-mark">
            <span>BI</span>
            <small>ADMIN<br>CONTROL</small>
        </div>

    </section>

    <!-- Shfaq mesazhin e suksesit nëse ekziston -->
    <?php if ($mesazhi !== ""): ?>

        <div class="auth-alert success">
            <?= h($mesazhi) ?>
        </div>

    <?php endif; ?>

    <!-- Shfaq mesazhin e gabimit nëse ekziston -->
    <?php if ($gabim !== ""): ?>

        <div class="auth-alert error">
            <?= h($gabim) ?>
        </div>

    <?php endif; ?>

    <!-- Seksioni i statistikave të përdoruesve -->
    <section class="admin-stats">

        <!-- Numri i përgjithshëm i përdoruesve -->
        <article class="admin-stat">
            <span class="admin-stat-icon">♙</span>
            <small>Gjithsej përdorues</small>
            <strong><?= count($perdoruesit) ?></strong>
        </article>

        <!-- Numri i nxënësve -->
        <article class="admin-stat">
            <span class="admin-stat-icon">▤</span>
            <small>Nxënës</small>
            <strong><?= $numriNxenesve ?></strong>
        </article>

        <!-- Numri i punëtorëve -->
        <article class="admin-stat">
            <span class="admin-stat-icon">✦</span>
            <small>Punëtorë</small>
            <strong><?= $numriPunetoreve ?></strong>
        </article>

        <!-- Numri i administratorëve -->
        <article class="admin-stat">
            <span class="admin-stat-icon">♜</span>
            <small>Administratorë</small>
            <strong><?= $numriAdministratoreve ?></strong>
        </article>

    </section>

    <!-- Seksioni ku shfaqet tabela e përdoruesve -->
    <section class="admin-users-table-card">

        <div class="admin-table-title">

            <div>

                <span class="section-kicker">
                    LLOGARITË E REGJISTRUARA
                </span>

                <h2>Lista e përdoruesve</h2>

            </div>

            <!-- Shfaq numrin e përgjithshëm të llogarive -->
            <span class="admin-total">
                <?= count($perdoruesit) ?> llogari
            </span>

        </div>

        <!-- Mundëson lëvizjen horizontale të tabelës -->
        <div class="admin-table-scroll">

            <!-- Tabela me të dhënat e përdoruesve -->
            <table class="admin-users-table">

                <!-- Titujt e kolonave -->
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Emri</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Roli</th>
                        <th>Ndrysho rolin</th>
                    </tr>
                </thead>

                <!-- Përmbajtja e tabelës -->
                <tbody>

                <!-- Kontrollon nëse ekzistojnë përdorues -->
                <?php if (count($perdoruesit) > 0): ?>

                    <!-- Cikli që shfaq secilin përdorues në tabelë -->
                    <?php foreach ($perdoruesit as $user): ?>

                        <?php

                        // Merr rolin e normalizuar të përdoruesit
                        $roliAktual = $user["roli_normalizuar"];

                        // Vlerat fillestare për klasën dhe emërtimin e rolit
                        $klasa = "other";
                        $etiketa = $user["roli"];

                        // Nëse është administrator, cakton klasën përkatëse
                        if ($roliAktual === "administrator") {
                            $klasa = "admin";
                            $etiketa = "Administrator";

                        // Nëse është punëtor, cakton klasën përkatëse
                        } elseif ($roliAktual === "punetor/e") {
                            $klasa = "worker";
                            $etiketa = "Punëtor/e";

                        // Nëse është nxënës, cakton klasën përkatëse
                        } elseif ($roliAktual === "nxenes/e") {
                            $klasa = "student";
                            $etiketa = "Nxënës";
                        }

                        ?>

                        <!-- Rreshti i përdoruesit në tabelë -->
                        <tr>

                            <!-- ID-ja e përdoruesit -->
                            <td class="admin-id">
                                #<?= (int)$user["id"] ?>
                            </td>

                            <!-- Emri i përdoruesit -->
                            <td class="admin-name">
                                <?= h($user["emri"]) ?>
                            </td>

                            <!-- Username i përdoruesit -->
                            <td>
                                <?= h($user["username"]) ?>
                            </td>

                            <!-- Email-i i përdoruesit -->
                            <td class="admin-email">
                                <?= h($user["email"]) ?>
                            </td>

                            <!-- Shfaq rolin me klasën përkatëse CSS -->
                            <td>
                                <span class="admin-role <?= h($klasa) ?>">
                                    <?= h($etiketa) ?>
                                </span>
                            </td>

                            <!-- Pjesa për ndryshimin e rolit -->
                            <td>

                                <!-- Kontrollon nëse është llogaria e administratorit aktual -->
                                <?php if ((int)$user["id"] === (int)$_SESSION["user_id"]): ?>

                                    <!-- Nuk lejohet ndryshimi i rolit të llogarisë së vet -->
                                    <span class="admin-self">
                                        Llogaria jote · e mbrojtur
                                    </span>

                                <?php else: ?>

                                    <!-- Formulari për ndryshimin e rolit -->
                                    <form method="POST" action="users.php" class="admin-role-form">

                                        <!-- Tokeni për sigurinë e formularit -->
                                        <input type="hidden" name="csrf_token" value="<?= h($_SESSION["csrf_token"]) ?>">

                                        <!-- ID-ja e përdoruesit që do të ndryshohet -->
                                        <input type="hidden" name="user_id" value="<?= (int)$user["id"] ?>">

                                        <!-- Lista për zgjedhjen e rolit të ri -->
                                        <select name="roli" required>

                                            <!-- Opsioni për nxënës -->
                                            <option value="nxenes/e" <?= $roliAktual === "nxenes/e" ? "selected" : "" ?>>
                                                Nxënës
                                            </option>

                                            <!-- Opsioni për punëtor -->
                                            <option value="punetor/e" <?= $roliAktual === "punetor/e" ? "selected" : "" ?>>
                                                Punëtor/e
                                            </option>

                                            <!-- Opsioni për administrator -->
                                            <option value="administrator" <?= $roliAktual === "administrator" ? "selected" : "" ?>>
                                                Administrator
                                            </option>

                                        </select>

                                        <!-- Butoni që ruan rolin e ri -->
                                        <button type="submit">Ruaj</button>

                                    </form>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <!-- Nëse nuk ka asnjë përdorues -->
                <?php else: ?>

                    <tr>
                        <td colspan="6" class="admin-empty">
                            Nuk ka përdorues për t'u shfaqur.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

<!-- Footer: pjesa e poshtme e faqes -->
<footer class="auth-footer">

    <!-- Shfaq vitin aktual dhe emrin e bibliotekës -->
    © <?= date("Y") ?> Biblioteka Ime · Paneli i administrimit

</footer>

</body>
</html>
