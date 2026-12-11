
<?php // fillon kodi PHP
if (session_status() === PHP_SESSION_NONE) { // menaxhon sesionin e përdoruesit
    session_start(); // menaxhon sesionin e përdoruesit
} // mbyll bllokun

// Lidhja me databazën
require_once "db.php"; // përfshin skedarin e nevojshëm
require_once "siguria.php"; // përfshin skedarin e nevojshëm

// Vetëm administratori
if ( // kontrollon kushtin
    !isset($_SESSION["user_id"]) || // instruksion PHP
    !in_array(roli_aktual($conn), ["administrator", "admin"], true) // instruksion PHP
) { // instruksion PHP
    http_response_code(403); // instruksion PHP
    exit("Nuk ke leje për ta hapur këtë faqe."); // ndalon skriptin
} // mbyll bllokun

// CSRF
if (empty($_SESSION["csrf_token"])) { // kontrollon kushtin
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32)); // vendos vlerën e _SESSION
} // mbyll bllokun

$mesazhi = ""; // vendos vlerën e mesazhi
$gabim = ""; // vendos vlerën e gabim

// Pastron tekstin para shfaqjes (mbrojtje XSS)
function h($v) { // funksioni h
    return htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8"); // kthen rezultatin
} // mbyll bllokun

// Normalizimi i roleve të vjetra
function normalizoRolin($roli) { // funksioni normalizoRolin
    $roli = strtolower(trim((string)$roli)); // vendos vlerën e roli

    if (in_array($roli, ["nxenes", "nxenes/e", "nxënës", "nxënës/e"], true)) { // kontrollon kushtin
        return "nxenes/e"; // kthen rezultatin
    } // mbyll bllokun

    if (in_array($roli, ["punetor", "punetor/e", "puntor", "puntor/e", "punëtor", "punëtor/e"], true)) { // kontrollon kushtin
        return "punetor/e"; // kthen rezultatin
    } // mbyll bllokun

    if ($roli === "administrator" || $roli === "admin") { // kontrollon kushtin
        return "administrator"; // kthen rezultatin
    } // mbyll bllokun

    return $roli; // kthen rezultatin
} // mbyll bllokun

// Ndryshimi i rolit
if ($_SERVER["REQUEST_METHOD"] === "POST") { // kontrollon kushtin

    $token = $_POST["csrf_token"] ?? ""; // vendos vlerën e token

    if ( // kontrollon kushtin
        !is_string($token) || // instruksion PHP
        !hash_equals($_SESSION["csrf_token"], $token) // instruksion PHP
    ) { // instruksion PHP
        $gabim = "Kërkesa nuk është e vlefshme. Rifresko faqen."; // vendos vlerën e gabim

    } else { // rasti përndryshe

        $user_id = (int)($_POST["user_id"] ?? 0); // vendos vlerën e user_id
        $roli = $_POST["roli"] ?? ""; // vendos vlerën e roli

        $roletLejuara = ["nxenes/e", "punetor/e", "administrator"]; // vendos vlerën e roletLejuara

        if ($user_id <= 0) { // kontrollon kushtin
            $gabim = "Përdoruesi nuk është i vlefshëm."; // vendos vlerën e gabim

        } elseif ($user_id === (int)$_SESSION["user_id"]) { // kontrollon kushtin tjetër
            $gabim = "Nuk mund ta ndryshosh rolin e llogarisë sate."; // vendos vlerën e gabim

        } elseif (!in_array($roli, $roletLejuara, true)) { // kontrollon kushtin tjetër
            $gabim = "Roli i zgjedhur nuk është i vlefshëm."; // vendos vlerën e gabim

        } else { // rasti përndryshe

            try { // provon veprimin
                $kontrollo = $conn->prepare( // përgatit kërkesën SQL
                    "SELECT id FROM users WHERE id = ?" // lexon të dhëna nga databaza
                ); // mbyll bllokun

                $kontrollo->bind_param("i", $user_id); // lidh vlerat me kërkesën
                $kontrollo->execute(); // ekzekuton kërkesën

                $ekziston = $kontrollo->get_result()->num_rows > 0; // vendos vlerën e ekziston
                $kontrollo->close(); // mbyll kërkesën

                if (!$ekziston) { // kontrollon kushtin
                    throw new Exception("Përdoruesi nuk u gjet."); // ngre një gabim
                } // mbyll bllokun

                $stmt = $conn->prepare( // përgatit kërkesën SQL
                    "UPDATE users SET roli = ? WHERE id = ?" // përditëson të dhëna
                ); // mbyll bllokun

                $stmt->bind_param("si", $roli, $user_id); // lidh vlerat me kërkesën
                $stmt->execute(); // ekzekuton kërkesën
                $stmt->close(); // mbyll kërkesën

                $mesazhi = "Roli u ruajt me sukses."; // vendos vlerën e mesazhi

            } catch (Throwable $e) { // kap gabimin
                $gabim = "Gabim gjatë ndryshimit të rolit. Kontrollo databazën."; // vendos vlerën e gabim
            } // mbyll bllokun
        } // mbyll bllokun
    } // mbyll bllokun
} // mbyll bllokun

// Merr përdoruesit
$perdoruesit = []; // vendos vlerën e perdoruesit

try { // provon veprimin
    $rezultati = $conn->query( // vendos vlerën e rezultati
        "SELECT id, emri, username, email, roli
         FROM users
         ORDER BY id ASC" // renditja
    ); // mbyll bllokun

    while ($user = $rezultati->fetch_assoc()) { // lexon rreshtin nga rezultati
        $user["roli_normalizuar"] = normalizoRolin($user["roli"]); // vendos vlerën e user
        $perdoruesit[] = $user; // shton element te lista perdoruesit
    } // mbyll bllokun

} catch (Throwable $e) { // kap gabimin
    exit("Gabim gjatë marrjes së përdoruesve nga databaza."); // ndalon skriptin
} // mbyll bllokun

// Statistikat
$numriNxenesve = 0; // vendos vlerën e numriNxenesve
$numriPunetoreve = 0; // vendos vlerën e numriPunetoreve
$numriAdministratoreve = 0; // vendos vlerën e numriAdministratoreve

foreach ($perdoruesit as $user) { // përsërit për çdo element
    if ($user["roli_normalizuar"] === "nxenes/e") { // kontrollon kushtin
        $numriNxenesve++; // instruksion PHP
    } elseif ($user["roli_normalizuar"] === "punetor/e") { // kontrollon kushtin tjetër
        $numriPunetoreve++; // instruksion PHP
    } elseif ($user["roli_normalizuar"] === "administrator") { // kontrollon kushtin tjetër
        $numriAdministratoreve++; // instruksion PHP
    } // mbyll bllokun
} // mbyll bllokun
?> <!-- tekst ose element i faqes -->

<!DOCTYPE html> <!-- dokument HTML5 -->
<html lang="sq"> <!-- tekst ose element i faqes -->
<head> <!-- koka e dokumentit -->
    <meta charset="UTF-8"> <!-- të dhëna për shfletuesin -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- të dhëna për shfletuesin -->
    <title>Administrimi | Biblioteka Ime</title> <!-- titulli i skedës -->
    <link rel="stylesheet" href="style.css"> <!-- lidh stilet ose fontet -->
<link rel="preconnect" href="https://fonts.googleapis.com"> <!-- lidh stilet ose fontet -->
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@500;700&display=swap" rel="stylesheet"> <!-- lidh stilet ose fontet -->
<link rel="stylesheet" href="theme.css?v=1"> <!-- lidh stilet ose fontet -->
</head> <!-- mbyll elementin head -->
<body class="dashboard-page admin-users-page"> <!-- trupi i faqes -->
<header class="main-nav dashboard-nav"> <!-- koka e dokumentit -->
    <a href="index.php" class="brand-mark"> <!-- link -->
        <img src="images/logo.png" alt="Logo e Bibliotekës Ime"> <!-- fotografi -->
        <span>Biblioteka <b>Ime</b></span> <!-- tekst i veçuar -->
    </a> <!-- mbyll elementin a -->
    <nav class="dashboard-nav-links"> <!-- menyja -->
        <a href="index.php">Ballina</a> <!-- link -->
        <a href="dashboard.php">Paneli</a> <!-- link -->
        <a href="users.php" class="active">Përdoruesit</a> <!-- link -->
        <a href="logout.php" class="dashboard-logout">Dil nga llogaria ↗</a> <!-- link -->
    </nav> <!-- mbyll elementin nav -->
</header> <!-- mbyll elementin header -->

<main class="admin-users-main"> <!-- përmbajtja kryesore -->
    <section class="admin-users-hero"> <!-- seksion i faqes -->
        <div> <!-- kuti përmbajtjeje -->
            <span class="section-kicker">BIBLIOTEKA IME · ADMINISTRIM</span> <!-- tekst i veçuar -->
            <h1>Menaxhimi i<br><em>anëtarëve.</em></h1> <!-- titull -->
            <p>Kontrollo llogaritë e bibliotekës dhe cakto rolin e duhur për secilin përdorues.</p> <!-- paragraf -->
        </div> <!-- mbyll elementin div -->
        <div class="admin-users-hero-mark"><span>BI</span><small>ADMIN<br>CONTROL</small></div> <!-- kuti përmbajtjeje -->
    </section> <!-- mbyll elementin section -->

    <?php if ($mesazhi !== ""): ?> <!-- fillon kodi PHP -->
        <div class="auth-alert success"><?= h($mesazhi) ?></div> <!-- kuti përmbajtjeje -->
    <?php endif; ?> <!-- fillon kodi PHP -->
    <?php if ($gabim !== ""): ?> <!-- fillon kodi PHP -->
        <div class="auth-alert error"><?= h($gabim) ?></div> <!-- kuti përmbajtjeje -->
    <?php endif; ?> <!-- fillon kodi PHP -->

    <section class="admin-stats"> <!-- seksion i faqes -->
        <article class="admin-stat"><span class="admin-stat-icon">♙</span><small>Gjithsej përdorues</small><strong><?= count($perdoruesit) ?></strong></article> <!-- kartë përmbajtjeje -->
        <article class="admin-stat"><span class="admin-stat-icon">▤</span><small>Nxënës</small><strong><?= $numriNxenesve ?></strong></article> <!-- kartë përmbajtjeje -->
        <article class="admin-stat"><span class="admin-stat-icon">✦</span><small>Punëtorë</small><strong><?= $numriPunetoreve ?></strong></article> <!-- kartë përmbajtjeje -->
        <article class="admin-stat"><span class="admin-stat-icon">♜</span><small>Administratorë</small><strong><?= $numriAdministratoreve ?></strong></article> <!-- kartë përmbajtjeje -->
    </section> <!-- mbyll elementin section -->

    <section class="admin-users-table-card"> <!-- seksion i faqes -->
        <div class="admin-table-title"> <!-- kuti përmbajtjeje -->
            <div> <!-- kuti përmbajtjeje -->
                <span class="section-kicker">LLOGARITË E REGJISTRUARA</span> <!-- tekst i veçuar -->
                <h2>Lista e përdoruesve</h2> <!-- titull -->
            </div> <!-- mbyll elementin div -->
            <span class="admin-total"><?= count($perdoruesit) ?> llogari</span> <!-- tekst i veçuar -->
        </div> <!-- mbyll elementin div -->
        <div class="admin-table-scroll"> <!-- kuti përmbajtjeje -->
            <table class="admin-users-table"> <!-- tabelë -->
                <thead> <!-- tekst ose element i faqes -->
                    <tr><th>ID</th><th>Emri</th><th>Username</th><th>Email</th><th>Roli</th><th>Ndrysho rolin</th></tr> <!-- rresht ose qelizë e tabelës -->
                </thead> <!-- mbyll elementin thead -->
                <tbody> <!-- tekst ose element i faqes -->
                <?php if (count($perdoruesit) > 0): ?> <!-- fillon kodi PHP -->
                    <?php foreach ($perdoruesit as $user): ?> <!-- fillon kodi PHP -->
                        <?php // fillon kodi PHP
                        $roliAktual = $user["roli_normalizuar"]; // vendos vlerën e roliAktual
                        $klasa = "other"; // vendos vlerën e klasa
                        $etiketa = $user["roli"]; // vendos vlerën e etiketa
                        if ($roliAktual === "administrator") { // kontrollon kushtin
                            $klasa = "admin"; $etiketa = "Administrator"; // vendos vlerën e klasa
                        } elseif ($roliAktual === "punetor/e") { // kontrollon kushtin tjetër
                            $klasa = "worker"; $etiketa = "Punëtor/e"; // vendos vlerën e klasa
                        } elseif ($roliAktual === "nxenes/e") { // kontrollon kushtin tjetër
                            $klasa = "student"; $etiketa = "Nxënës"; // vendos vlerën e klasa
                        } // mbyll bllokun
                        ?> <!-- tekst ose element i faqes -->
                        <tr> <!-- rresht ose qelizë e tabelës -->
                            <td class="admin-id">#<?= (int)$user["id"] ?></td> <!-- rresht ose qelizë e tabelës -->
                            <td class="admin-name"><?= h($user["emri"]) ?></td> <!-- rresht ose qelizë e tabelës -->
                            <td><?= h($user["username"]) ?></td> <!-- rresht ose qelizë e tabelës -->
                            <td class="admin-email"><?= h($user["email"]) ?></td> <!-- rresht ose qelizë e tabelës -->
                            <td><span class="admin-role <?= h($klasa) ?>"><?= h($etiketa) ?></span></td> <!-- rresht ose qelizë e tabelës -->
                            <td> <!-- rresht ose qelizë e tabelës -->
                                <?php if ((int)$user["id"] === (int)$_SESSION["user_id"]): ?> <!-- fillon kodi PHP -->
                                    <span class="admin-self">Llogaria jote · e mbrojtur</span> <!-- tekst i veçuar -->
                                <?php else: ?> <!-- fillon kodi PHP -->
                                    <form method="POST" action="users.php" class="admin-role-form"> <!-- formular -->
                                        <input type="hidden" name="csrf_token" value="<?= h($_SESSION["csrf_token"]) ?>"> <!-- fushë për të dhëna -->
                                        <input type="hidden" name="user_id" value="<?= (int)$user["id"] ?>"> <!-- fushë për të dhëna -->
                                        <select name="roli" required> <!-- listë zgjedhjeje -->
                                            <option value="nxenes/e" <?= $roliAktual === "nxenes/e" ? "selected" : "" ?>>Nxënës</option> <!-- opsion i listës -->
                                            <option value="punetor/e" <?= $roliAktual === "punetor/e" ? "selected" : "" ?>>Punëtor/e</option> <!-- opsion i listës -->
                                            <option value="administrator" <?= $roliAktual === "administrator" ? "selected" : "" ?>>Administrator</option> <!-- opsion i listës -->
                                        </select> <!-- mbyll elementin select -->
                                        <button type="submit">Ruaj</button> <!-- buton -->
                                    </form> <!-- mbyll elementin form -->
                                <?php endif; ?> <!-- fillon kodi PHP -->
                            </td> <!-- mbyll elementin td -->
                        </tr> <!-- mbyll elementin tr -->
                    <?php endforeach; ?> <!-- fillon kodi PHP -->
                <?php else: ?> <!-- fillon kodi PHP -->
                    <tr><td colspan="6" class="admin-empty">Nuk ka përdorues për t'u shfaqur.</td></tr> <!-- rresht ose qelizë e tabelës -->
                <?php endif; ?> <!-- fillon kodi PHP -->
                </tbody> <!-- mbyll elementin tbody -->
            </table> <!-- mbyll elementin table -->
        </div> <!-- mbyll elementin div -->
    </section> <!-- mbyll elementin section -->
</main> <!-- mbyll elementin main -->
<footer class="auth-footer">© <?= date("Y") ?> Biblioteka Ime · Paneli i administrimit</footer> <!-- fundi i faqes -->
</body> <!-- mbyll elementin body -->
</html> <!-- mbyll elementin html -->
