<?php // fillon kodi PHP
if (session_status() === PHP_SESSION_NONE) session_start(); // menaxhon sesionin e përdoruesit
require_once __DIR__ . '/db.php'; // përfshin skedarin e nevojshëm

if (isset($_GET['lang']) && in_array($_GET['lang'], ['sq', 'en'], true)) { // kontrollon kushtin
    $_SESSION['site_lang'] = $_GET['lang']; // vendos vlerën e _SESSION
} // mbyll bllokun
$lang = $_SESSION['site_lang'] ?? 'sq'; // vendos vlerën e lang
$isEn = $lang === 'en'; // vendos vlerën e isEn
$loggedIn = !empty($_SESSION['user_id']); // vendos vlerën e loggedIn
$role = mb_strtolower(trim((string)($_SESSION['roli'] ?? '')), 'UTF-8'); // vendos vlerën e role
$name = (string)($_SESSION['emri'] ?? ''); // vendos vlerën e name
$isManager = in_array($role, ['administrator', 'admin', 'punetor', 'punetor/e', 'punëtor', 'punëtor/e', 'puntor', 'puntor/e'], true); // vendos vlerën e isManager
$catalogUrl = $loggedIn ? ($isManager ? 'book.php' : 'explorimilibrat.php') : 'login.php'; // vendos vlerën e catalogUrl
$search = trim((string)($_GET['kerko'] ?? '')); // vendos vlerën e search
$books = []; // vendos vlerën e books
$dbError = false; // vendos vlerën e dbError

function h($value): string { // funksioni h
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); // kthen rezultatin
} // mbyll bllokun

try { // provon veprimin
    if ($search !== '') { // kontrollon kushtin
        $stmt = $conn->prepare('SELECT id, titulli, autori, kategoria, sasia FROM books WHERE titulli LIKE ? OR autori LIKE ? OR kategoria LIKE ? ORDER BY id DESC LIMIT 6'); // përgatit kërkesën SQL
        if (!$stmt) throw new RuntimeException('Query preparation failed'); // kontrollon kushtin
        $term = '%' . $search . '%'; // vendos vlerën e term
        $stmt->bind_param('sss', $term, $term, $term); // lidh vlerat me kërkesën
        $stmt->execute(); // ekzekuton kërkesën
        $result = $stmt->get_result(); // vendos vlerën e result
    } else { // rasti përndryshe
        $result = $conn->query('SELECT id, titulli, autori, kategoria, sasia FROM books ORDER BY id DESC LIMIT 6'); // lexon të dhëna nga databaza
        if (!$result) throw new RuntimeException('Query failed'); // kontrollon kushtin
    } // mbyll bllokun
    while ($row = $result->fetch_assoc()) $books[] = $row; // lexon rreshtin nga rezultati
    if (isset($stmt) && $stmt instanceof mysqli_stmt) $stmt->close(); // mbyll kërkesën
} catch (Throwable $e) { // kap gabimin
    $dbError = true; // vendos vlerën e dbError
} // mbyll bllokun

$t = [ // vendos vlerën e t
    'brand' => $isEn ? 'MY LIBRARY' : 'BIBLIOTEKA IME', // çift çelës dhe vlerë
    'home' => $isEn ? 'Home' : 'Ballina', // çift çelës dhe vlerë
    'catalog' => $isEn ? 'Book catalogue' : 'Katalogu', // çift çelës dhe vlerë
    'myLoans' => $isEn ? 'My loans' : 'Huazimet e mia', // çift çelës dhe vlerë
    'panel' => $isEn ? 'Dashboard' : 'Paneli', // çift çelës dhe vlerë
    'login' => $isEn ? 'Sign in' : 'Kyçu', // çift çelës dhe vlerë
    'register' => $isEn ? 'Create account' : 'Regjistrohu', // çift çelës dhe vlerë
    'logout' => $isEn ? 'Sign out' : 'Dil', // çift çelës dhe vlerë
    'eyebrow' => $isEn ? 'READ · LEARN · DISCOVER' : 'LEXO · MËSO · ZBULO', // çift çelës dhe vlerë
    'headline1' => $isEn ? 'A WORLD OF' : 'NJË BOTË ME', // çift çelës dhe vlerë
    'headline2' => $isEn ? 'BOOKS, JUST' : 'LIBRA, VETËM', // çift çelës dhe vlerë
    'headline3' => $isEn ? 'A PAGE AWAY.' : 'NJË FAQE LARG.', // çift çelës dhe vlerë
    'intro' => $isEn ? 'Discover new stories, explore knowledge and find your next favourite book in one welcoming library.' : 'Zbulo histori të reja, eksploro dijen dhe gjej librin tënd të radhës në një bibliotekë të hapur për të gjithë.', // çift çelës dhe vlerë
    'explore' => $isEn ? 'Explore books' : 'Eksploro librat', // çift çelës dhe vlerë
    'join' => $isEn ? 'Join the library' : 'Bëhu pjesë e bibliotekës', // çift çelës dhe vlerë
    'searchTitle' => $isEn ? 'Find your next read' : 'Gjej librin tënd të radhës', // çift çelës dhe vlerë
    'searchHint' => $isEn ? 'Search by title, author or category...' : 'Kërko sipas titullit, autorit ose kategorisë...', // çift çelës dhe vlerë
    'search' => $isEn ? 'Search' : 'Kërko', // çift çelës dhe vlerë
    'latest' => $isEn ? 'Recently added' : 'Librat e fundit', // çift çelës dhe vlerë
    'latestSub' => $isEn ? 'A selection from our growing collection.' : 'Një përzgjedhje nga koleksioni ynë në rritje.', // çift çelës dhe vlerë
    'all' => $isEn ? 'View full catalogue' : 'Shiko katalogun e plotë', // çift çelës dhe vlerë
    'empty' => $isEn ? 'No books found. Try another search.' : 'Nuk u gjet asnjë libër. Provo një kërkim tjetër.', // çift çelës dhe vlerë
    'error' => $isEn ? 'The book list is temporarily unavailable.' : 'Lista e librave nuk është e disponueshme për momentin.', // çift çelës dhe vlerë
    'available' => $isEn ? 'Available' : 'Në dispozicion', // çift çelës dhe vlerë
    'unavailable' => $isEn ? 'Unavailable' : 'Nuk ka kopje', // çift çelës dhe vlerë
    'why' => $isEn ? 'A better way to discover books' : 'Një mënyrë më e mirë për të zbuluar libra', // çift çelës dhe vlerë
    'whySub' => $isEn ? 'Everything you need to make reading part of your everyday life.' : 'Gjithçka që të duhet për ta bërë leximin pjesë të përditshmërisë.', // çift çelës dhe vlerë
    'feature1' => $isEn ? 'A growing collection' : 'Koleksion në rritje', // çift çelës dhe vlerë
    'feature1d' => $isEn ? 'Explore books across different subjects, genres and interests.' : 'Eksploro libra nga fusha, zhanre dhe interesa të ndryshme.', // çift çelës dhe vlerë
    'feature2' => $isEn ? 'Easy reservations' : 'Rezervim i lehtë', // çift çelës dhe vlerë
    'feature2d' => $isEn ? 'Reserve an available title and keep track of your loans.' : 'Rezervo një libër në dispozicion dhe përcilli huazimet e tua.', // çift çelës dhe vlerë
    'feature3' => $isEn ? 'For every reader' : 'Për çdo lexues', // çift çelës dhe vlerë
    'feature3d' => $isEn ? 'A simple, welcoming experience for students and staff.' : 'Një përvojë e thjeshtë dhe e këndshme për nxënës e punonjës.', // çift çelës dhe vlerë
    'cta' => $isEn ? 'Your next great read is waiting.' : 'Libri yt i radhës po të pret.', // çift çelës dhe vlerë
    'ctaSub' => $isEn ? 'Create an account and start exploring the library.' : 'Krijo një llogari dhe fillo të eksplorosh bibliotekën.', // çift çelës dhe vlerë
    'footer' => $isEn ? 'A place for curiosity, learning and stories.' : 'Një vend për kureshtje, mësim dhe histori.' // çift çelës dhe vlerë
]; // mbyll bllokun
?> <!-- tekst ose element i faqes -->
<!DOCTYPE html> <!-- dokument HTML5 -->
<html lang="<?= $isEn ? 'en' : 'sq' ?>"> <!-- tekst ose element i faqes -->
<head> <!-- koka e dokumentit -->
<meta charset="UTF-8"> <!-- të dhëna për shfletuesin -->
<meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- të dhëna për shfletuesin -->
<meta name="description" content="Biblioteka Ime — eksploro libra, rezervo dhe lexo."> <!-- të dhëna për shfletuesin -->
<title><?= h($t['brand']) ?> | <?= $isEn ? 'Discover your next read' : 'Zbulo librin tënd të radhës' ?></title> <!-- titulli i skedës -->
<link rel="preconnect" href="https://fonts.googleapis.com"> <!-- lidh stilet ose fontet -->
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin> <!-- lidh stilet ose fontet -->
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet"> <!-- lidh stilet ose fontet -->
<link rel="stylesheet" href="style.css"> <!-- lidh stilet ose fontet -->
<link rel="preconnect" href="https://fonts.googleapis.com"> <!-- lidh stilet ose fontet -->
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@500;700&display=swap" rel="stylesheet"> <!-- lidh stilet ose fontet -->
<link rel="stylesheet" href="theme.css?v=1"> <!-- lidh stilet ose fontet -->
</head> <!-- mbyll elementin head -->
<body class="library-home"> <!-- trupi i faqes -->
<header class="main-nav"> <!-- koka e dokumentit -->
  <a class="brand-mark" href="index.php"><span class="brand-icon">B</span><span><?= h($t['brand']) ?><small>READING COMMUNITY</small></span></a> <!-- link -->
  <button class="mobile-menu" type="button" aria-label="Open navigation" onclick="document.querySelector('.nav-links').classList.toggle('open')">☰</button> <!-- buton -->
  <nav class="nav-links"> <!-- menyja -->
    <a class="active" href="index.php"><?= h($t['home']) ?></a> <!-- link -->
    <a href="<?= h($catalogUrl) ?>"><?= h($t['catalog']) ?></a> <!-- link -->
    <?php if ($loggedIn): ?> <!-- fillon kodi PHP -->
      <a href="huazimet.php"><?= h($t['myLoans']) ?></a> <!-- link -->
      <a href="dashboard.php"><?= h($t['panel']) ?></a> <!-- link -->
      <a class="nav-cta" href="logout.php"><?= h($t['logout']) ?></a> <!-- link -->
    <?php else: ?> <!-- fillon kodi PHP -->
      <a href="login.php"><?= h($t['login']) ?></a> <!-- link -->
      <a class="nav-cta" href="register.php"><?= h($t['register']) ?></a> <!-- link -->
    <?php endif; ?> <!-- fillon kodi PHP -->
    <div class="language-switch"><a class="<?= !$isEn ? 'selected' : '' ?>" href="?lang=sq<?= $search !== '' ? '&kerko=' . urlencode($search) : '' ?>">SQ</a><a class="<?= $isEn ? 'selected' : '' ?>" href="?lang=en<?= $search !== '' ? '&kerko=' . urlencode($search) : '' ?>">EN</a></div> <!-- link -->
  </nav> <!-- mbyll elementin nav -->
</header> <!-- mbyll elementin header -->
<main> <!-- përmbajtja kryesore -->
<section class="library-hero"> <!-- seksion i faqes -->
  <div class="hero-glow"></div><div class="hero-copy"> <!-- kuti përmbajtjeje -->
    <div class="eyebrow"><span></span><?= h($t['eyebrow']) ?></div> <!-- kuti përmbajtjeje -->
    <h1><?= h($t['headline1']) ?><br><?= h($t['headline2']) ?><br><em><?= h($t['headline3']) ?></em></h1> <!-- titull -->
    <p><?= h($t['intro']) ?></p> <!-- paragraf -->
    <div class="hero-buttons"><a class="button button-teal" href="<?= h($catalogUrl) ?>"><?= h($t['explore']) ?> <span>→</span></a><?php if (!$loggedIn): ?><a class="button button-ghost" href="register.php"><?= h($t['join']) ?></a><?php else: ?><a class="button button-ghost" href="huazimet.php"><?= h($t['myLoans']) ?></a><?php endif; ?></div> <!-- link -->
    <div class="hero-meta"><span>01 <b>DISCOVER</b></span><i></i><span>02 <b>RESERVE</b></span><i></i><span>03 <b>ENJOY READING</b></span></div> <!-- kuti përmbajtjeje -->
  </div> <!-- mbyll elementin div -->
  <div class="hero-art" aria-hidden="true"><div class="book-orbit orbit-one"></div><div class="book-orbit orbit-two"></div><div class="hero-book book-back">✦</div><div class="hero-book book-front"><span>THE<br>POWER OF<br><b>STORIES</b></span><small>LIBRARY EDITION</small></div><div class="floating-note">A NEW CHAPTER<br><b>STARTS HERE</b></div></div> <!-- kuti përmbajtjeje -->
  <div class="hero-watermark">READ</div> <!-- kuti përmbajtjeje -->
</section> <!-- mbyll elementin section -->
<section class="search-section" id="search"> <!-- seksion i faqes -->
  <div><span class="section-kicker">THE COLLECTION</span><h2><?= h($t['searchTitle']) ?></h2></div> <!-- titull -->
  <form class="search-form" method="get" action="index.php"><input type="hidden" name="lang" value="<?= h($lang) ?>"><input type="search" name="kerko" value="<?= h($search) ?>" placeholder="<?= h($t['searchHint']) ?>" aria-label="<?= h($t['searchHint']) ?>"><button type="submit"><?= h($t['search']) ?> <span>→</span></button></form> <!-- formular -->
</section> <!-- mbyll elementin section -->
<section class="books-section" id="books"> <!-- seksion i faqes -->
  <div class="section-heading"><div><span class="section-kicker">CURATED FOR YOU</span><h2><?= h($t['latest']) ?></h2><p><?= h($t['latestSub']) ?></p></div><a class="text-link" href="<?= h($catalogUrl) ?>"><?= h($t['all']) ?> <span>↗</span></a></div> <!-- titull -->
  <?php if ($dbError): ?><div class="notice notice-error"><?= h($t['error']) ?></div> <!-- fillon kodi PHP -->
  <?php elseif (!$books): ?><div class="empty-state"><div>⌕</div><p><?= h($t['empty']) ?></p></div> <!-- fillon kodi PHP -->
  <?php else: ?><div class="book-grid"> <!-- fillon kodi PHP -->
    <?php foreach ($books as $i => $book): $coverClass = 'cover-tone-' . (($i % 6) + 1); ?> <!-- fillon kodi PHP -->
      <article class="book-card"><div class="book-cover <?= h($coverClass) ?>"><div class="cover-frame"><span class="cover-symbol">✦</span><strong><?= h(mb_strtoupper(mb_substr((string)$book['titulli'], 0, 1, 'UTF-8'), 'UTF-8')) ?></strong><small><?= h($isEn ? 'A BOOK TO DISCOVER' : 'NJË LIBËR PËR TA ZBULUAR') ?></small></div><span class="cover-category"><?= h($book['kategoria']) ?></span></div><div class="book-info"><h3><?= h($book['titulli']) ?></h3><p><?= h($book['autori']) ?></p><div class="book-card-bottom"><span class="stock <?= (int)$book['sasia'] > 0 ? 'in-stock' : 'out-stock' ?>"><i></i><?= (int)$book['sasia'] > 0 ? h($t['available']) : h($t['unavailable']) ?></span><a href="<?= h($catalogUrl) ?>" aria-label="<?= h($t['explore']) ?>">↗</a></div></div></article> <!-- kartë përmbajtjeje -->
    <?php endforeach; ?> <!-- fillon kodi PHP -->
  </div><?php endif; ?> <!-- mbyll elementin div -->
</section> <!-- mbyll elementin section -->
<section class="difference-section"><div class="section-heading centered"><div><span class="section-kicker">WHY BIBLIOTEKA IME</span><h2><?= h($t['why']) ?></h2><p><?= h($t['whySub']) ?></p></div></div><div class="feature-grid"><article class="feature-card"><span class="feature-number">01</span><div class="feature-icon">▤</div><h3><?= h($t['feature1']) ?></h3><p><?= h($t['feature1d']) ?></p></article><article class="feature-card"><span class="feature-number">02</span><div class="feature-icon">↗</div><h3><?= h($t['feature2']) ?></h3><p><?= h($t['feature2d']) ?></p></article><article class="feature-card"><span class="feature-number">03</span><div class="feature-icon">✧</div><h3><?= h($t['feature3']) ?></h3><p><?= h($t['feature3d']) ?></p></article></div></section> <!-- seksion i faqes -->
<section class="library-cta"><div><span class="section-kicker">TURN THE PAGE</span><h2><?= h($t['cta']) ?></h2><p><?= h($t['ctaSub']) ?></p></div><a class="button button-dark" href="<?= $loggedIn ? h($catalogUrl) : 'register.php' ?>"><?= h($loggedIn ? $t['explore'] : $t['register']) ?> <span>→</span></a></section> <!-- seksion i faqes -->
</main> <!-- mbyll elementin main -->
<footer class="library-footer"><a class="brand-mark" href="index.php"><span class="brand-icon">B</span><span><?= h($t['brand']) ?><small>READING COMMUNITY</small></span></a><p><?= h($t['footer']) ?></p><span>© <?= date('Y') ?> <?= h($t['brand']) ?></span></footer> <!-- fundi i faqes -->
</body></html> <!-- mbyll elementin body -->
