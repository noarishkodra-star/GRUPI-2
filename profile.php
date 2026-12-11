
<?php // Hap bllokun e kodit PHP.

// Kontrollon nëse sesioni është aktiv dhe e nis atë nëse nuk është nisur më parë.
if (session_status() === PHP_SESSION_NONE) session_start();

// Përfshin skedarin db.php, i cili përmban lidhjen me databazën.
require_once __DIR__ . '/db.php';

// Kontrollon nëse përdoruesi është i kyçur; nëse nuk ka ID në sesion, e dërgon te faqja e kyçjes.
if (empty($_SESSION['user_id'])) {
    header('Location: login.php'); // Ridrejton përdoruesin te faqja login.php.
    exit; // Ndalon ekzekutimin e mëtejshëm të kodit.
}

// Merr ID-në e përdoruesit nga sesioni dhe e shndërron në numër të plotë.
$userId = (int)$_SESSION['user_id'];

// Përgatit një kërkesë SQL që merr emrin, username-in, email-in dhe rolin e përdoruesit sipas ID-së.
$stmt = $conn->prepare('SELECT emri, username, email, roli FROM users WHERE id = ? LIMIT 1');

// Kontrollon nëse kërkesa SQL është përgatitur me sukses.
if (!$stmt) {
    http_response_code(500); // Vendos kodin HTTP 500 që tregon gabim të brendshëm të serverit.
    exit('Nuk mund të hapet profili.'); // Shfaq mesazhin dhe ndalon programin.
}

// Lidh ID-në e përdoruesit me parametrin e kërkesës SQL si numër të plotë.
$stmt->bind_param('i', $userId);

// Ekzekuton kërkesën SQL për marrjen e të dhënave të përdoruesit.
$stmt->execute();

// Merr rreshtin e parë të rezultatit dhe i ruan të dhënat në një varg asociativ.
$user = $stmt->get_result()->fetch_assoc();

// Mbyll kërkesën SQL pasi përfundon marrja e të dhënave.
$stmt->close();

// Kontrollon nëse përdoruesi nuk është gjetur në databazë.
if (!$user) {
    $_SESSION = []; // Zbraz të gjitha të dhënat e ruajtura në sesion.
    session_destroy(); // Shkatërron sesionin aktual të përdoruesit.
    header('Location: login.php'); // E ridrejton përdoruesin te faqja e kyçjes.
    exit; // Ndalon ekzekutimin e kodit.
}

// Krijon funksionin profile_h për pastrimin e tekstit para shfaqjes në HTML.
function profile_h($v): string {
    // Shndërron vlerën në tekst dhe neutralizon karakteret HTML për të parandaluar ekzekutimin e kodit të padëshiruar.
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
} // Përfundon funksioni profile_h.

// Merr rolin e përdoruesit nga databaza; nëse mungon, vendos rolin nxënës/e.
$role = (string)($user['roli'] ?? 'nxenes/e');

?> <!-- Përfundon blloku PHP dhe fillon pjesa HTML. -->

<!DOCTYPE html> <!-- Deklaron përdorimin e standardit HTML5. -->

<html lang="sq"> <!-- Fillon dokumentin HTML dhe përcakton gjuhën shqipe. -->

<head> <!-- Fillon pjesën head të dokumentit. -->

<meta charset="UTF-8"> <!-- Mundëson shfaqjen e saktë të shkronjave shqipe ë dhe ç. -->

<meta name="viewport" content="width=device-width,initial-scale=1"> <!-- Bën që faqja të përshtatet me madhësinë e ekranit të pajisjes. -->

<title>Profili im | Biblioteka Ime</title> <!-- Përcakton titullin që shfaqet në skedën e shfletuesit. -->

<link rel="stylesheet" href="style.css"> <!-- Lidh faqen me skedarin kryesor të stileve CSS. -->

<style> /* Fillon CSS-ja e brendshme që përcakton pamjen e faqes së profilit. */

/* Kufizon gjerësinë e përmbajtjes, e vendos në qendër dhe krijon hapësirë nga anët dhe sipër. */
.profile-wrap {
    max-width:850px;
    margin:55px auto;
    padding:0 20px;
}

/* Përcakton pamjen e kartelës së profilit me sfond të bardhë, kufi, hapësirë të brendshme dhe hije të lehtë. */
.profile-card {
    background:#fff;
    border:1px solid #e7e3d9;
    padding:clamp(24px,5vw,45px);
    box-shadow:0 15px 40px rgba(20,31,45,.07);
}

/* Vendos elementet e kokës së profilit në një rresht, i rreshton në qendër dhe krijon hapësirë ndërmjet tyre. */
.profile-head {
    display:flex;
    align-items:center;
    gap:18px;
    margin-bottom:30px;
}

/* Krijon fotografinë simbolike të përdoruesit në formë rrethi dhe e vendos shkronjën në qendër. */
.profile-avatar {
    width:64px;
    height:64px;
    border-radius:50%;
    display:grid;
    place-items:center;
    background:#e6f3f0;
    color:#147d82;
    font:700 28px Georgia,serif;
}

/* Përcakton madhësinë, fontin dhe hapësirën e titullit kryesor të profilit. */
.profile-head h1 {
    margin:0 0 4px;
    font:700 30px Georgia,serif;
}

/* Përcakton pamjen e tekstit përshkrues nën titullin e profilit. */
.profile-head p {
    margin:0;
    color:#77808c;
    font-size:13px;
}

/* Organizojnë të dhënat e profilit në dy kolona me hapësirë ndërmjet tyre. */
.profile-data {
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:14px;
}

/* Përcakton pamjen e secilës kuti ku shfaqen të dhënat e përdoruesit. */
.profile-item {
    padding:16px;
    background:#f7f6f1;
    border:1px solid #ebe8df;
}

/* Stilizon etiketat e vogla të të dhënave, si emri, username dhe email-i. */
.profile-item small {
    display:block;
    color:#77808c;
    font-size:10px;
    letter-spacing:.12em;
    text-transform:uppercase;
    margin-bottom:6px;
}

/* Përcakton pamjen e tekstit kryesor të të dhënave dhe lejon ndarjen e tekstit të gjatë. */
.profile-item strong {
    overflow-wrap:anywhere;
    font-size:14px;
}

/* Vendos butonat e veprimeve në një rresht, me hapësirë ndërmjet tyre dhe mundësi kalimi në rresht tjetër. */
.profile-actions {
    display:flex;
    gap:12px;
    flex-wrap:wrap;
    margin-top:25px;
}

/* Përcakton pamjen e lidhjeve që shërbejnë si butona në fund të profilit. */
.profile-actions a {
    padding:12px 17px;
    background:#1fa8a8;
    color:#102331;
    text-decoration:none;
    font-size:12px;
    font-weight:700;
}

/* Jep një pamje të ndryshme butonit që ka klasën secondary. */
.profile-actions a.secondary {
    background:#172235;
    color:#fff;
}

/* Përshtat faqen për ekranet me gjerësi deri në 560 pikselë. */
@media(max-width:560px) {

    /* Vendos të dhënat në një kolonë të vetme për telefonat. */
    .profile-data {
        grid-template-columns:1fr;
    }

    /* Zvogëlon madhësinë e titullit të profilit në ekranet e vogla. */
    .profile-head h1 {
        font-size:24px;
    }
} /* Përfundon përshtatja për ekranet e vogla. */

</style> <!-- Përfundon CSS-ja e brendshme. -->

<link rel="preconnect" href="https://fonts.googleapis.com"> <!-- Përgatit lidhjen me Google Fonts për ngarkim më të shpejtë të fonteve. -->

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@500;700&display=swap" rel="stylesheet"> <!-- Importon fontet DM Sans dhe Playfair Display për dizajnin e faqes. -->

<link rel="stylesheet" href="theme.css?v=1"> <!-- Përfshin skedarin që përmban ngjyrat dhe stilet e temës. -->

</head> <!-- Përfundon pjesën head të dokumentit. -->

<body> <!-- Fillon pjesa e dukshme e faqes. -->

<header class="topbar"> <!-- Krijon shiritin e sipërm të faqes ku vendosen logoja dhe navigimi. -->

<a class="brand" href="index.php"> <!-- Krijon logon si lidhje që dërgon te ballina. -->

<span>📚 Biblioteka Ime</span> <!-- Shfaq ikonën e librave dhe emrin e bibliotekës. -->

</a> <!-- Përfundon lidhjen e logos. -->

<nav> <!-- Fillon menynë e navigimit të faqes. -->

<a href="index.php">Ballina</a> <!-- Krijon lidhjen për t'u kthyer në faqen kryesore. -->

<a href="dashboard.php">Paneli</a> <!-- Krijon lidhjen që dërgon përdoruesin te paneli i tij. -->

<a href="logout.php">Dil</a> <!-- Krijon lidhjen që përdoret për të dalë nga llogaria. -->

</nav> <!-- Përfundon menynë e navigimit. -->

</header> <!-- Përfundon shiritin e sipërm. -->

<main class="profile-wrap"> <!-- Fillon përmbajtjen kryesore dhe kufizon gjerësinë e saj. -->

<section class="profile-card"> <!-- Krijon kartelën kryesore ku paraqiten të dhënat e profilit. -->

<div class="profile-head"> <!-- Fillon pjesën e sipërme të kartelës së profilit. -->

<div class="profile-avatar"><?= profile_h(mb_strtoupper(mb_substr((string)$user['emri'],0,1,'UTF-8'),'UTF-8')) ?></div> <!-- Merr shkronjën e parë të emrit, e kthen në shkronjë të madhe dhe e shfaq si simbol të profilit duke pastruar daljen HTML. -->

<div> <!-- Krijon një bllok për titullin dhe përshkrimin e profilit. -->

<h1>Profili im</h1> <!-- Shfaq titullin kryesor të faqes së profilit. -->

<p>Të dhënat e llogarisë tënde në Biblioteka Ime</p> <!-- Shfaq një përshkrim të shkurtër për informacionet e llogarisë. -->

</div> <!-- Përfundon bllokun e titullit dhe përshkrimit. -->

</div> <!-- Përfundon pjesën e sipërme të profilit. -->

<div class="profile-data"> <!-- Fillon pjesën ku paraqiten të dhënat personale të përdoruesit. -->

<div class="profile-item"> <!-- Krijon kutinë e parë për emrin e plotë. -->

<small>Emri i plotë</small> <!-- Shfaq etiketën që tregon se të dhënat më poshtë janë emri i plotë. -->

<strong><?= profile_h($user['emri']) ?></strong> <!-- Merr emrin nga databaza, e pastron dhe e shfaq në faqe. -->

</div> <!-- Përfundon kutinë e emrit. -->

<div class="profile-item"> <!-- Krijon kutinë e dytë për username-in. -->

<small>Username</small> <!-- Shfaq etiketën e emrit të përdoruesit. -->

<strong><?= profile_h($user['username']) ?></strong> <!-- Merr username-in nga databaza dhe e shfaq në mënyrë të sigurt. -->

</div> <!-- Përfundon kutinë e username-it. -->

<div class="profile-item"> <!-- Krijon kutinë e tretë për email-in. -->

<small>Email</small> <!-- Shfaq etiketën për adresën e email-it. -->

<strong><?= profile_h($user['email']) ?></strong> <!-- Merr email-in nga databaza dhe e shfaq pas pastrimit të karaktereve HTML. -->

</div> <!-- Përfundon kutinë e email-it. -->

<div class="profile-item"> <!-- Krijon kutinë e katërt për rolin e përdoruesit. -->

<small>Roli</small> <!-- Shfaq etiketën që tregon rolin e llogarisë. -->

<strong><?= profile_h($role) ?></strong> <!-- Shfaq rolin e përdoruesit, të marrë nga databaza. -->

</div> <!-- Përfundon kutinë e rolit. -->

</div> <!-- Përfundon pjesën e të dhënave të profilit. -->

<div class="profile-actions"> <!-- Krijon pjesën ku vendosen butonat e veprimeve të profilit. -->

<a href="dashboard.php">Kthehu te paneli →</a> <!-- Krijon butonin që e kthen përdoruesin te paneli kryesor. -->

<a class="secondary" href="huazimet.php">Huazimet e mia</a> <!-- Krijon butonin që dërgon përdoruesin te faqja e huazimeve të tij. -->

</div> <!-- Përfundon pjesën e butonave. -->

</section> <!-- Përfundon kartelën e profilit. -->

</main> <!-- Përfundon përmbajtjen kryesore të faqes. -->

<footer>© <?= date('Y') ?> Biblioteka Ime</footer> <!-- Shfaq vitin aktual automatikisht dhe emrin e bibliotekës në fund të faqes. -->

</body> <!-- Përfundon pjesën e dukshme të dokumentit. -->

</html> <!-- Përfundon dokumentin HTML. -->
