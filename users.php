
<?php
// Fillon ekzekutimi i kodit PHP.

// Kontrollon nëse sesioni nuk është ende aktiv.
if (session_status() === PHP_SESSION_NONE) {
    session_start(); // Fillon sesionin për të ruajtur të dhënat e përdoruesit gjatë navigimit.
}

// Lidhja me databazën dhe përfshirja e funksioneve të sigurisë.
require_once "db.php"; // Përfshin skedarin që krijon lidhjen me databazën MySQL.
require_once "siguria.php"; // Përfshin funksionet që kontrollojnë sigurinë dhe rolin e përdoruesit.

// Kontrollon nëse përdoruesi ka të drejtë të hyjë në këtë faqe.
if (
    !isset($_SESSION["user_id"]) || // Kontrollon nëse përdoruesi nuk është i kyçur në sistem.
    !in_array(roli_aktual($conn), ["administrator", "admin"], true) // Kontrollon nëse roli është administrator ose admin.
) {
    http_response_code(403); // Dërgon kodin HTTP 403 që tregon se qasja është e ndaluar.
    exit("Nuk ke leje për ta hapur këtë faqe."); // Ndalon ekzekutimin nëse përdoruesi nuk ka autorizim.
}

// Krijon një token CSRF për të mbrojtur formularët nga kërkesat e falsifikuara.
if (empty($_SESSION["csrf_token"])) { // Kontrollon nëse tokeni nuk ekziston në sesion.
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32)); // Gjeneron një token të rastësishëm dhe e ruan në sesion.
}

// Variablat që përdoren për të shfaqur mesazhet në faqe.
$mesazhi = ""; // Ruhet këtu mesazhi kur ndryshimi i rolit kryhet me sukses.
$gabim = ""; // Ruhet këtu mesazhi nëse ndodh ndonjë gabim.

// Funksion që pastron tekstin para se të shfaqet në HTML.
function h($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8"); // Shndërron karakteret speciale për të parandaluar sulmet XSS.
}

// Funksion që i standardizon emrat e roleve të përdoruesve.
function normalizoRolin($roli) {
    $roli = strtolower(trim((string)$roli)); // Heq hapësirat dhe i kthen shkronjat në të vogla.

    // Kontrollon nëse roli është shkruar në njërën nga format e nxënësit.
    if (in_array($roli, ["nxenes", "nxenes/e", "nxënës", "nxënës/e"], true)) {
        return "nxenes/e"; // Kthen një formë të vetme dhe të standardizuar të rolit.
    }

    // Kontrollon nëse roli është shkruar në njërën nga format e punëtorit.
    if (in_array($roli, ["punetor", "punetor/e", "puntor", "puntor/e", "punëtor", "punëtor/e"], true)) {
        return "punetor/e"; // Kthen formën standarde të rolit punëtor/e.
    }

    // Kontrollon nëse përdoruesi ka rolin administrator ose admin.
    if ($roli === "administrator" || $roli === "admin") {
        return "administrator"; // Kthen formën standarde të rolit administrator.
    }

    return $roli; // Nëse roli nuk përputhet me rastet e mësipërme, e kthen pa ndryshim.
}

// Pjesa që ekzekutohet kur formulari dërgohet me metodën POST.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? ""; // Merr tokenin CSRF nga formulari; nëse mungon, vendos tekst bosh.

    // Kontrollon nëse tokeni është tekst dhe nëse përputhet me tokenin e ruajtur në sesion.
    if (
        !is_string($token) || // Kontrollon nëse vlera e tokenit nuk është tekst.
        !hash_equals($_SESSION["csrf_token"], $token) // Krahason në mënyrë të sigurt dy tokenët.
    ) {
        $gabim = "Kërkesa nuk është e vlefshme. Rifresko faqen."; // Shfaq gabim nëse tokeni nuk është i vlefshëm.

    } else { // Nëse tokeni është i saktë, vazhdon procesi i ndryshimit të rolit.

        $user_id = (int)($_POST["user_id"] ?? 0); // Merr ID-në e përdoruesit dhe e kthen në numër të plotë.
        $roli = $_POST["roli"] ?? ""; // Merr rolin e ri që është zgjedhur në formular.

        $roletLejuara = ["nxenes/e", "punetor/e", "administrator"]; // Lista e roleve që lejohen në sistem.

        // Kontrollon nëse ID-ja e përdoruesit është e vlefshme.
        if ($user_id <= 0) {
            $gabim = "Përdoruesi nuk është i vlefshëm."; // Shfaq gabim nëse ID-ja është zero ose negative.

        // Kontrollon nëse administratori po tenton të ndryshojë rolin e llogarisë së vet.
        } elseif ($user_id === (int)$_SESSION["user_id"]) {
            $gabim = "Nuk mund ta ndryshosh rolin e llogarisë sate."; // Nuk lejon ndryshimin e rolit të llogarisë personale.

        // Kontrollon nëse roli i zgjedhur gjendet në listën e roleve të lejuara.
        } elseif (!in_array($roli, $roletLejuara, true)) {
            $gabim = "Roli i zgjedhur nuk është i vlefshëm."; // Shfaq gabim nëse është zgjedhur rol i palejuar.

        } else { // Nëse të gjitha kontrollet kalojnë, vazhdon me databazën.

            try { // Fillon blloku try për të kapur gabimet që mund të ndodhin gjatë ekzekutimit.

                // Përgatit një kërkesë SQL për të kontrolluar nëse përdoruesi ekziston.
                $kontrollo = $conn->prepare(
                    "SELECT id FROM users WHERE id = ?" // Merr ID-në nga tabela users sipas ID-së së dërguar.
                );

                $kontrollo->bind_param("i", $user_id); // Lidh ID-në me shenjën ?; i tregon që vlera është numër i plotë.
                $kontrollo->execute(); // Ekzekuton kërkesën SQL.

                $ekziston = $kontrollo->get_result()->num_rows > 0; // Kontrollon nëse rezultati përmban të paktën një rresht.
                $kontrollo->close(); // Mbyll kërkesën pasi përfundon kontrolli.

                // Nëse përdoruesi nuk gjendet në databazë, krijon një gabim.
                if (!$ekziston) {
                    throw new Exception("Përdoruesi nuk u gjet."); // Ndalon procesin normal dhe kalon te catch.
                }

                // Përgatit kërkesën SQL për ta ndryshuar rolin e përdoruesit.
                $stmt = $conn->prepare(
                    "UPDATE users SET roli = ? WHERE id = ?" // Ndryshon kolonën roli për përdoruesin me ID-në përkatëse.
                );

                $stmt->bind_param("si", $roli, $user_id); // Lidh rolin si tekst (s) dhe ID-në si numër të plotë (i).
                $stmt->execute(); // Ekzekuton kërkesën për ndryshimin e rolit.
                $stmt->close(); // Mbyll kërkesën SQL pasi përfundon ekzekutimi.

                $mesazhi = "Roli u ruajt me sukses."; // Ruhet mesazhi që tregon se ndryshimi përfundoi me sukses.

            } catch (Throwable $e) { // Kap gabimet dhe përjashtimet që mund të ndodhin gjatë procesit.
                $gabim = "Gabim gjatë ndryshimit të rolit. Kontrollo databazën."; // Shfaq mesazh të përgjithshëm për gabimin.
            }
        }
    }
}

// Krijon një listë bosh ku do të ruhen të gjithë përdoruesit nga databaza.
$perdoruesit = []; // Array që do të përmbajë të dhënat e përdoruesve.

// Merr të dhënat e përdoruesve nga databaza.
try {
    $rezultati = $conn->query( // Ekzekuton një kërkesë SQL dhe e ruan rezultatin në variablën $rezultati.
        "SELECT id, emri, username, email, roli
         FROM users
         ORDER BY id ASC" // Merr kolonat e nevojshme nga tabela users dhe i rendit sipas ID-së në rritje.
    );

    // Përsërit veprimin derisa të lexohen të gjithë rreshtat e rezultatit.
    while ($user = $rezultati->fetch_assoc()) { // Merr çdo rresht si array asociativ me emrat e kolonave.
        $user["roli_normalizuar"] = normalizoRolin($user["roli"]); // Standardizon rolin e përdoruesit dhe e ruan në një fushë të re.
        $perdoruesit[] = $user; // Shton të dhënat e përdoruesit në listën $perdoruesit.
    }

} catch (Throwable $e) { // Kap gabimet që mund të ndodhin gjatë marrjes së të dhënave.
    exit("Gabim gjatë marrjes së përdoruesve nga databaza."); // Ndalon programin nëse nuk mund të merren përdoruesit.
}

// Inicializon numëruesit për statistikat e roleve.
$numriNxenesve = 0; // Numri i përdoruesve me rolin nxënës.
$numriPunetoreve = 0; // Numri i përdoruesve me rolin punëtor.
$numriAdministratoreve = 0; // Numri i përdoruesve me rolin administrator.

// Kalon nëpër çdo përdorues të ruajtur në listën $perdoruesit.
foreach ($perdoruesit as $user) {

    // Kontrollon nëse përdoruesi është nxënës.
    if ($user["roli_normalizuar"] === "nxenes/e") {
        $numriNxenesve++; // Rrit numëruesin e nxënësve për një njësi.

    // Nëse nuk është nxënës, kontrollon nëse është punëtor.
    } elseif ($user["roli_normalizuar"] === "punetor/e") {
        $numriPunetoreve++; // Rrit numëruesin e punëtorëve për një njësi.

    // Nëse nuk është as nxënës dhe as punëtor, kontrollon nëse është administrator.
    } elseif ($user["roli_normalizuar"] === "administrator") {
        $numriAdministratoreve++; // Rrit numëruesin e administratorëve për një njësi.
    }
}
?>

<!DOCTYPE html> <!-- Përcakton se dokumenti përdor standardin HTML5. -->
<html lang="sq"> <!-- Fillon dokumentin HTML dhe përcakton gjuhën shqipe. -->
<head> <!-- Fillon pjesa head, ku vendosen të dhënat dhe lidhjet e faqes. -->
    <meta charset="UTF-8"> <!-- Mundëson shfaqjen e saktë të shkronjave shqipe. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- Përshtat faqen për madhësi të ndryshme të ekranit. -->
    <title>Administrimi | Biblioteka Ime</title> <!-- Përcakton titullin që shfaqet në skedën e shfletuesit. -->
    <link rel="stylesheet" href="style.css"> <!-- Lidh dokumentin HTML me skedarin kryesor CSS. -->
    <link rel="preconnect" href="https://fonts.googleapis.com"> <!-- Përgatit lidhjen me serverin e Google Fonts. -->
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@500;700&display=swap" rel="stylesheet"> <!-- Importon fontet DM Sans dhe Playfair Display. -->
    <link rel="stylesheet" href="theme.css?v=1"> <!-- Lidh skedarin CSS që përmban stilizimin shtesë të temës. -->
</head> <!-- Mbyll pjesën head. -->

<body class="dashboard-page admin-users-page"> <!-- Fillon trupin e faqes dhe cakton klasat CSS për dizajnin. -->

<header class="main-nav dashboard-nav"> <!-- Krijon pjesën e sipërme të faqes, ku ndodhet logoja dhe navigimi. -->
    <a href="index.php" class="brand-mark"> <!-- Krijon lidhjen e logos që dërgon përdoruesin në ballinë. -->
        <img src="images/logo.png" alt="Logo e Bibliotekës Ime"> <!-- Shfaq fotografinë e logos dhe tekstin alternativ. -->
        <span>Biblioteka <b>Ime</b></span> <!-- Shfaq emrin e bibliotekës dhe thekson fjalën Ime me bold. -->
    </a> <!-- Mbyll lidhjen e logos. -->

    <nav class="dashboard-nav-links"> <!-- Krijon menynë kryesore të navigimit. -->
        <a href="index.php">Ballina</a> <!-- Lidhja që hap faqen kryesore. -->
        <a href="dashboard.php">Paneli</a> <!-- Lidhja që hap panelin e përdoruesit. -->
        <a href="users.php" class="active">Përdoruesit</a> <!-- Lidhja që hap faqen e menaxhimit të përdoruesve dhe shënohet si aktive. -->
        <a href="logout.php" class="dashboard-logout">Dil nga llogaria ↗</a> <!-- Lidhja që e çkyç përdoruesin nga sistemi. -->
    </nav> <!-- Mbyll menynë e navigimit. -->
</header> <!-- Mbyll pjesën e sipërme të faqes. -->

<main class="admin-users-main"> <!-- Fillon përmbajtja kryesore e faqes së administratorit. -->

    <section class="admin-users-hero"> <!-- Krijon seksionin hyrës të faqes së administrimit. -->
        <div> <!-- Kuti që përmban tekstet hyrëse. -->
            <span class="section-kicker">BIBLIOTEKA IME · ADMINISTRIM</span> <!-- Shfaq etiketën e seksionit. -->
            <h1>Menaxhimi i<br><em>anëtarëve.</em></h1> <!-- Shfaq titullin kryesor dhe e ndan në dy rreshta. -->
            <p>Kontrollo llogaritë e bibliotekës dhe cakto rolin e duhur për secilin përdorues.</p> <!-- Shpjegon qëllimin e kësaj faqeje. -->
        </div> <!-- Mbyll kutinë e tekstit. -->

        <div class="admin-users-hero-mark"><span>BI</span><small>ADMIN<br>CONTROL</small></div> <!-- Shfaq elementin dekorativ me inicialet BI dhe tekstin ADMIN CONTROL. -->
    </section> <!-- Mbyll seksionin hyrës. -->

    <!-- Kontrollon nëse ekziston mesazhi i suksesit dhe, nëse po, e shfaq në faqe. -->
    <?php if ($mesazhi !== ""): ?>
        <div class="auth-alert success"><?= h($mesazhi) ?></div> <!-- Shfaq mesazhin e suksesit pasi pastrohet me funksionin h(). -->
    <?php endif; ?> <!-- Përfundon kontrollin e mesazhit të suksesit. -->

    <!-- Kontrollon nëse ekziston ndonjë mesazh gabimi dhe e shfaq atë. -->
    <?php if ($gabim !== ""): ?>
        <div class="auth-alert error"><?= h($gabim) ?></div> <!-- Shfaq mesazhin e gabimit në mënyrë të sigurt. -->
    <?php endif; ?> <!-- Përfundon kontrollin e mesazhit të gabimit. -->

    <section class="admin-stats"> <!-- Fillon seksionin ku paraqiten statistikat e përdoruesve. -->

        <article class="admin-stat"><span class="admin-stat-icon">♙</span><small>Gjithsej përdorues</small><strong><?= count($perdoruesit) ?></strong></article> <!-- Shfaq numrin e përgjithshëm të përdoruesve në listë. -->

        <article class="admin-stat"><span class="admin-stat-icon">▤</span><small>Nxënës</small><strong><?= $numriNxenesve ?></strong></article> <!-- Shfaq numrin e përdoruesve që kanë rolin nxënës. -->

        <article class="admin-stat"><span class="admin-stat-icon">✦</span><small>Punëtorë</small><strong><?= $numriPunetoreve ?></strong></article> <!-- Shfaq numrin e përdoruesve që kanë rolin punëtor. -->

        <article class="admin-stat"><span class="admin-stat-icon">♜</span><small>Administratorë</small><strong><?= $numriAdministratoreve ?></strong></article> <!-- Shfaq numrin e përdoruesve që kanë rolin administrator. -->

    </section> <!-- Mbyll seksionin e statistikave. -->

    <section class="admin-users-table-card"> <!-- Krijon seksionin ku vendoset tabela e përdoruesve. -->

        <div class="admin-table-title"> <!-- Kuti që përmban titullin dhe numrin e llogarive. -->
            <div> <!-- Kuti për titullin e tabelës. -->
                <span class="section-kicker">LLOGARITË E REGJISTRUARA</span> <!-- Shfaq etiketën e tabelës. -->
                <h2>Lista e përdoruesve</h2> <!-- Shfaq titullin e listës. -->
            </div> <!-- Mbyll kutinë e titullit. -->

            <span class="admin-total"><?= count($perdoruesit) ?> llogari</span> <!-- Shfaq numrin e përgjithshëm të llogarive të regjistruara. -->
        </div> <!-- Mbyll kutinë e titullit të tabelës. -->

        <div class="admin-table-scroll"> <!-- Krijon një hapësirë që lejon lëvizjen horizontale të tabelës në ekrane të vogla. -->

            <table class="admin-users-table"> <!-- Fillon tabelën ku paraqiten të dhënat e përdoruesve. -->

                <thead> <!-- Fillon pjesën e sipërme të tabelës me emrat e kolonave. -->
                    <tr><th>ID</th><th>Emri</th><th>Username</th><th>Email</th><th>Roli</th><th>Ndrysho rolin</th></tr> <!-- Përcakton kolonat e tabelës. -->
                </thead> <!-- Mbyll pjesën e titujve të tabelës. -->

                <tbody> <!-- Fillon pjesën ku vendosen të dhënat e përdoruesve. -->

                <!-- Kontrollon nëse lista përmban të paktën një përdorues. -->
                <?php if (count($perdoruesit) > 0): ?>

                    <!-- Kalon nëpër secilin përdorues të ruajtur në array. -->
                    <?php foreach ($perdoruesit as $user): ?>

                        <?php
                        $roliAktual = $user["roli_normalizuar"]; // Merr rolin e standardizuar të përdoruesit.
                        $klasa = "other"; // Vendos klasën fillestare CSS për role të panjohura.
                        $etiketa = $user["roli"]; // Merr emrin origjinal të rolit për ta shfaqur në tabelë.

                        // Nëse përdoruesi është administrator, cakton klasën dhe etiketën përkatëse.
                        if ($roliAktual === "administrator") {
                            $klasa = "admin"; // Klasa CSS që përdoret për stilizimin e administratorit.
                            $etiketa = "Administrator"; // Teksti që do të shfaqet për rolin.

                        // Nëse përdoruesi është punëtor, cakton klasën dhe etiketën përkatëse.
                        } elseif ($roliAktual === "punetor/e") {
                            $klasa = "worker"; // Klasa CSS për stilizimin e punëtorit.
                            $etiketa = "Punëtor/e"; // Emri që shfaqet në tabelë.

                        // Nëse përdoruesi është nxënës, cakton klasën dhe etiketën përkatëse.
                        } elseif ($roliAktual === "nxenes/e") {
                            $klasa = "student"; // Klasa CSS për stilizimin e nxënësit.
                            $etiketa = "Nxënës"; // Emri që shfaqet në tabelë.
                        }
                        ?>

                        <tr> <!-- Fillon një rresht i ri për përdoruesin aktual. -->

                            <td class="admin-id">#<?= (int)$user["id"] ?></td> <!-- Shfaq ID-në e përdoruesit si numër të plotë. -->

                            <td class="admin-name"><?= h($user["emri"]) ?></td> <!-- Shfaq emrin e përdoruesit duke parandaluar XSS. -->

                            <td><?= h($user["username"]) ?></td> <!-- Shfaq emrin e përdoruesit në sistem në mënyrë të sigurt. -->

                            <td class="admin-email"><?= h($user["email"]) ?></td> <!-- Shfaq adresën elektronike të përdoruesit në mënyrë të sigurt. -->

                            <td><span class="admin-role <?= h($klasa) ?>"><?= h($etiketa) ?></span></td> <!-- Shfaq rolin dhe klasën CSS që përcakton pamjen e tij. -->

                            <td> <!-- Fillon qeliza ku administratori mund të ndryshojë rolin. -->

                                <!-- Kontrollon nëse përdoruesi aktual është administratori që është kyçur në sistem. -->
                                <?php if ((int)$user["id"] === (int)$_SESSION["user_id"]): ?>

                                    <span class="admin-self">Llogaria jote · e mbrojtur</span> <!-- Shfaq njoftimin se administratori nuk mund ta ndryshojë rolin e vet. -->

                                <?php else: ?> <!-- Nëse nuk është llogaria e administratorit, shfaq formularin. -->

                                    <form method="POST" action="users.php" class="admin-role-form"> <!-- Krijon formularin që dërgon të dhënat me metodën POST në users.php. -->

                                        <input type="hidden" name="csrf_token" value="<?= h($_SESSION["csrf_token"]) ?>"> <!-- Dërgon tokenin CSRF në mënyrë të fshehur për kontroll sigurie. -->

                                        <input type="hidden" name="user_id" value="<?= (int)$user["id"] ?>"> <!-- Dërgon ID-në e përdoruesit që do t'i ndryshohet roli. -->

                                        <select name="roli" required> <!-- Krijon listën nga e cila administratori zgjedh rolin e ri. -->

                                            <option value="nxenes/e" <?= $roliAktual === "nxenes/e" ? "selected" : "" ?>>Nxënës</option> <!-- Opsioni për rolin nxënës; selected e zgjedh nëse është roli aktual. -->

                                            <option value="punetor/e" <?= $roliAktual === "punetor/e" ? "selected" : "" ?>>Punëtor/e</option> <!-- Opsioni për rolin punëtor; selected e zgjedh nëse është roli aktual. -->

                                            <option value="administrator" <?= $roliAktual === "administrator" ? "selected" : "" ?>>Administrator</option> <!-- Opsioni për rolin administrator; selected e zgjedh nëse është roli aktual. -->

                                        </select> <!-- Mbyll listën e roleve. -->

                                        <button type="submit">Ruaj</button> <!-- Butoni që dërgon formularin për ta ruajtur rolin e ri. -->

                                    </form> <!-- Mbyll formularin e ndryshimit të rolit. -->

                                <?php endif; ?> <!-- Përfundon kontrollin nëse është llogaria e administratorit. -->

                            </td> <!-- Mbyll qelizën e ndryshimit të rolit. -->

                        </tr> <!-- Mbyll rreshtin e përdoruesit aktual. -->

                    <?php endforeach; ?> <!-- Përfundon përsëritjen për të gjithë përdoruesit. -->

                <?php else: ?> <!-- Nëse lista është bosh, ekzekutohet kjo pjesë. -->

                    <tr><td colspan="6" class="admin-empty">Nuk ka përdorues për t'u shfaqur.</td></tr> <!-- Shfaq një mesazh që tregon se nuk ka përdorues në databazë. -->

                <?php endif; ?> <!-- Përfundon kontrollin nëse ka përdorues. -->

                </tbody> <!-- Mbyll pjesën e të dhënave të tabelës. -->

            </table> <!-- Mbyll tabelën e përdoruesve. -->

        </div> <!-- Mbyll hapësirën e lëvizjes së tabelës. -->

    </section> <!-- Mbyll seksionin e tabelës së përdoruesve. -->

</main> <!-- Mbyll përmbajtjen kryesore të faqes. -->

<footer class="auth-footer">© <?= date("Y") ?> Biblioteka Ime · Paneli i administrimit</footer> <!-- Shfaq fundin e faqes dhe vitin aktual automatikisht. -->

</body> <!-- Mbyll trupin e dokumentit HTML. -->
</html> <!-- Përfundon dokumentin HTML. -->

