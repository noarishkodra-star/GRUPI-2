<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/db.php';

if (isset($_GET['lang']) && in_array($_GET['lang'], ['sq', 'en'], true)) {
    $_SESSION['site_lang'] = $_GET['lang'];
}
$lang = $_SESSION['site_lang'] ?? 'sq';
$isEn = $lang === 'en';
$loggedIn = !empty($_SESSION['user_id']);
$role = mb_strtolower(trim((string)($_SESSION['roli'] ?? '')), 'UTF-8');
$name = (string)($_SESSION['emri'] ?? '');
$isManager = in_array($role, ['administrator', 'admin', 'punetor', 'punetor/e', 'punëtor', 'punëtor/e', 'puntor', 'puntor/e'], true);
$catalogUrl = $loggedIn ? ($isManager ? 'book.php' : 'explorimilibrat.php') : 'login.php';
$search = trim((string)($_GET['kerko'] ?? ''));
$books = [];
$dbError = false;

function h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

try {
    if ($search !== '') {
        $stmt = $conn->prepare('SELECT id, titulli, autori, kategoria, sasia FROM books WHERE titulli LIKE ? OR autori LIKE ? OR kategoria LIKE ? ORDER BY id DESC LIMIT 6');
        if (!$stmt) throw new RuntimeException('Query preparation failed');
        $term = '%' . $search . '%';
        $stmt->bind_param('sss', $term, $term, $term);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = $conn->query('SELECT id, titulli, autori, kategoria, sasia FROM books ORDER BY id DESC LIMIT 6');
        if (!$result) throw new RuntimeException('Query failed');
    }
    while ($row = $result->fetch_assoc()) $books[] = $row;
    if (isset($stmt) && $stmt instanceof mysqli_stmt) $stmt->close();
} catch (Throwable $e) {
    $dbError = true;
}

$t = [
    'brand' => $isEn ? 'MY LIBRARY' : 'BIBLIOTEKA IME',
    'home' => $isEn ? 'Home' : 'Ballina',
    'catalog' => $isEn ? 'Book catalogue' : 'Katalogu',
    'myLoans' => $isEn ? 'My loans' : 'Huazimet e mia',
    'panel' => $isEn ? 'Dashboard' : 'Paneli',
    'login' => $isEn ? 'Sign in' : 'Kyçu',
    'register' => $isEn ? 'Create account' : 'Regjistrohu',
    'logout' => $isEn ? 'Sign out' : 'Dil',
    'eyebrow' => $isEn ? 'READ · LEARN · DISCOVER' : 'LEXO · MËSO · ZBULO',
    'headline1' => $isEn ? 'A WORLD OF' : 'NJË BOTË ME',
    'headline2' => $isEn ? 'BOOKS, JUST' : 'LIBRA, VETËM',
    'headline3' => $isEn ? 'A PAGE AWAY.' : 'NJË FAQE LARG.',
    'intro' => $isEn ? 'Discover new stories, explore knowledge and find your next favourite book in one welcoming library.' : 'Zbulo histori të reja, eksploro dijen dhe gjej librin tënd të radhës në një bibliotekë të hapur për të gjithë.',
    'explore' => $isEn ? 'Explore books' : 'Eksploro librat',
    'join' => $isEn ? 'Join the library' : 'Bëhu pjesë e bibliotekës',
    'searchTitle' => $isEn ? 'Find your next read' : 'Gjej librin tënd të radhës',
    'searchHint' => $isEn ? 'Search by title, author or category...' : 'Kërko sipas titullit, autorit ose kategorisë...',
    'search' => $isEn ? 'Search' : 'Kërko',
    'latest' => $isEn ? 'Recently added' : 'Librat e fundit',
    'latestSub' => $isEn ? 'A selection from our growing collection.' : 'Një përzgjedhje nga koleksioni ynë në rritje.',
    'all' => $isEn ? 'View full catalogue' : 'Shiko katalogun e plotë',
    'empty' => $isEn ? 'No books found. Try another search.' : 'Nuk u gjet asnjë libër. Provo një kërkim tjetër.',
    'error' => $isEn ? 'The book list is temporarily unavailable.' : 'Lista e librave nuk është e disponueshme për momentin.',
    'available' => $isEn ? 'Available' : 'Në dispozicion',
    'unavailable' => $isEn ? 'Unavailable' : 'Nuk ka kopje',
    'why' => $isEn ? 'A better way to discover books' : 'Një mënyrë më e mirë për të zbuluar libra',
    'whySub' => $isEn ? 'Everything you need to make reading part of your everyday life.' : 'Gjithçka që të duhet për ta bërë leximin pjesë të përditshmërisë.',
    'feature1' => $isEn ? 'A growing collection' : 'Koleksion në rritje',
    'feature1d' => $isEn ? 'Explore books across different subjects, genres and interests.' : 'Eksploro libra nga fusha, zhanre dhe interesa të ndryshme.',
    'feature2' => $isEn ? 'Easy reservations' : 'Rezervim i lehtë',
    'feature2d' => $isEn ? 'Reserve an available title and keep track of your loans.' : 'Rezervo një libër në dispozicion dhe përcilli huazimet e tua.',
    'feature3' => $isEn ? 'For every reader' : 'Për çdo lexues',
    'feature3d' => $isEn ? 'A simple, welcoming experience for students and staff.' : 'Një përvojë e thjeshtë dhe e këndshme për nxënës e punonjës.',
    'cta' => $isEn ? 'Your next great read is waiting.' : 'Libri yt i radhës po të pret.',
    'ctaSub' => $isEn ? 'Create an account and start exploring the library.' : 'Krijo një llogari dhe fillo të eksplorosh bibliotekën.',
    'footer' => $isEn ? 'A place for curiosity, learning and stories.' : 'Një vend për kureshtje, mësim dhe histori.'
];
?>
<!DOCTYPE html>
<html lang="<?= $isEn ? 'en' : 'sq' ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="Biblioteka Ime — eksploro libra, rezervo dhe lexo.">
<title><?= h($t['brand']) ?> | <?= $isEn ? 'Discover your next read' : 'Zbulo librin tënd të radhës' ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="theme.css?v=1">
</head>
<body class="library-home">
<header class="main-nav">
  <a class="brand-mark" href="index.php"><span class="brand-icon">B</span><span><?= h($t['brand']) ?><small>READING COMMUNITY</small></span></a>
  <button class="mobile-menu" type="button" aria-label="Open navigation" onclick="document.querySelector('.nav-links').classList.toggle('open')">☰</button>
  <nav class="nav-links">
    <a class="active" href="index.php"><?= h($t['home']) ?></a>
    <a href="<?= h($catalogUrl) ?>"><?= h($t['catalog']) ?></a>
    <?php if ($loggedIn): ?>
      <a href="huazimet.php"><?= h($t['myLoans']) ?></a>
      <a href="dashboard.php"><?= h($t['panel']) ?></a>
      <a class="nav-cta" href="logout.php"><?= h($t['logout']) ?></a>
    <?php else: ?>
      <a href="login.php"><?= h($t['login']) ?></a>
      <a class="nav-cta" href="register.php"><?= h($t['register']) ?></a>
    <?php endif; ?>
    <div class="language-switch"><a class="<?= !$isEn ? 'selected' : '' ?>" href="?lang=sq<?= $search !== '' ? '&kerko=' . urlencode($search) : '' ?>">SQ</a><a class="<?= $isEn ? 'selected' : '' ?>" href="?lang=en<?= $search !== '' ? '&kerko=' . urlencode($search) : '' ?>">EN</a></div>
  </nav>
</header>
<main>
<section class="library-hero">
  <div class="hero-glow"></div><div class="hero-copy">
    <div class="eyebrow"><span></span><?= h($t['eyebrow']) ?></div>
    <h1><?= h($t['headline1']) ?><br><?= h($t['headline2']) ?><br><em><?= h($t['headline3']) ?></em></h1>
    <p><?= h($t['intro']) ?></p>
    <div class="hero-buttons"><a class="button button-teal" href="<?= h($catalogUrl) ?>"><?= h($t['explore']) ?> <span>→</span></a><?php if (!$loggedIn): ?><a class="button button-ghost" href="register.php"><?= h($t['join']) ?></a><?php else: ?><a class="button button-ghost" href="huazimet.php"><?= h($t['myLoans']) ?></a><?php endif; ?></div>
    <div class="hero-meta"><span>01 <b>DISCOVER</b></span><i></i><span>02 <b>RESERVE</b></span><i></i><span>03 <b>ENJOY READING</b></span></div>
  </div>
  <div class="hero-art" aria-hidden="true"><div class="book-orbit orbit-one"></div><div class="book-orbit orbit-two"></div><div class="hero-book book-back">✦</div><div class="hero-book book-front"><span>THE<br>POWER OF<br><b>STORIES</b></span><small>LIBRARY EDITION</small></div><div class="floating-note">A NEW CHAPTER<br><b>STARTS HERE</b></div></div>
  <div class="hero-watermark">READ</div>
</section>
<section class="search-section" id="search">
  <div><span class="section-kicker">THE COLLECTION</span><h2><?= h($t['searchTitle']) ?></h2></div>
  <form class="search-form" method="get" action="index.php"><input type="hidden" name="lang" value="<?= h($lang) ?>"><input type="search" name="kerko" value="<?= h($search) ?>" placeholder="<?= h($t['searchHint']) ?>" aria-label="<?= h($t['searchHint']) ?>"><button type="submit"><?= h($t['search']) ?> <span>→</span></button></form>
</section>
<section class="books-section" id="books">
  <div class="section-heading"><div><span class="section-kicker">CURATED FOR YOU</span><h2><?= h($t['latest']) ?></h2><p><?= h($t['latestSub']) ?></p></div><a class="text-link" href="<?= h($catalogUrl) ?>"><?= h($t['all']) ?> <span>↗</span></a></div>
  <?php if ($dbError): ?><div class="notice notice-error"><?= h($t['error']) ?></div>
  <?php elseif (!$books): ?><div class="empty-state"><div>⌕</div><p><?= h($t['empty']) ?></p></div>
  <?php else: ?><div class="book-grid">
    <?php foreach ($books as $i => $book): $coverClass = 'cover-tone-' . (($i % 6) + 1); ?>
      <article class="book-card"><div class="book-cover <?= h($coverClass) ?>"><div class="cover-frame"><span class="cover-symbol">✦</span><strong><?= h(mb_strtoupper(mb_substr((string)$book['titulli'], 0, 1, 'UTF-8'), 'UTF-8')) ?></strong><small><?= h($isEn ? 'A BOOK TO DISCOVER' : 'NJË LIBËR PËR TA ZBULUAR') ?></small></div><span class="cover-category"><?= h($book['kategoria']) ?></span></div><div class="book-info"><h3><?= h($book['titulli']) ?></h3><p><?= h($book['autori']) ?></p><div class="book-card-bottom"><span class="stock <?= (int)$book['sasia'] > 0 ? 'in-stock' : 'out-stock' ?>"><i></i><?= (int)$book['sasia'] > 0 ? h($t['available']) : h($t['unavailable']) ?></span><a href="<?= h($catalogUrl) ?>" aria-label="<?= h($t['explore']) ?>">↗</a></div></div></article>
    <?php endforeach; ?>
  </div><?php endif; ?>
</section>
<section class="difference-section"><div class="section-heading centered"><div><span class="section-kicker">WHY BIBLIOTEKA IME</span><h2><?= h($t['why']) ?></h2><p><?= h($t['whySub']) ?></p></div></div><div class="feature-grid"><article class="feature-card"><span class="feature-number">01</span><div class="feature-icon">▤</div><h3><?= h($t['feature1']) ?></h3><p><?= h($t['feature1d']) ?></p></article><article class="feature-card"><span class="feature-number">02</span><div class="feature-icon">↗</div><h3><?= h($t['feature2']) ?></h3><p><?= h($t['feature2d']) ?></p></article><article class="feature-card"><span class="feature-number">03</span><div class="feature-icon">✧</div><h3><?= h($t['feature3']) ?></h3><p><?= h($t['feature3d']) ?></p></article></div></section>
<section class="library-cta"><div><span class="section-kicker">TURN THE PAGE</span><h2><?= h($t['cta']) ?></h2><p><?= h($t['ctaSub']) ?></p></div><a class="button button-dark" href="<?= $loggedIn ? h($catalogUrl) : 'register.php' ?>"><?= h($loggedIn ? $t['explore'] : $t['register']) ?> <span>→</span></a></section>
</main>
<footer class="library-footer"><a class="brand-mark" href="index.php"><span class="brand-icon">B</span><span><?= h($t['brand']) ?><small>READING COMMUNITY</small></span></a><p><?= h($t['footer']) ?></p><span>© <?= date('Y') ?> <?= h($t['brand']) ?></span></footer>
</body></html>
