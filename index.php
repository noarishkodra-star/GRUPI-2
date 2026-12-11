
<?php
// Fillon ekzekutimi i PHP-së

// Kontrollon nëse sesioni nuk është aktiv dhe e nis atë
if (session_status() === PHP_SESSION_NONE) session_start();

// Përfshin skedarin e lidhjes me databazën
require_once __DIR__ . '/db.php';

// Kontrollon nëse është zgjedhur një gjuhë përmes URL-së
// Lejohen vetëm dy gjuhë: shqip (sq) dhe anglisht (en)
if (isset($_GET['lang']) && in_array($_GET['lang'], ['sq', 'en'], true)) {
    $_SESSION['site_lang'] = $_GET['lang']; // Ruhet gjuha e zgjedhur në sesion
}

// Merr gjuhën e ruajtur ose vendos shqipen si gjuhë fillestare
$lang = $_SESSION['site_lang'] ?? 'sq';

// Kontrollon nëse gjuha aktuale është anglisht
$isEn = $lang === 'en';

// Kontrollon nëse përdoruesi është i kyçur
$loggedIn = !empty($_SESSION['user_id']);

// Merr rolin e përdoruesit, largon hapësirat dhe e kthen në shkronja të vogla
$role = mb_strtolower(trim((string)($_SESSION['roli'] ?? '')), 'UTF-8');

// Merr emrin e përdoruesit nga sesioni
$name = (string)($_SESSION['emri'] ?? '');

// Kontrollon nëse përdoruesi ka rol administratori ose punëtori
$isManager = in_array($role, [
    'administrator', 'admin', 'punetor', 'punetor/e',
    'punëtor', 'punëtor/e', 'puntor', 'puntor/e'
], true);

// Përcakton faqen ku do të dërgohet përdoruesi për katalogun
// Administratori dhe punëtori dërgohen te book.php
// Përdoruesi i zakonshëm te explorimilibrat.php
// Përdoruesi pa llogari te login.php
$catalogUrl = $loggedIn
    ? ($isManager ? 'book.php' : 'explorimilibrat.php')
    : 'login.php';

// Merr tekstin e kërkimit nga URL-ja dhe largon hapësirat anash
$search = trim((string)($_GET['kerko'] ?? ''));

// Krijon një array bosh ku do të ruhen librat
$books = [];

// Variabla që tregon nëse ka ndodhur gabim gjatë komunikimit me databazën
$dbError = false;

// Funksion për pastrimin dhe sigurinë e tekstit para shfaqjes në HTML
function h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Provon të marrë librat nga databaza
try {

    // Kontrollon nëse përdoruesi ka shkruar diçka në fushën e kërkimit
    if ($search !== '') {

        // Përgatit kërkesën SQL për kërkim sipas titullit, autorit ose kategorisë
        $stmt = $conn->prepare(
            'SELECT id, titulli, autori, kategoria, sasia
             FROM books
             WHERE titulli LIKE ? OR autori LIKE ? OR kategoria LIKE ?
             ORDER BY id DESC
             LIMIT 6'
        );

        // Nëse kërkesa nuk përgatitet, krijon një gabim
        if (!$stmt) throw new RuntimeException('Query preparation failed');

        // Vendos shenjën % para dhe pas tekstit për të kërkuar përputhje
        $term = '%' . $search . '%';

        // Lidh tekstin e kërkimit me tre parametrat e kërkesës SQL
        $stmt->bind_param('sss', $term, $term, $term);

        // Ekzekuton kërkesën SQL
        $stmt->execute();

        // Merr rezultatin e kërkimit
        $result = $stmt->get_result();

    } else {

        // Nëse nuk ka kërkim, merr gjashtë librat e fundit të shtuar
        $result = $conn->query(
            'SELECT id, titulli, autori, kategoria, sasia
             FROM books
             ORDER BY id DESC
             LIMIT 6'
        );

        // Kontrollon nëse kërkesa është ekzekutuar me sukses
        if (!$result) throw new RuntimeException('Query failed');
    }

    // Lexon librat një nga një dhe i ruan në array
    while ($row = $result->fetch_assoc()) {
        $books[] = $row;
    }

    // Nëse është përdorur një kërkesë e përgatitur, e mbyll atë
    if (isset($stmt) && $stmt instanceof mysqli_stmt) $stmt->close();

} catch (Throwable $e) {

    // Në rast gabimi, shënon se databaza nuk është e disponueshme
    $dbError = true;
}

// Array që përmban tekstet e faqes në shqip dhe anglisht
$t = [

    // Emri i bibliotekës
    'brand' => $isEn ? 'MY LIBRARY' : 'BIBLIOTEKA IME',

    // Teksti i linkut për faqen kryesore
    'home' => $isEn ? 'Home' : 'Ballina',

    // Emri i katalogut
    'catalog' => $isEn ? 'Book catalogue' : 'Katalogu',

    // Teksti për huazimet e përdoruesit
    'myLoans' => $isEn ? 'My loans' : 'Huazimet e mia',

    // Teksti për panelin e përdoruesit
    'panel' => $isEn ? 'Dashboard' : 'Paneli',

    // Teksti për kyçje
    'login' => $isEn ? 'Sign in' : 'Kyçu',

    // Teksti për regjistrim
    'register' => $isEn ? 'Create account' : 'Regjistrohu',

    // Teksti për çkyçje
    'logout' => $isEn ? 'Sign out' : 'Dil',

    // Teksti i vogël mbi titullin kryesor
    'eyebrow' => $isEn ? 'READ · LEARN · DISCOVER' : 'LEXO · MËSO · ZBULO',

    // Rreshti i parë i titullit kryesor
    'headline1' => $isEn ? 'A WORLD OF' : 'NJË BOTË ME',

    // Rreshti i dytë i titullit kryesor
    'headline2' => $isEn ? 'BOOKS, JUST' : 'LIBRA, VETËM',

    // Rreshti i tretë i titullit kryesor
    'headline3' => $isEn ? 'A PAGE AWAY.' : 'NJË FAQE LARG.',

    // Përshkrimi kryesor i bibliotekës
    'intro' => $isEn
        ? 'Discover new stories, explore knowledge and find your next favourite book in one welcoming library.'
        : 'Zbulo histori të reja, eksploro dijen dhe gjej librin tënd të radhës në një bibliotekë të hapur për të gjithë.',

    // Butoni për eksplorimin e librave
    'explore' => $isEn ? 'Explore books' : 'Eksploro librat',

    // Butoni për t'u bërë pjesë e bibliotekës
    'join' => $isEn ? 'Join the library' : 'Bëhu pjesë e bibliotekës',

    // Titulli i seksionit të kërkimit
    'searchTitle' => $isEn ? 'Find your next read' : 'Gjej librin tënd të radhës',

    // Teksti udhëzues brenda fushës së kërkimit
    'searchHint' => $isEn
        ? 'Search by title, author or category...'
        : 'Kërko sipas titullit, autorit ose kategorisë...',

    // Teksti i butonit të kërkimit
    'search' => $isEn ? 'Search' : 'Kërko',

    // Titulli i librave të fundit
    'latest' => $isEn ? 'Recently added' : 'Librat e fundit',

    // Përshkrimi i koleksionit të librave
    'latestSub' => $isEn
        ? 'A selection from our growing collection.'
        : 'Një përzgjedhje nga koleksioni ynë në rritje.',

    // Linku për katalogun e plotë
    'all' => $isEn ? 'View full catalogue' : 'Shiko katalogun e plotë',

    // Mesazhi kur nuk gjendet asnjë libër
    'empty' => $isEn
        ? 'No books found. Try another search.'
        : 'Nuk u gjet asnjë libër. Provo një kërkim tjetër.',

    // Mesazhi kur lista e librave nuk mund të ngarkohet
    'error' => $isEn
        ? 'The book list is temporarily unavailable.'
        : 'Lista e librave nuk është e disponueshme për momentin.',

    // Teksti kur libri ka kopje në dispozicion
    'available' => $isEn ? 'Available' : 'Në dispozicion',

    // Teksti kur libri nuk ka kopje në dispozicion
    'unavailable' => $isEn ? 'Unavailable' : 'Nuk ka kopje',

    // Titulli i seksionit të përparësive
    'why' => $isEn
        ? 'A better way to discover books'
        : 'Një mënyrë më e mirë për të zbuluar libra',

    // Përshkrimi i seksionit të përparësive
    'whySub' => $isEn
        ? 'Everything you need to make reading part of your everyday life.'
        : 'Gjithçka që të duhet për ta bërë leximin pjesë të përditshmërisë.',

    // Përparësia e parë
    'feature1' => $isEn ? 'A growing collection' : 'Koleksion në rritje',

    // Përshkrimi i përparësisë së parë
    'feature1d' => $isEn
        ? 'Explore books across different subjects, genres and interests.'
        : 'Eksploro libra nga fusha, zhanre dhe interesa të ndryshme.',

    // Përparësia e dytë
    'feature2' => $isEn ? 'Easy reservations' : 'Rezervim i lehtë',

    // Përshkrimi i përparësisë së dytë
    'feature2d' => $isEn
        ? 'Reserve an available title and keep track of your loans.'
        : 'Rezervo një libër në dispozicion dhe përcilli huazimet e tua.',

    // Përparësia e tretë
    'feature3' => $isEn ? 'For every reader' : 'Për çdo lexues',

    // Përshkrimi i përparësisë së tretë
    'feature3d' => $isEn
        ? 'A simple, welcoming experience for students and staff.'
        : 'Një përvojë e thjeshtë dhe e këndshme për nxënës e punonjës.',

    // Titulli i seksionit përfundimtar
    'cta' => $isEn
        ? 'Your next great read is waiting.'
        : 'Libri yt i radhës po të pret.',

    // Përshkrimi i seksionit përfundimtar
    'ctaSub' => $isEn
        ? 'Create an account and start exploring the library.'
        : 'Krijo një llogari dhe fillo të eksplorosh bibliotekën.',

    // Teksti që shfaqet në fund të faqes
    'footer' => $isEn
        ? 'A place for curiosity, learning and stories.'
        : 'Një vend për kureshtje, mësim dhe histori.'
];
?>

<!DOCTYPE html>
<!-- Përcakton dokumentin si HTML5 -->
<html lang="<?= $isEn ? 'en' : 'sq' ?>">
<!-- Gjuha e dokumentit ndryshon sipas gjuhës së zgjedhur -->

<head>
<!-- Fillon koka e dokumentit -->

<meta charset="UTF-8">
<!-- Mundëson shfaqjen e saktë të shkronjave shqipe -->

<meta name="viewport" content="width=device-width, initial-scale=1.0">
<!-- E përshtat faqen për telefona, tableta dhe kompjuterë -->

<meta name="description" content="Biblioteka Ime — eksploro libra, rezervo dhe lexo.">
<!-- Përshkrimi i faqes për motorët e kërkimit -->

<title><?= h($t['brand']) ?> | <?= $isEn ? 'Discover your next read' : 'Zbulo librin tënd të radhës' ?></title>
<!-- Vendos titullin e faqes në skedën e shfletuesit -->

<link rel="preconnect" href="https://fonts.googleapis.com">
<!-- Përgatit lidhjen me serverin e Google Fonts -->

<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<!-- Përshpejton ngarkimin e fonteve nga Google -->

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
<!-- Importon fontet DM Sans dhe Playfair Display -->

<link rel="stylesheet" href="style.css">
<!-- Lidh skedarin kryesor të dizajnit CSS -->

<link rel="preconnect" href="https://fonts.googleapis.com">
<!-- Përgatit përsëri lidhjen me Google Fonts -->

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@500;700&display=swap" rel="stylesheet">
<!-- Importon variantet e fonteve për dizajnin -->

<link rel="stylesheet" href="theme.css?v=1">
<!-- Lidh skedarin që përmban temën dhe ngjyrat e faqes -->

</head>
<!-- Përfundon koka e dokumentit -->

<body class="library-home">
<!-- Fillon pjesa vizuale e faqes -->

<header class="main-nav">
<!-- Krijon shiritin kryesor të navigimit -->

  <a class="brand-mark" href="index.php">
    <!-- Logoja dhe emri i bibliotekës, me lidhje drejt ballinës -->

    <span class="brand-icon">B</span>
    <!-- Shfaq shkronjën B si simbol të logos -->

    <span><?= h($t['brand']) ?><small>READING COMMUNITY</small></span>
    <!-- Shfaq emrin e bibliotekës dhe përshkrimin e vogël -->
  </a>

  <button class="mobile-menu" type="button" aria-label="Open navigation"
          onclick="document.querySelector('.nav-links').classList.toggle('open')">
    <!-- Butoni që hap ose mbyll menynë në pajisjet mobile -->

    ☰
    <!-- Simboli i menusë -->
  </button>

  <nav class="nav-links">
    <!-- Fillon menyja kryesore e navigimit -->

    <a class="active" href="index.php"><?= h($t['home']) ?></a>
    <!-- Linku për faqen kryesore -->

    <a href="<?= h($catalogUrl) ?>"><?= h($t['catalog']) ?></a>
    <!-- Linku për katalogun sipas rolit dhe gjendjes së kyçjes -->

    <?php if ($loggedIn): ?>
    <!-- Nëse përdoruesi është i kyçur, shfaq linket për përdoruesit -->

      <a href="huazimet.php"><?= h($t['myLoans']) ?></a>
      <!-- Linku për të parë huazimet e mia -->

      <a href="dashboard.php"><?= h($t['panel']) ?></a>
      <!-- Linku për panelin e përdoruesit -->

      <a class="nav-cta" href="logout.php"><?= h($t['logout']) ?></a>
      <!-- Linku për çkyçjen nga llogaria -->

    <?php else: ?>
    <!-- Nëse përdoruesi nuk është i kyçur, shfaq linket për hyrje -->

      <a href="login.php"><?= h($t['login']) ?></a>
      <!-- Linku për kyçje -->

      <a class="nav-cta" href="register.php"><?= h($t['register']) ?></a>
      <!-- Linku për regjistrim -->

    <?php endif; ?>
    <!-- Përfundon kontrolli i gjendjes së kyçjes -->

    <div class="language-switch">
      <!-- Krijon zgjedhësin e gjuhës -->

      <a class="<?= !$isEn ? 'selected' : '' ?>"
         href="?lang=sq<?= $search !== '' ? '&kerko=' . urlencode($search) : '' ?>">
        SQ
      </a>
      <!-- Linku për gjuhën shqipe; ruan tekstin e kërkimit -->

      <a class="<?= $isEn ? 'selected' : '' ?>"
         href="?lang=en<?= $search !== '' ? '&kerko=' . urlencode($search) : '' ?>">
        EN
      </a>
      <!-- Linku për gjuhën angleze; ruan tekstin e kërkimit -->
    </div>

  </nav>
  <!-- Përfundon menyja kryesore -->

</header>
<!-- Përfundon shiriti i navigimit -->

<main>
<!-- Fillon përmbajtja kryesore e faqes -->

<section class="library-hero">
<!-- Seksioni kryesor prezantues i bibliotekës -->

  <div class="hero-glow"></div>
  <!-- Element dekorues për efektin e ndriçimit -->

  <div class="hero-copy">
  <!-- Përmbajtja tekstuale e seksionit kryesor -->

    <div class="eyebrow">
      <span></span><?= h($t['eyebrow']) ?>
    </div>
    <!-- Shfaq tekstin e vogël prezantues -->

    <h1>
      <?= h($t['headline1']) ?><br>
      <?= h($t['headline2']) ?><br>
      <em><?= h($t['headline3']) ?></em>
    </h1>
    <!-- Titulli kryesor i faqes, i ndarë në tri rreshta -->

    <p><?= h($t['intro']) ?></p>
    <!-- Shfaq përshkrimin e bibliotekës -->

    <div class="hero-buttons">
    <!-- Butonat kryesorë të seksionit -->

      <a class="button button-teal" href="<?= h($catalogUrl) ?>">
        <?= h($t['explore']) ?> <span>→</span>
      </a>
      <!-- Butoni për eksplorimin e librave -->

      <?php if (!$loggedIn): ?>
      <!-- Nëse përdoruesi nuk është i kyçur -->

        <a class="button button-ghost" href="register.php">
          <?= h($t['join']) ?>
        </a>
        <!-- Shfaq butonin për regjistrim -->

      <?php else: ?>
      <!-- Nëse përdoruesi është i kyçur -->

        <a class="button button-ghost" href="huazimet.php">
          <?= h($t['myLoans']) ?>
        </a>
        <!-- Shfaq butonin për huazimet e mia -->

      <?php endif; ?>
      <!-- Përfundon kontrolli -->

    </div>
    <!-- Përfundon grupi i butonave -->

    <div class="hero-meta">
      <!-- Shfaq tri fazat e përdorimit të bibliotekës -->

      <span>01 <b>DISCOVER</b></span>
      <i></i>
      <span>02 <b>RESERVE</b></span>
      <i></i>
      <span>03 <b>ENJOY READING</b></span>

    </div>
    <!-- Përfundon pjesa e fazave -->

  </div>
  <!-- Përfundon përmbajtja tekstuale -->

  <div class="hero-art" aria-hidden="true">
  <!-- Krijon ilustrimin dekorues me libra -->

    <div class="book-orbit orbit-one"></div>
    <div class="book-orbit orbit-two"></div>
    <!-- Krijojnë dy elemente dekoruese rreth librave -->

    <div class="hero-book book-back">✦</div>
    <!-- Libri dekorues në pjesën e pasme -->

    <div class="hero-book book-front">
      <span>THE<br>POWER OF<br><b>STORIES</b></span>
      <small>LIBRARY EDITION</small>
    </div>
    <!-- Libri kryesor me tekst dekorues -->

    <div class="floating-note">
      A NEW CHAPTER<br><b>STARTS HERE</b>
    </div>
    <!-- Shënimi dekorues që paraqitet pranë librit -->

  </div>
  <!-- Përfundon ilustrimi -->

  <div class="hero-watermark">READ</div>
  <!-- Tekst dekorues në sfond -->

</section>
<!-- Përfundon seksioni kryesor -->

<section class="search-section" id="search">
<!-- Seksioni për kërkimin e librave -->

  <div>
    <span class="section-kicker">THE COLLECTION</span>
    <h2><?= h($t['searchTitle']) ?></h2>
  </div>
  <!-- Titulli i seksionit të kërkimit -->

  <form class="search-form" method="get" action="index.php">
    <!-- Formulari i kërkimit dërgon të dhënat me metodën GET -->

    <input type="hidden" name="lang" value="<?= h($lang) ?>">
    <!-- Ruhet gjuha e zgjedhur gjatë kërkimit -->

    <input type="search" name="kerko" value="<?= h($search) ?>"
           placeholder="<?= h($t['searchHint']) ?>"
           aria-label="<?= h($t['searchHint']) ?>">
    <!-- Fusha ku përdoruesi shkruan titullin, autorin ose kategorinë -->

    <button type="submit">
      <?= h($t['search']) ?> <span>→</span>
    </button>
    <!-- Butoni që dërgon kërkesën e kërkimit -->

  </form>
  <!-- Përfundon formulari i kërkimit -->

</section>
<!-- Përfundon seksioni i kërkimit -->

<section class="books-section" id="books">
<!-- Seksioni ku paraqiten librat e fundit -->

  <div class="section-heading">
  <!-- Koka e seksionit të librave -->

    <div>
      <span class="section-kicker">CURATED FOR YOU</span>
      <h2><?= h($t['latest']) ?></h2>
      <p><?= h($t['latestSub']) ?></p>
    </div>
    <!-- Titulli dhe përshkrimi i librave të fundit -->

    <a class="text-link" href="<?= h($catalogUrl) ?>">
      <?= h($t['all']) ?> <span>↗</span>
    </a>
    <!-- Linku për të hapur katalogun e plotë -->

  </div>
  <!-- Përfundon koka e seksionit -->

  <?php if ($dbError): ?>
  <!-- Nëse ka gabim gjatë marrjes së të dhënave nga databaza -->

    <div class="notice notice-error">
      <?= h($t['error']) ?>
    </div>
    <!-- Shfaq mesazhin e gabimit -->

  <?php elseif (!$books): ?>
  <!-- Nëse nuk ka asnjë libër për t'u shfaqur -->

    <div class="empty-state">
      <div>⌕</div>
      <p><?= h($t['empty']) ?></p>
    </div>
    <!-- Shfaq mesazhin se nuk u gjet asnjë libër -->

  <?php else: ?>
  <!-- Nëse librat janë gjetur, krijon rrjetën e librave -->

    <div class="book-grid">
    <!-- Përmban kartat e librave -->

      <?php foreach ($books as $i => $book):
          // Kalon nëpër secilin libër të ruajtur në array
          // Krijon një klasë të ndryshme për kopertinën
          // Përdor operatorin % për të përsëritur gjashtë ngjyra
          $coverClass = 'cover-tone-' . (($i % 6) + 1);
      ?>

        <article class="book-card">
        <!-- Krijon kartën individuale të librit -->

          <div class="book-cover <?= h($coverClass) ?>">
          <!-- Krijon kopertinën me ngjyrën përkatëse -->

            <div class="cover-frame">
            <!-- Korniza e brendshme e kopertinës -->

              <span class="cover-symbol">✦</span>
              <!-- Simbol dekorues në kopertinë -->

              <strong>
                <?= h(mb_strtoupper(mb_substr((string)$book['titulli'], 0, 1, 'UTF-8'), 'UTF-8')) ?>
              </strong>
              <!-- Merr shkronjën e parë të titullit dhe e kthen në shkronjë të madhe -->

              <small>
                <?= h($isEn ? 'A BOOK TO DISCOVER' : 'NJË LIBËR PËR TA ZBULUAR') ?>
              </small>
              <!-- Shfaq tekstin sipas gjuhës së zgjedhur -->

            </div>
            <!-- Përfundon korniza e kopertinës -->

            <span class="cover-category">
              <?= h($book['kategoria']) ?>
            </span>
            <!-- Shfaq kategorinë e librit -->

          </div>
          <!-- Përfundon kopertina -->

          <div class="book-info">
          <!-- Informacionet për librin -->

            <h3><?= h($book['titulli']) ?></h3>
            <!-- Shfaq titullin e librit -->

            <p><?= h($book['autori']) ?></p>
            <!-- Shfaq emrin e autorit -->

            <div class="book-card-bottom">
            <!-- Pjesa e poshtme e kartës -->

              <span class="stock <?= (int)$book['sasia'] > 0 ? 'in-stock' : 'out-stock' ?>">
                <i></i>
                <?= (int)$book['sasia'] > 0 ? h($t['available']) : h($t['unavailable']) ?>
              </span>
              <!-- Kontrollon sasinë dhe shfaq nëse libri është në dispozicion -->

              <a href="<?= h($catalogUrl) ?>" aria-label="<?= h($t['explore']) ?>">
                ↗
              </a>
              <!-- Linku që dërgon përdoruesin te katalogu -->

            </div>
            <!-- Përfundon pjesa e poshtme e kartës -->

          </div>
          <!-- Përfundon informacioni i librit -->

        </article>
        <!-- Përfundon karta e një libri -->

      <?php endforeach; ?>
      <!-- Përfundon cikli që paraqet librat një nga një -->

    </div>
    <!-- Përfundon rrjeta e librave -->

  <?php endif; ?>
  <!-- Përfundon kontrolli i gabimit, listës bosh dhe librave -->

</section>
<!-- Përfundon seksioni i librave -->

<section class="difference-section">
<!-- Seksioni që shpjegon përparësitë e bibliotekës -->

  <div class="section-heading centered">
  <!-- Titulli i vendosur në qendër -->

    <div>
      <span class="section-kicker">WHY BIBLIOTEKA IME</span>
      <h2><?= h($t['why']) ?></h2>
      <p><?= h($t['whySub']) ?></p>
    </div>
    <!-- Titulli dhe përshkrimi i seksionit -->

  </div>

  <div class="feature-grid">
  <!-- Rrjeta që përmban tri kartat e përparësive -->

    <article class="feature-card">
      <span class="feature-number">01</span>
      <div class="feature-icon">▤</div>
      <h3><?= h($t['feature1']) ?></h3>
      <p><?= h($t['feature1d']) ?></p>
    </article>
    <!-- Karta e parë: koleksioni i librave -->

    <article class="feature-card">
      <span class="feature-number">02</span>
      <div class="feature-icon">↗</div>
      <h3><?= h($t['feature2']) ?></h3>
      <p><?= h($t['feature2d']) ?></p>
    </article>
    <!-- Karta e dytë: rezervimi i librave -->

    <article class="feature-card">
      <span class="feature-number">03</span>
      <div class="feature-icon">✧</div>
      <h3><?= h($t['feature3']) ?></h3>
      <p><?= h($t['feature3d']) ?></p>
    </article>
    <!-- Karta e tretë: përdorimi për çdo lexues -->

  </div>
  <!-- Përfundon rrjeta e kartave -->

</section>
<!-- Përfundon seksioni i përparësive -->

<section class="library-cta">
<!-- Seksioni përfundimtar që inkurajon përdoruesin të regjistrohet -->

  <div>
    <span class="section-kicker">TURN THE PAGE</span>
    <h2><?= h($t['cta']) ?></h2>
    <p><?= h($t['ctaSub']) ?></p>
  </div>
  <!-- Teksti dhe përshkrimi i seksionit -->

  <a class="button button-dark"
     href="<?= $loggedIn ? h($catalogUrl) : 'register.php' ?>">
    <?= h($loggedIn ? $t['explore'] : $t['register']) ?> <span>→</span>
  </a>
  <!-- Nëse përdoruesi është i kyçur, dërgohet te katalogu
       përndryshe dërgohet te regjistrimi -->

</section>
<!-- Përfundon seksioni përfundimtar -->

</main>
<!-- Përfundon përmbajtja kryesore -->

<footer class="library-footer">
<!-- Fillon fundi i faqes -->

  <a class="brand-mark" href="index.php">
    <span class="brand-icon">B</span>
    <span><?= h($t['brand']) ?><small>READING COMMUNITY</small></span>
  </a>
  <!-- Logoja dhe emri i bibliotekës në fund të faqes -->

  <p><?= h($t['footer']) ?></p>
  <!-- Përshkrimi përfundimtar i bibliotekës -->

  <span>© <?= date('Y') ?> <?= h($t['brand']) ?></span>
  <!-- Shfaq vitin aktual automatikisht dhe emrin e bibliotekës -->

</footer>
<!-- Përfundon fundi i faqes -->

</body>
<!-- Përfundon trupi i dokumentit -->

</html>
<!-- Përfundon dokumenti HTML -->

