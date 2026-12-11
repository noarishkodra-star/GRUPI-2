<?php

// Kontrollon nëse sesioni nuk është aktiv dhe e fillon atë.
if (session_status() === PHP_SESSION_NONE) session_start();

// Përfshin lidhjen me databazën.
require_once __DIR__ . '/db.php';

// Kontrollon nëse është zgjedhur një gjuhë përmes URL-së.
// Lejohen vetëm gjuhët shqip (sq) dhe anglisht (en).
if (isset($_GET['lang']) && in_array($_GET['lang'], ['sq', 'en'], true)) {
    $_SESSION['site_lang'] = $_GET['lang'];
}

// Merr gjuhën e ruajtur në sesion.
// Nëse nuk është zgjedhur gjuhë, përdoret shqipja.
$lang = $_SESSION['site_lang'] ?? 'sq';

// Kontrollon nëse gjuha e zgjedhur është anglisht.
$isEn = $lang === 'en';

// Kontrollon nëse përdoruesi është i kyçur.
$loggedIn = !empty($_SESSION['user_id']);

// Merr rolin e përdoruesit, largon hapësirat dhe i kthen shkronjat në të vogla.
$role = mb_strtolower(trim((string)($_SESSION['roli'] ?? '')), 'UTF-8');

// Merr emrin e përdoruesit nga sesioni.
$name = (string)($_SESSION['emri'] ?? '');

// Kontrollon nëse përdoruesi ka rol administratori ose punëtori.
$isManager = in_array($role, ['administrator', 'admin', 'punetor', 'punetor/e', 'punëtor', 'punëtor/e', 'puntor', 'puntor/e'], true);

// Përcakton faqen e katalogut sipas kyçjes dhe rolit të përdoruesit.
$catalogUrl = $loggedIn ? ($isManager ? 'book.php' : 'explorimilibrat.php') : 'login.php';

// Merr tekstin që përdoruesi ka shkruar në fushën e kërkimit.
$search = trim((string)($_GET['kerko'] ?? ''));

// Krijon një varg bosh ku do të ruhen librat.
$books = [];

// Variabla që tregon nëse ka ndodhur ndonjë gabim me databazën.
$dbError = false;

// Funksion për pastrimin dhe sigurinë e tekstit para shfaqjes në HTML.
function h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

try {

    // Kontrollon nëse përdoruesi ka shkruar diçka në fushën e kërkimit.
    if ($search !== '') {

        // Përgatit kërkesën SQL për kërkimin e librave
        // sipas titullit, autorit ose kategorisë.
        $stmt = $conn->prepare('SELECT id, titulli, autori, kategoria, sasia FROM books WHERE titulli LIKE ? OR autori LIKE ? OR kategoria LIKE ? ORDER BY id DESC LIMIT 6');

        // Nëse kërkesa SQL nuk përgatitet, krijohet një gabim.
        if (!$stmt) throw new RuntimeException('Query preparation failed');

        // Vendos shenjën % para dhe pas tekstit për kërkim të pjesshëm.
        $term = '%' . $search . '%';

        // Lidh parametrat me kërkesën SQL.
        $stmt->bind_param('sss', $term, $term, $term);

        // Ekzekuton kërkesën për kërkimin e librave.
        $stmt->execute();

        // Merr rezultatet e kërkimit.
        $result = $stmt->get_result();

    } else {

        // Nëse nuk ka kërkim, merr gjashtë librat e fundit të shtuar.
        $result = $conn->query('SELECT id, titulli, autori, kategoria, sasia FROM books ORDER BY id DESC LIMIT 6');

        // Kontrollon nëse kërkesa SQL është ekzekutuar me sukses.
        if (!$result) throw new RuntimeException('Query failed');
    }

    // Kalon nëpër rezultatet e databazës dhe i ruan librat në vargun books.
    while ($row = $result->fetch_assoc()) $books[] = $row;

    // Kontrollon nëse është përdorur një kërkesë e përgatitur dhe e mbyll atë.
    if (isset($stmt) && $stmt instanceof mysqli_stmt) $stmt->close();

} catch (Throwable $e) {

    // Në rast gabimi, aktivizon variablën që tregon problemin me databazën.
    $dbError = true;
}

// Krijon vargun e teksteve që shfaqen në faqe.
// Tekstet ndryshojnë sipas gjuhës së zgjedhur nga përdoruesi.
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
<!-- Përcakton gjuhën e faqes sipas zgjedhjes së përdoruesit. -->
<html lang="<?= $isEn ? 'en' : 'sq' ?>">

<head>
<!-- Përcakton kodimin e karaktereve. -->
<meta charset="UTF-8">

<!-- Përshtat faqen për madhësi të ndryshme të ekranit. -->
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<!-- Përshkrimi i faqes për motorët e kërkimit. -->
<meta name="description" content="Biblioteka Ime — eksploro libra, rezervo dhe lexo.">

<!-- Përcakton titullin që shfaqet në shfletues. -->
<title><?= h($t['brand']) ?> | <?= $isEn ? 'Discover your next read' : 'Zbulo librin tënd të radhës' ?></title>

<!-- Përgatit lidhjen me Google Fonts. -->
<link rel="preconnect" href="https://fonts.googleapis.com">

<!-- Përgatit lidhjen me serverin e fonteve me mbështetje për crossorigin. -->
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<!-- Importon fontet DM Sans dhe Playfair Display. -->
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">

<!-- Lidh faqen me skedarin kryesor CSS. -->
<link rel="stylesheet" href="style.css">

<!-- Përgatit përsëri lidhjen me Google Fonts. -->
<link rel="preconnect" href="https://fonts.googleapis.com">

<!-- Importon fontet për dizajnin shtesë të faqes. -->
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@500;700&display=swap" rel="stylesheet">

<!-- Lidh faqen me skedarin shtesë të dizajnit. -->
<link rel="stylesheet" href="theme.css?v=1">
</head>

<!-- Trupi kryesor i faqes me klasën CSS për ballinën e bibliotekës. -->
<body class="library-home">

<!-- Header-i përmban logon dhe menynë e navigimit. -->
<header class="main-nav">

  <!-- Logoja dhe emri i bibliotekës, që dërgojnë në ballinë. -->
  <a class="brand-mark" href="index.php">

    <!-- Shfaq simbolin e bibliotekës. -->
    <span class="brand-icon">B</span>

    <!-- Shfaq emrin dhe përshkrimin e bibliotekës. -->
    <span><?= h($t['brand']) ?><small>READING COMMUNITY</small></span>
  </a>

  <!-- Butoni për hapjen dhe mbylljen e menysë në pajisjet mobile. -->
  <button class="mobile-menu" type="button" aria-label="Open navigation" onclick="document.querySelector('.nav-links').classList.toggle('open')">☰</button>

  <!-- Menyja kryesore e navigimit. -->
  <nav class="nav-links">

    <!-- Lidhja për në ballinë. -->
    <a class="active" href="index.php"><?= h($t['home']) ?></a>

    <!-- Lidhja për në katalogun e librave. -->
    <a href="<?= h($catalogUrl) ?>"><?= h($t['catalog']) ?></a>

    <!-- Nëse përdoruesi është i kyçur, shfaq lidhjet për përdoruesit e kyçur. -->
    <?php if ($loggedIn): ?>

      <!-- Lidhja për të parë huazimet e përdoruesit. -->
      <a href="huazimet.php"><?= h($t['myLoans']) ?></a>

      <!-- Lidhja për në panelin e përdoruesit. -->
      <a href="dashboard.php"><?= h($t['panel']) ?></a>

      <!-- Lidhja për të dalë nga llogaria. -->
      <a class="nav-cta" href="logout.php"><?= h($t['logout']) ?></a>

    <!-- Nëse përdoruesi nuk është i kyçur, shfaq lidhjet e kyçjes dhe regjistrimit. -->
    <?php else: ?>

      <!-- Lidhja për në faqen e kyçjes. -->
      <a href="login.php"><?= h($t['login']) ?></a>

      <!-- Lidhja për në faqen e regjistrimit. -->
      <a class="nav-cta" href="register.php"><?= h($t['register']) ?></a>
    <?php endif; ?>

    <!-- Ndërruesi i gjuhës shqip dhe anglisht. -->
    <div class="language-switch">

      <!-- Lidhja për zgjedhjen e gjuhës shqipe. -->
      <a class="<?= !$isEn ? 'selected' : '' ?>" href="?lang=sq<?= $search !== '' ? '&kerko=' . urlencode($search) : '' ?>">SQ</a>

      <!-- Lidhja për zgjedhjen e gjuhës angleze. -->
      <a class="<?= $isEn ? 'selected' : '' ?>" href="?lang=en<?= $search !== '' ? '&kerko=' . urlencode($search) : '' ?>">EN</a>
    </div>
  </nav>
</header>

<!-- Përmban të gjitha seksionet kryesore të faqes. -->
<main>

<!-- Seksioni kryesor hyrës i bibliotekës. -->
<section class="library-hero">

  <!-- Element dekorues për efektin vizual në sfond. -->
  <div class="hero-glow"></div>

  <!-- Pjesa me tekstin kryesor dhe butonat. -->
  <div class="hero-copy">

    <!-- Teksti i shkurtër prezantues. -->
    <div class="eyebrow"><span></span><?= h($t['eyebrow']) ?></div>

    <!-- Titulli kryesor i ballinës, i përkthyer sipas gjuhës. -->
    <h1><?= h($t['headline1']) ?><br><?= h($t['headline2']) ?><br><em><?= h($t['headline3']) ?></em></h1>

    <!-- Përshkrimi i bibliotekës. -->
    <p><?= h($t['intro']) ?></p>

    <!-- Butonat për eksplorimin e librave ose regjistrimin. -->
    <div class="hero-buttons">

      <!-- Butoni për të eksploruar katalogun. -->
      <a class="button button-teal" href="<?= h($catalogUrl) ?>"><?= h($t['explore']) ?> <span>→</span></a>

      <!-- Nëse përdoruesi nuk është i kyçur, shfaq butonin e regjistrimit. -->
      <?php if (!$loggedIn): ?>
        <a class="button button-ghost" href="register.php"><?= h($t['join']) ?></a>

      <!-- Nëse është i kyçur, shfaq butonin për huazimet e tij. -->
      <?php else: ?>
        <a class="button button-ghost" href="huazimet.php"><?= h($t['myLoans']) ?></a>
      <?php endif; ?>
    </div>

    <!-- Paraqet tre hapa dekorues që lidhen me përdorimin e bibliotekës. -->
    <div class="hero-meta">
      <span>01 <b>DISCOVER</b></span>
      <i></i>
      <span>02 <b>RESERVE</b></span>
      <i></i>
      <span>03 <b>ENJOY READING</b></span>
    </div>
  </div>

  <!-- Pjesa vizuale me libra dhe elemente dekoruese. -->
  <div class="hero-art" aria-hidden="true">

    <!-- Elementet rrethore dekoruese. -->
    <div class="book-orbit orbit-one"></div>
    <div class="book-orbit orbit-two"></div>

    <!-- Libri dekorues në sfond. -->
    <div class="hero-book book-back">✦</div>

    <!-- Libri kryesor me tekst dekorues. -->
    <div class="hero-book book-front">
      <span>THE<br>POWER OF<br><b>STORIES</b></span>
      <small>LIBRARY EDITION</small>
    </div>

    <!-- Shënimi dekorues pranë librit. -->
    <div class="floating-note">A NEW CHAPTER<br><b>STARTS HERE</b></div>
  </div>

  <!-- Tekst i madh dekorues në sfond. -->
  <div class="hero-watermark">READ</div>
</section>

<!-- Seksioni për kërkimin e librave. -->
<section class="search-section" id="search">

  <!-- Titulli dhe përshkrimi i kërkimit. -->
  <div>
    <span class="section-kicker">THE COLLECTION</span>
    <h2><?= h($t['searchTitle']) ?></h2>
  </div>

  <!-- Formulari i kërkimit të librave. -->
  <form class="search-form" method="get" action="index.php">

    <!-- Ruajnë gjuhën e zgjedhur gjatë kërkimit. -->
    <input type="hidden" name="lang" value="<?= h($lang) ?>">

    <!-- Fusha ku shkruhet titulli, autori ose kategoria e librit. -->
    <input type="search" name="kerko" value="<?= h($search) ?>" placeholder="<?= h($t['searchHint']) ?>" aria-label="<?= h($t['searchHint']) ?>">

    <!-- Butoni që dërgon kërkesën e kërkimit. -->
    <button type="submit"><?= h($t['search']) ?> <span>→</span></button>
  </form>
</section>

<!-- Seksioni ku shfaqen librat e fundit. -->
<section class="books-section" id="books">

  <!-- Titulli dhe përshkrimi i listës së librave. -->
  <div class="section-heading">
    <div>
      <span class="section-kicker">CURATED FOR YOU</span>
      <h2><?= h($t['latest']) ?></h2>
      <p><?= h($t['latestSub']) ?></p>
    </div>

    <!-- Lidhja për të parë katalogun e plotë. -->
    <a class="text-link" href="<?= h($catalogUrl) ?>"><?= h($t['all']) ?> <span>↗</span></a>
  </div>

  <!-- Nëse ka gabim me databazën, shfaq mesazhin përkatës. -->
  <?php if ($dbError): ?>
    <div class="notice notice-error"><?= h($t['error']) ?></div>

  <!-- Nëse nuk gjenden libra, shfaq mesazhin që nuk ka rezultate. -->
  <?php elseif (!$books): ?>
    <div class="empty-state">
      <div>⌕</div>
      <p><?= h($t['empty']) ?></p>
    </div>

  <!-- Nëse gjenden libra, shfaq kartelat e tyre. -->
  <?php else: ?>
    <div class="book-grid">

      <!-- Kalon nëpër secilin libër dhe cakton një klasë për kopertinën. -->
      <?php foreach ($books as $i => $book): $coverClass = 'cover-tone-' . (($i % 6) + 1); ?>

        <!-- Kartela që përmban të dhënat e një libri. -->
        <article class="book-card">

          <!-- Pjesa vizuale e kopertinës së librit. -->
          <div class="book-cover <?= h($coverClass) ?>">

            <!-- Korniza e kopertinës. -->
            <div class="cover-frame">

              <!-- Simbol dekorues në kopertinë. -->
              <span class="cover-symbol">✦</span>

              <!-- Shfaq shkronjën e parë të titullit të librit. -->
              <strong><?= h(mb_strtoupper(mb_substr((string)$book['titulli'], 0, 1, 'UTF-8'), 'UTF-8')) ?></strong>

              <!-- Tekst dekorues në kopertinë. -->
              <small><?= h($isEn ? 'A BOOK TO DISCOVER' : 'NJË LIBËR PËR TA ZBULUAR') ?></small>
            </div>

            <!-- Shfaq kategorinë e librit. -->
            <span class="cover-category"><?= h($book['kategoria']) ?></span>
          </div>

          <!-- Pjesa ku shfaqen informatat e librit. -->
          <div class="book-info">

            <!-- Shfaq titullin e librit. -->
            <h3><?= h($book['titulli']) ?></h3>

            <!-- Shfaq emrin e autorit. -->
            <p><?= h($book['autori']) ?></p>

            <!-- Pjesa e poshtme e kartelës me gjendjen e librit. -->
            <div class="book-card-bottom">

              <!-- Kontrollon nëse libri ka kopje në dispozicion. -->
              <span class="stock <?= (int)$book['sasia'] > 0 ? 'in-stock' : 'out-stock' ?>">

                <!-- Rreth i vogël dekorues për gjendjen e librit. -->
                <i></i>

                <!-- Shfaq nëse libri është në dispozicion apo jo. -->
                <?= (int)$book['sasia'] > 0 ? h($t['available']) : h($t['unavailable']) ?>
              </span>

              <!-- Lidhja për të hapur katalogun e librave. -->
              <a href="<?= h($catalogUrl) ?>" aria-label="<?= h($t['explore']) ?>">↗</a>
            </div>
          </div>
        </article>

      <!-- Përfundon përsëritja për secilin libër. -->
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<!-- Seksioni që shpjegon përparësitë e bibliotekës. -->
<section class="difference-section">

  <!-- Titulli dhe përshkrimi i këtij seksioni. -->
  <div class="section-heading centered">
    <div>
      <span class="section-kicker">WHY BIBLIOTEKA IME</span>
      <h2><?= h($t['why']) ?></h2>
      <p><?= h($t['whySub']) ?></p>
    </div>
  </div>

  <!-- Rrjeti që përmban tri kartela me veçoritë e bibliotekës. -->
  <div class="feature-grid">

    <!-- Kartela e parë: koleksioni i librave. -->
    <article class="feature-card">
      <span class="feature-number">01</span>
      <div class="feature-icon">▤</div>
      <h3><?= h($t['feature1']) ?></h3>
      <p><?= h($t['feature1d']) ?></p>
    </article>

    <!-- Kartela e dytë: rezervimi i librave. -->
    <article class="feature-card">
      <span class="feature-number">02</span>
      <div class="feature-icon">↗</div>
      <h3><?= h($t['feature2']) ?></h3>
      <p><?= h($t['feature2d']) ?></p>
    </article>

    <!-- Kartela e tretë: përdorimi nga të gjithë lexuesit. -->
    <article class="feature-card">
      <span class="feature-number">03</span>
      <div class="feature-icon">✧</div>
      <h3><?= h($t['feature3']) ?></h3>
      <p><?= h($t['feature3d']) ?></p>
    </article>
  </div>
</section>

<!-- Seksioni përfundimtar që inkurajon përdoruesit të përdorin bibliotekën. -->
<section class="library-cta">

  <!-- Teksti dhe përshkrimi i seksionit. -->
  <div>
    <span class="section-kicker">TURN THE PAGE</span>
    <h2><?= h($t['cta']) ?></h2>
    <p><?= h($t['ctaSub']) ?></p>
  </div>

  <!-- Nëse përdoruesi është i kyçur, e dërgon te katalogu.
       Përndryshe, e dërgon te regjistrimi. -->
  <a class="button button-dark" href="<?= $loggedIn ? h($catalogUrl) : 'register.php' ?>">
    <?= h($loggedIn ? $t['explore'] : $t['register']) ?> <span>→</span>
  </a>
</section>
</main>

<!-- Footer-i përmban logon, përshkrimin dhe vitin aktual. -->
<footer class="library-footer">

  <!-- Logoja dhe emri i bibliotekës në fund të faqes. -->
  <a class="brand-mark" href="index.php">
    <span class="brand-icon">B</span>
    <span><?= h($t['brand']) ?><small>READING COMMUNITY</small></span>
  </a>

  <!-- Përshkrimi përfundimtar i bibliotekës. -->
  <p><?= h($t['footer']) ?></p>

  <!-- Shfaq vitin aktual dhe emrin e bibliotekës. -->
  <span>© <?= date('Y') ?> <?= h($t['brand']) ?></span>
</footer>

</body>
</html>
