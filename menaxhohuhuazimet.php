<?php
// Kontrollon nëse sesioni nuk është aktiv dhe e fillon atë.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Përfshin lidhjen me databazën.
require_once "db.php";

// Kontrollon nëse përdoruesi është i kyçur në sistem.
if (!isset($_SESSION["user_id"])) {

    // Nëse nuk është i kyçur, e ridrejton te faqja e kyçjes.
    header("Location: login.php");
    exit;
}

// Merr rolin e përdoruesit, largon hapësirat dhe e kthen në shkronja të vogla.
$roli = strtolower(trim($_SESSION["roli"] ?? ""));

// Kontrollon nëse roli është administrator ose admin.
// in_array() kontrollon nëse vlera gjendet në vargun e dhënë.
// true kërkon krahasim të saktë edhe të tipit të të dhënave.
if (!in_array($roli, ["administrator", "admin"], true)) {

    // Nëse përdoruesi nuk ka njërin nga këto role, ia ndalon qasjen.
    die("Nuk ke leje për këtë faqe.");
}

// Variablat që ruajnë mesazhin dhe llojin e tij.
$mesazhi = "";
$lloji = "";

// Funksion ndihmës për shfaqjen e sigurt të të dhënave në HTML.
function h($v) {

    // Shndërron vlerën në tekst dhe parandalon interpretimin e HTML-së së padëshiruar.
    return htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8");
}

// =========================================
// KONFIRMIMI I KTHIMIT TË LIBRIT
// =========================================

// Kontrollon nëse formulari është dërguar me metodën POST
// dhe nëse veprimi i kërkuar është konfirmimi i kthimit.
if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["action"] ?? "") === "konfirmo_kthimin") {

    // Merr ID-në e huazimit nga formulari dhe e kthen në numër të plotë.
    $huazimi_id = (int)($_POST["huazimi_id"] ?? 0);

    // Tregon nëse transaksioni në databazë ka filluar.
    $filloi = false;

    // Try përdoret për të kapur gabimet gjatë procesit të kthimit.
    try {

        // Kontrollon nëse ID-ja e huazimit është e vlefshme.
        if ($huazimi_id <= 0) {
            throw new Exception("Huazimi nuk është i vlefshëm.");
        }

        // Fillon një transaksion në databazë.
        $conn->begin_transaction();

        // Tregon se transaksioni ka filluar me sukses.
        $filloi = true;

        // Merr huazimin dhe bllokon rreshtin gjatë transaksionit.
        // FOR UPDATE parandalon ndryshimet e njëkohshme në të njëjtin rresht.
        $stmt = $conn->prepare(
            "SELECT id, book_id, statusi
             FROM borrowings
             WHERE id = ?
             FOR UPDATE"
        );

        // Lidh ID-në e huazimit me pyetjen SQL.
        // "i" tregon se parametri është numër i plotë.
        $stmt->bind_param("i", $huazimi_id);

        // Ekzekuton pyetjen SQL.
        $stmt->execute();

        // Merr të dhënat e huazimit si varg asociativ.
        $huazimi = $stmt->get_result()->fetch_assoc();

        // Mbyll deklaratën SQL.
        $stmt->close();

        // Kontrollon nëse huazimi ekziston
        // dhe nëse statusi i tij është kërkesë kthimi.
        if (!$huazimi || $huazimi["statusi"] !== "kerkese_kthimi") {
            throw new Exception("Kjo kërkesë është përpunuar ose nuk ekziston.");
        }

        // =========================================
        // NDRYSHIMI I STATUSIT TË HUAZIMIT
        // =========================================

        // Përgatit pyetjen SQL për ndryshimin e statusit në "kthyer".
        $stmt = $conn->prepare(
            "UPDATE borrowings
             SET statusi = 'kthyer'
             WHERE id = ? AND statusi = 'kerkese_kthimi'"
        );

        // Lidh ID-në e huazimit me pyetjen SQL.
        $stmt->bind_param("i", $huazimi_id);

        // Ekzekuton përditësimin e statusit.
        $stmt->execute();

        // Kontrollon nëse është ndryshuar saktësisht një rresht.
        if ($stmt->affected_rows !== 1) {
            throw new Exception("Kthimi nuk u konfirmua.");
        }

        // Mbyll deklaratën SQL.
        $stmt->close();

        // =========================================
        // PËRDITËSIMI I SASISË SË LIBRIT
        // =========================================

        // Përgatit pyetjen SQL për shtimin e një kopjeje në stok.
        $stmt = $conn->prepare(
            "UPDATE books SET sasia = sasia + 1 WHERE id = ?"
        );

        // Lidh ID-në e librit me pyetjen SQL.
        $stmt->bind_param("i", $huazimi["book_id"]);

        // Ekzekuton përditësimin e sasisë së librit.
        $stmt->execute();

        // Kontrollon nëse sasia e librit është përditësuar.
        if ($stmt->affected_rows !== 1) {
            throw new Exception("Sasia e librit nuk u përditësua.");
        }

        // Mbyll deklaratën SQL.
        $stmt->close();

        // Nëse të gjitha veprimet kanë sukses, i ruan ndryshimet në databazë.
        $conn->commit();

        // Tregon se transaksioni është përfunduar.
        $filloi = false;

        // Përgatit mesazhin e suksesit.
        $mesazhi = "Kthimi i librit u konfirmua me sukses!";

        // Përcakton llojin e mesazhit.
        $lloji = "sukses";

    } catch (Throwable $e) {

        // Nëse transaksioni ka filluar dhe ndodh gabim,
        // anulon ndryshimet e kryera gjatë transaksionit.
        if ($filloi) {
            $conn->rollback();
        }

        // Ruajtja e mesazhit të gabimit.
        $mesazhi = "Gabim: " . $e->getMessage();

        // Përcakton llojin e mesazhit si gabim.
        $lloji = "gabim";
    }
}

// =========================================
// MARRJA E TË GJITHA HUAZIMEVE
// =========================================

// Përgatit pyetjen SQL për marrjen e të dhënave të huazimeve,
// emrave të nxënësve dhe të dhënave të librave.
$sql = "
    SELECT
        br.id,
        br.user_id,
        br.book_id,
        br.data_huazimit,
        br.data_kthimit,
        br.statusi,
        u.emri,
        u.username,
        b.titulli,
        b.autori
    FROM borrowings br

    -- Lidh tabelën e huazimeve me tabelën e përdoruesve.
    INNER JOIN users u ON br.user_id = u.id

    -- Lidh tabelën e huazimeve me tabelën e librave.
    INNER JOIN books b ON br.book_id = b.id

    -- Rendit kërkesat e kthimit të parat,
    -- pastaj librat e huazuar dhe në fund statuset e tjera.
    ORDER BY
        CASE
            WHEN br.statusi = 'kerkese_kthimi' THEN 0
            WHEN br.statusi = 'huazuar' THEN 1
            ELSE 2
        END,

        -- Brenda secilit grup, rendit sipas ID-së në rend zbritës.
        br.id DESC
";

// Ekzekuton pyetjen SQL dhe merr rezultatet.
$result = $conn->query($sql);

// Kontrollon nëse pyetja SQL është ekzekutuar me sukses.
if (!$result) {

    // Në rast gabimi, ndalon ekzekutimin dhe shfaq mesazhin.
    die("Gabim gjatë marrjes së huazimeve: " . h($conn->error));
}
?>

<!DOCTYPE html>
<html lang="sq">
<head>

    <!-- Përcakton kodimin e karaktereve për shkronjat shqipe. -->
    <meta charset="UTF-8">

    <!-- E përshtat faqen me madhësinë e ekranit. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Titulli që shfaqet në shfletues. -->
    <title>Menaxhimi i huazimeve</title>

    <!-- Përgatit lidhjen me serverin e Google Fonts për ngarkim më të shpejtë. -->
    <link rel="preconnect" href="https://fonts.googleapis.com">

    <!-- Importon fontet DM Sans dhe Playfair Display. -->
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@500;700&display=swap" rel="stylesheet">

    <!-- Lidh këtë faqe me skedarin CSS ku ruhen stilet e përbashkëta. -->
    <link rel="stylesheet" href="theme.css?v=1">

</head>

<!-- Klasa loans-admin mundëson aplikimin e stileve të posaçme për administratorin. -->
<body class="loans-admin">

<!-- HEADER: Pjesa e sipërme e faqes. -->
<header class="app-header">

    <!-- Logoja dhe emri i bibliotekës.
         Klikimi e dërgon administratorin te paneli kryesor. -->
    <a class="app-brand" href="dashboard.php">

        <!-- Shkronja B paraqitet si simbol i logos. -->
        <b>B</b> BIBLIOTEKA IME

    </a>

    <!-- NAV: Përmban lidhjet kryesore të navigimit. -->
    <nav>

        <!-- Tregon rolin e përdoruesit. -->
        <span>Administratori</span>

        <!-- Lidhja për te paneli kryesor. -->
        <a href="dashboard.php">Paneli</a>

        <!-- Lidhja për te faqja e eksplorimit të librave. -->
        <a href="explorimilibrat.php">Librat</a>

        <!-- Lidhja për të dalë nga llogaria. -->
        <a href="logout.php">Dil</a>

    </nav>

</header>

<!-- CONTAINER: Përmban pjesën kryesore të faqes. -->
<div class="container">

    <!-- Titulli kryesor i faqes. -->
    <h1>Menaxhimi i huazimeve</h1>

    <!-- Përshkrimi i funksionit të kësaj faqeje. -->
    <p class="pershkrimi">
        Shiko cilët nxënës kanë huazuar libra dhe konfirmo kthimet.
    </p>

    <!-- Kontrollon nëse ekziston një mesazh për t'u shfaqur. -->
    <?php if ($mesazhi !== ""): ?>

        <!-- Shfaq mesazhin me klasën përkatëse: sukses ose gabim. -->
        <div class="mesazhi <?= h($lloji) ?>">

            <!-- Shfaq përmbajtjen e mesazhit në mënyrë të sigurt. -->
            <?= h($mesazhi) ?>

        </div>
    <?php endif; ?>

    <!-- Kontrollon nëse databaza ka kthyer të paktën një huazim. -->
    <?php if ($result->num_rows > 0): ?>

        <!-- Kutia që përmban tabelën e huazimeve. -->
        <div class="tabela">

            <!-- Tabela ku paraqiten të dhënat e huazimeve. -->
            <table>

                <!-- THEAD: Pjesa e titujve të kolonave. -->
                <thead>
                    <tr>
                        <th>Nxënësi</th>
                        <th>Username</th>
                        <th>Libri</th>
                        <th>Autori</th>
                        <th>Data e huazimit</th>
                        <th>Data e kthimit</th>
                        <th>Statusi</th>
                        <th>Veprimi</th>
                    </tr>
                </thead>

                <!-- TBODY: Pjesa ku paraqiten të dhënat nga databaza. -->
                <tbody>

                <!-- Cikli while merr dhe shfaq çdo huazim një nga një. -->
                <?php while ($r = $result->fetch_assoc()): ?>

                    <!-- Krijon një rresht të ri për çdo huazim. -->
                    <tr>

                        <!-- Shfaq emrin e nxënësit. -->
                        <td><?= h($r["emri"]) ?></td>

                        <!-- Shfaq username-in e nxënësit. -->
                        <td><?= h($r["username"]) ?></td>

                        <!-- Shfaq titullin e librit. -->
                        <td><?= h($r["titulli"]) ?></td>

                        <!-- Shfaq autorin e librit. -->
                        <td><?= h($r["autori"]) ?></td>

                        <!-- Shfaq datën e huazimit. -->
                        <td><?= h($r["data_huazimit"]) ?></td>

                        <!-- Shfaq datën e kthimit. -->
                        <td><?= h($r["data_kthimit"]) ?></td>

                        <!-- Kolona ku paraqitet statusi i huazimit. -->
                        <td>

                            <!-- Klasës së statusit i shtohet emri i statusit nga databaza. -->
                            <span class="statusi <?= h($r["statusi"]) ?>">

                                <?php
                                // Vargu që përkthen statuset teknike në emra të kuptueshëm.
                                $emrat = [
                                    "rezervuar" => "I rezervuar",
                                    "huazuar" => "I huazuar",
                                    "kerkese_kthimi" => "Kërkesë kthimi",
                                    "kthyer" => "I kthyer"
                                ];

                                // Shfaq emrin përkatës të statusit.
                                // Nëse statusi nuk gjendet në varg, shfaq vlerën origjinale.
                                echo h($emrat[$r["statusi"]] ?? $r["statusi"]);
                                ?>

                            </span>
                        </td>

                        <!-- Kolona ku paraqiten veprimet sipas statusit. -->
                        <td>

                            <!-- Nëse statusi është kërkesë kthimi, shfaq formularin e konfirmimit. -->
                            <?php if ($r["statusi"] === "kerkese_kthimi"): ?>

                                <!-- Formulari dërgon kërkesën me metodën POST.
                                     Para dërgimit shfaqet një pyetje konfirmimi në JavaScript. -->
                                <form method="POST" action="menaxhohuazimet.php"
                                      onsubmit="return confirm('A e ke pranuar fizikisht librin dhe dëshiron ta konfirmosh kthimin?');">

                                    <!-- Fusha e fshehur dërgon ID-në e huazimit. -->
                                    <input type="hidden" name="huazimi_id"
                                           value="<?= (int)$r["id"] ?>">

                                    <!-- Butoni dërgon formularin me veprimin konfirmo_kthimin. -->
                                    <button class="btn" type="submit"
                                            name="action"
                                            value="konfirmo_kthimin">

                                        Konfirmo kthimin

                                    </button>

                                </form>

                            <!-- Nëse libri është ende i huazuar, shfaq këtë tekst. -->
                            <?php elseif ($r["statusi"] === "huazuar"): ?>

                                <span>Ende i huazuar</span>

                            <!-- Nëse libri është kthyer, shfaq këtë tekst. -->
                            <?php elseif ($r["statusi"] === "kthyer"): ?>

                                <span>U kthye</span>

                            <!-- Për statuset e tjera nuk paraqitet ndonjë veprim. -->
                            <?php else: ?>

                                <span>Pa veprim</span>

                            <?php endif; ?>

                        </td>
                    </tr>

                <!-- Përfundon cikli që shfaq të gjitha huazimet. -->
                <?php endwhile; ?>

                </tbody>
            </table>

        </div>

    <!-- Nëse nuk ka asnjë huazim, shfaqet mesazhi përkatës. -->
    <?php else: ?>

        <!-- Kutia që tregon se lista e huazimeve është bosh. -->
        <div class="bosh">
            <h3>Nuk ka ende huazime të regjistruara.</h3>
        </div>

    <?php endif; ?>

</div>

</body>
</html>
