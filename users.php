
<?php
// Kontrollojmë nëse sesioni është aktiv.
// Nëse nuk është, e fillojmë atë.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Përfshijmë lidhjen me databazën.
require_once "db.php";

// Kontrollojmë nëse përdoruesi është administrator.
// Vetëm administratori mund ta hapë këtë faqe.
if (
    !isset($_SESSION["user_id"]) ||
    strtolower(trim($_SESSION["roli"] ?? "")) !== "administrator"
) {
    // Nëse nuk ka leje, kthejmë gabimin 403.
    http_response_code(403);
    exit("Nuk ke leje për ta hapur këtë faqe.");
}

// Krijojmë një token CSRF për mbrojtjen e formularëve.
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Variablat për mesazhet e suksesit dhe gabimit.
$mesazhi = "";
$gabim = "";

// Funksion për mbrojtjen e të dhënave gjatë shfaqjes në HTML.
function h($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8");
}

// Funksion për normalizimin e roleve të përdoruesve.
// Bashkon format e ndryshme të shkrimit në një emërtim të vetëm.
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

// Kontrollojmë nëse formulari është dërguar me metodën POST.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Marrim tokenin CSRF nga formulari.
    $token = $_POST["csrf_token"] ?? "";

    // Kontrollojmë nëse tokeni është i vlefshëm.
    if (
        !is_string($token) ||
        !hash_equals($_SESSION["csrf_token"], $token)
    ) {
        $gabim = "Kërkesa nuk është e vlefshme. Rifresko faqen.";

    } else {

        // Marrim ID-në dhe rolin e ri nga formulari.
        $user_id = (int)($_POST["user_id"] ?? 0);
        $roli = $_POST["roli"] ?? "";

        // Përcaktojmë rolet që lejohen në sistem.
        $roletLejuara = ["nxenes/e", "punetor/e", "administrator"];

        // Kontrollojmë nëse ID-ja është e vlefshme.
        if ($user_id <= 0) {
            $gabim = "Përdoruesi nuk është i vlefshëm.";

        // Nuk lejojmë administratorin të ndryshojë rolin e vet.
        } elseif ($user_id === (int)$_SESSION["user_id"]) {
            $gabim = "Nuk mund ta ndryshosh rolin e llogarisë sate.";

        // Kontrollojmë nëse roli i zgjedhur lejohet.
        } elseif (!in_array($roli, $roletLejuara, true)) {
            $gabim = "Roli i zgjedhur nuk është i vlefshëm.";

        } else {

            try {
                // Përgatitim pyetjen për të kontrolluar përdoruesin.
                $kontrollo = $conn->prepare(
                    "SELECT id FROM users WHERE id = ?"
                );

                // Vendosim ID-në në pyetjen SQL.
                $kontrollo->bind_param("i", $user_id);
                $kontrollo->execute();

                // Kontrollojmë nëse përdoruesi ekziston.
                $ekziston = $kontrollo->get_result()->num_rows > 0;
                $kontrollo->close();

                // Nëse përdoruesi nuk ekziston, shfaqim gabim.
                if (!$ekziston) {
                    throw new Exception("Përdoruesi nuk u gjet.");
                }

                // Përgatitim pyetjen SQL për ndryshimin e rolit.
                $stmt = $conn->prepare(
                    "UPDATE users SET roli = ? WHERE id = ?"
                );

                // Lidhim rolin dhe ID-në me pyetjen SQL.
                $stmt->bind_param("si", $roli, $user_id);
                $stmt->execute();
                $stmt->close();

                // Mesazh nëse ndryshimi realizohet me sukses.
                $mesazhi = "Roli u ruajt me sukses.";

            } catch (Throwable $e) {
                // Kapim gabimet që mund të ndodhin gjatë procesit.
                $gabim = "Gabim gjatë ndryshimit të rolit. Kontrollo databazën.";
            }
        }
    }
}

// Krijojmë një array ku do të ruhen përdoruesit.
$perdoruesit = [];

try {
    // Marrim të dhënat e përdoruesve nga tabela users.
    $rezultati = $conn->query(
        "SELECT id, emri, username, email, roli
         FROM users
         ORDER BY id ASC"
    );

    // Kalojmë nëpër çdo përdorues dhe i ruajmë të dhënat.
    while ($user = $rezultati->fetch_assoc()) {

        // Normalizojmë rolin e secilit përdorues.
        $user["roli_normalizuar"] = normalizoRolin($user["roli"]);

        // Shtojmë përdoruesin në array.
        $perdoruesit[] = $user;
    }

} catch (Throwable $e) {
    // Shfaqim gabim nëse nuk mund të marrim të dhënat.
    exit("Gabim gjatë marrjes së përdoruesve nga databaza.");
}

// Inicializojmë variablat për statistikat.
$numriNxenesve = 0;
$numriPunetoreve = 0;
$numriAdministratoreve = 0;

// Numërojmë përdoruesit sipas roleve të tyre.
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
    <!-- Përcaktojmë karakteret dhe përshtatjen për pajisje të ndryshme. -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Titulli që shfaqet në shfletues. -->
    <title>Menaxhimi i përdoruesve | Biblioteka Ime</title>

    <style>
        /* Heqim hapësirat e parazgjedhura dhe rregullojmë elementet. */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        /* Dizajni kryesor i faqes. */
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f1f5fa;
            color: #24344d;
        }

        /* Pjesa e sipërme e faqes (header). */
        .main-header {
            background: linear-gradient(110deg, #102b50, #173f78);
            min-height: 85px;
            padding: 15px 6%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            box-shadow: 0 4px 20px rgba(10, 35, 70, .15);
        }

        /* Logoja dhe emri i bibliotekës. */
        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            color: white;
            text-decoration: none;
        }

        .brand-icon {
            width: 48px;
            height: 48px;
            border: 2px solid #d6b76b;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 25px;
        }

        .brand h2 {
            font-size: 21px;
        }

        /* Rregullimi i navigimit. */
        .header-nav {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .header-nav a {
            color: white;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            padding: 11px 17px;
            border-radius: 8px;
        }

        /* Efekti kur kalojmë mbi lidhjet. */
        .header-nav a:hover {
            background: rgba(255,255,255,.12);
            color: #e8cd8b;
        }

        /* Dizajni i butonit për dalje. */
        .header-nav .logout {
            background: #d6b76b;
            color: #173b70;
        }

        /* Hapësira kryesore e përmbajtjes. */
        .users-page {
            width: 92%;
            max-width: 1250px;
            margin: 40px auto;
        }

        /* Titulli dhe përshkrimi i faqes. */
        .page-heading {
            margin-bottom: 28px;
        }

        .page-heading h1 {
            color: #173b70;
            font-size: 30px;
            margin-bottom: 9px;
        }

        .page-heading p {
            color: #718096;
            line-height: 1.6;
        }

        /* Vija dekorative nën titull. */
        .heading-line {
            width: 65px;
            height: 4px;
            background: #d6b76b;
            border-radius: 5px;
            margin-top: 15px;
        }

        /* Organizimi i katër kartelave statistikore. */
        .stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
            margin-bottom: 30px;
        }

        /* Dizajni i kartelave statistikore. */
        .stat-card {
            background: white;
            padding: 23px;
            border-radius: 14px;
            border: 1px solid #e5eaf1;
            box-shadow: 0 5px 20px rgba(20,50,90,.04);
        }

        .stat-icon {
            font-size: 25px;
            margin-bottom: 14px;
        }

        .stat-card span {
            display: block;
            color: #718096;
            font-size: 13px;
            margin-bottom: 9px;
        }

        .stat-card strong {
            color: #173b70;
            font-size: 29px;
        }

        /* Dizajni i mesazheve të suksesit dhe gabimit. */
        .notice {
            padding: 15px 18px;
            border-radius: 10px;
            margin-bottom: 22px;
            font-weight: 600;
        }

        .success {
            background: #e4f6eb;
            color: #19723b;
        }

        .error {
            background: #fff0ef;
            color: #b83232;
        }

        /* Kartela ku vendoset tabela. */
        .table-card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 5px 25px rgba(20,50,90,.06);
            border: 1px solid #e5eaf1;
        }

        /* Titulli mbi tabelë. */
        .table-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 22px;
        }

        .table-heading h2 {
            color: #173b70;
            font-size: 20px;
        }

        /* Etiketa që tregon numrin e përdoruesve. */
        .user-count {
            background: #eaf1fc;
            color: #24518b;
            padding: 8px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        /* Mundëson lëvizjen horizontale të tabelës. */
        .table-wrap {
            overflow-x: auto;
            border: 1px solid #e7ecf3;
            border-radius: 11px;
        }

        /* Dizajni i përgjithshëm i tabelës. */
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        /* Pjesa e titujve të kolonave. */
        thead {
            background: #173b70;
            color: white;
        }

        th, td {
            padding: 16px 15px;
            text-align: left;
            border-bottom: 1px solid #edf0f5;
            font-size: 14px;
        }

        th {
            font-size: 12px;
            text-transform: uppercase;
        }

        /* Ndryshimi i ngjyrës kur kalojmë mbi një rresht. */
        tbody tr:hover {
            background: #f3f7fd;
        }

        .user-id {
            color: #8290a4;
            font-weight: bold;
        }

        .user-name {
            color: #173b70;
            font-weight: 700;
        }

        .user-email {
            color: #718096;
        }

        /* Etiketat që tregojnë rolin e përdoruesit. */
        .role-badge {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
        }

        /* Ngjyra të ndryshme për secilin rol. */
        .admin {
            background: #eee9ff;
            color: #6941a5;
        }

        .worker {
            background: #fff0db;
            color: #a56816;
        }

        .student {
            background: #e1efff;
            color: #245ca0;
        }

        .other {
            background: #eeeeee;
            color: #555555;
        }

        /* Organizimi i formularit për ndryshimin e rolit. */
        .role-form {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        /* Dizajni i listës për zgjedhjen e rolit. */
        .role-form select {
            min-width: 135px;
            padding: 10px 12px;
            border: 1px solid #d9e2ee;
            border-radius: 8px;
            background: #f8faff;
            color: #24466e;
            font-size: 13px;
        }

        /* Dizajni i butonit për ruajtje. */
        .save-btn {
            padding: 10px 17px;
            border: none;
            border-radius: 8px;
            background: #173b70;
            color: white;
            font-weight: bold;
            cursor: pointer;
            transition: .3s;
        }

        /* Efekti gjatë kalimit mbi butonin. */
        .save-btn:hover {
            background: #d6b76b;
            color: #173b70;
        }

        /* Njoftimi që tregon llogarinë e administratorit. */
        .own-account {
            background: #f0f2f5;
            color: #68778b;
            padding: 9px 12px;
            border-radius: 8px;
            font-size: 12px;
        }

        /* Mesazhi kur nuk ka përdorues. */
        .empty-message {
            padding: 35px;
            text-align: center;
            color: #718096;
        }

        /* Dizajni i fundit të faqes (footer). */
        footer {
            margin-top: 55px;
            padding: 25px 15px;
            background: #102b50;
            color: white;
            text-align: center;
            font-size: 13px;
        }

        /* Përshtatja për ekrane më të vogla se 950px. */
        @media(max-width: 950px) {
            .stats {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        /* Përshtatja për telefona mobilë. */
        @media(max-width: 600px) {
            .main-header {
                padding: 15px 5%;
            }

            .users-page {
                width: 94%;
                margin: 25px auto;
            }

            .page-heading h1 {
                font-size: 24px;
            }

            .stats {
                gap: 10px;
            }

            .stat-card {
                padding: 16px;
            }

            .stat-card strong {
                font-size: 24px;
            }

            .table-card {
                padding: 15px 10px;
            }
        }
    </style>
</head>

<body>

<!-- Header: logoja dhe lidhjet kryesore të navigimit. -->
<header class="main-header">

    <a href="index.php" class="brand">
        <div class="brand-icon">📚</div>
        <h2>Biblioteka Ime</h2>
    </a>

    <!-- Lidhjet për panelin, ballinën dhe daljen nga llogaria. -->
    <nav class="header-nav">
        <a href="dashboard.php">Paneli</a>
        <a href="index.php">Ballina</a>
        <a href="logout.php" class="logout">Dil ↗</a>
    </nav>

</header>

<!-- Pjesa kryesore e faqes. -->
<main class="users-page">

    <!-- Titulli dhe përshkrimi i funksionit të faqes. -->
    <section class="page-heading">
        <h1>Menaxhimi i përdoruesve</h1>
        <p>Menaxho llogaritë dhe rolet e përdoruesve të bibliotekës.</p>
        <div class="heading-line"></div>
    </section>

    <!-- Shfaqim mesazhin nëse ndryshimi është kryer me sukses. -->
    <?php if ($mesazhi !== ""): ?>
        <div class="notice success">✅ <?= h($mesazhi) ?></div>
    <?php endif; ?>

    <!-- Shfaqim mesazhin nëse ka ndodhur ndonjë gabim. -->
    <?php if ($gabim !== ""): ?>
        <div class="notice error">⚠️ <?= h($gabim) ?></div>
    <?php endif; ?>

    <!-- Seksioni me statistikat e përdoruesve. -->
    <section class="stats">

        <!-- Numri i përgjithshëm i përdoruesve. -->
        <div class="stat-card">
            <div class="stat-icon">👥</div>
            <span>Gjithsej përdorues</span>
            <strong><?= count($perdoruesit) ?></strong>
        </div>

        <!-- Numri i nxënësve. -->
        <div class="stat-card">
            <div class="stat-icon">🎓</div>
            <span>Nxënës</span>
            <strong><?= $numriNxenesve ?></strong>
        </div>

        <!-- Numri i punëtorëve. -->
        <div class="stat-card">
            <div class="stat-icon">👨‍💼</div>
            <span>Punëtorë</span>
            <strong><?= $numriPunetoreve ?></strong>
        </div>

        <!-- Numri i administratorëve. -->
        <div class="stat-card">
            <div class="stat-icon">🔐</div>
            <span>Administratorë</span>
            <strong><?= $numriAdministratoreve ?></strong>
        </div>

    </section>

    <!-- Kartela që përmban listën e përdoruesve. -->
    <section class="table-card">

        <div class="table-heading">
            <h2>📋 Lista e përdoruesve</h2>

            <!-- Shfaqim numrin e përdoruesve në tabelë. -->
            <span class="user-count">
                <?= count($perdoruesit) ?> përdorues
            </span>
        </div>

        <!-- Mbështjellësi i tabelës. -->
        <div class="table-wrap">
            <table>

                <!-- Titujt e kolonave të tabelës. -->
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Emri</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Roli aktual</th>
                        <th>Ndrysho rolin</th>
                    </tr>
                </thead>

                <tbody>

                <!-- Kontrollojmë nëse ekzistojnë përdorues. -->
                <?php if (count($perdoruesit) > 0): ?>

                    <!-- Shfaqim secilin përdorues në një rresht. -->
                    <?php foreach ($perdoruesit as $user): ?>

                        <?php
                        // Marrim rolin e normalizuar të përdoruesit.
                        $roliAktual = $user["roli_normalizuar"];

                        // Përcaktojmë klasën dhe emërtimin e rolit.
                        $klasa = "other";
                        $etiketa = $user["roli"];

                        if ($roliAktual === "administrator") {
                            $klasa = "admin";
                            $etiketa = "Administrator";

                        } elseif ($roliAktual === "punetor/e") {
                            $klasa = "worker";
                            $etiketa = "Punëtor/e";

                        } elseif ($roliAktual === "nxenes/e") {
                            $klasa = "student";
                            $etiketa = "Nxënës";
                        }
                        ?>

                        <tr>

                            <!-- ID-ja e përdoruesit. -->
                            <td class="user-id">#<?= (int)$user["id"] ?></td>

                            <!-- Emri i përdoruesit. -->
                            <td class="user-name">
                                <?= h($user["emri"]) ?>
                            </td>

                            <!-- Username i përdoruesit. -->
                            <td><?= h($user["username"]) ?></td>

                            <!-- Email adresa e përdoruesit. -->
                            <td class="user-email">
                                <?= h($user["email"]) ?>
                            </td>

                            <!-- Shfaqim rolin aktual me ngjyrën përkatëse. -->
                            <td>
                                <span class="role-badge <?= h($klasa) ?>">
                                    <?= h($etiketa) ?>
                                </span>
                            </td>

                            <!-- Pjesa për ndryshimin e rolit. -->
                            <td>

                                <!-- Nuk lejojmë ndryshimin e rolit të llogarisë vetjake. -->
                                <?php if ((int)$user["id"] === (int)$_SESSION["user_id"]): ?>

                                    <span class="own-account">
                                        🔒 Llogaria jote
                                    </span>

                                <?php else: ?>

                                    <!-- Formulari dërgon të dhënat me metodën POST. -->
                                    <form method="POST" action="users.php" class="role-form">

                                        <!-- Tokeni për mbrojtjen CSRF. -->
                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?= h($_SESSION["csrf_token"]) ?>">

                                        <!-- ID-ja e përdoruesit që do të ndryshohet. -->
                                        <input type="hidden"
                                               name="user_id"
                                               value="<?= (int)$user["id"] ?>">

                                        <!-- Lista ku administratori zgjedh rolin e ri. -->
                                        <select name="roli" required>

                                            <option value="nxenes/e"
                                                <?= $roliAktual === "nxenes/e" ? "selected" : "" ?>>
                                                Nxënës
                                            </option>

                                            <option value="punetor/e"
                                                <?= $roliAktual === "punetor/e" ? "selected" : "" ?>>
                                                Punëtor/e
                                            </option>

                                            <option value="administrator"
                                                <?= $roliAktual === "administrator" ? "selected" : "" ?>>
                                                Administrator
                                            </option>

                                        </select>

                                        <!-- Butoni që dërgon formularin për ruajtjen e rolit. -->
                                        <button type="submit" class="save-btn">
                                            Ruaj
                                        </button>

                                    </form>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <!-- Nëse nuk ka përdorues, shfaqim një mesazh. -->
                <?php else: ?>

                    <tr>
                        <td colspan="6" class="empty-message">
                            Nuk ka përdorues për t'u shfaqur.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>
        </div>

    </section>

</main>

<!-- Footer: shfaqim vitin aktual dhe emrin e bibliotekës. -->
<footer>
    <p>© <?= date("Y") ?> Biblioteka Ime | Paneli i Administrimit</p>
</footer>

</body>
</html>

