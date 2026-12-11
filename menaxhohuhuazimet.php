
<?php // Hap bllokun e kodit PHP.

if (session_status() === PHP_SESSION_NONE) { // Kontrollon nëse sesioni nuk është nisur ende.
    session_start(); // Nis sesionin për të ruajtur dhe përdorur të dhënat e përdoruesit.
} // Përfundon kontrollin e sesionit.

// Lidhja me databazën.
require_once "db.php"; // Përfshin skedarin që krijon lidhjen me databazën.
require_once "siguria.php"; // Përfshin funksionet e sigurisë, si kontrolli CSRF dhe marrja e rolit aktual.

csrf_kontrollo(); // Kontrollon token-in CSRF për çdo kërkesë POST dhe refuzon kërkesat e pavlefshme.

// Kontrollon nëse përdoruesi është i kyçur në sistem.
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php"); // Nëse nuk është i kyçur, e ridrejton te faqja e kyçjes.
    exit; // Ndalon ekzekutimin e mëtejshëm të kodit.
} // Përfundon kontrollin e kyçjes.

// Merr rolin aktual të përdoruesit nga databaza.
$roli = roli_aktual($conn);

// Kontrollon nëse përdoruesi ka rolin administrator ose admin.
if (!in_array($roli, ["administrator", "admin"], true)) {
    die("Nuk ke leje për këtë faqe."); // Ndalon hyrjen në faqe për përdoruesit pa autorizim.
} // Përfundon kontrollin e rolit.

// Krijon variablat që do të ruajnë mesazhin dhe llojin e njoftimit.
$mesazhi = ""; // Ruhet mesazhi që do t'i shfaqet administratorit.
$lloji = ""; // Përcakton nëse mesazhi është sukses apo gabim.

// Krijon funksionin h për pastrimin e tekstit para shfaqjes në HTML, si mbrojtje kundër XSS.
function h($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8"); // Shndërron vlerën në tekst dhe neutralizon karakteret HTML.
} // Përfundon funksionin h.

// Kontrollon nëse është dërguar formulari POST për konfirmimin e kthimit të librit.
if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["action"] ?? "") === "konfirmo_kthimin") {

    // Merr ID-në e huazimit nga formulari dhe e shndërron në numër të plotë.
    $huazimi_id = (int)($_POST["huazimi_id"] ?? 0);

    // Krijon një variabël që tregon nëse transaksioni ka filluar.
    $filloi = false;

    // Fillon blloku try për të menaxhuar gabimet gjatë konfirmimit të kthimit.
    try {

        // Kontrollon nëse ID-ja e huazimit është e vlefshme.
        if ($huazimi_id <= 0) {
            throw new Exception("Huazimi nuk është i vlefshëm."); // Krijon gabim nëse ID-ja nuk është pozitive.
        } // Përfundon kontrollin e ID-së.

        // Fillon një transaksion që siguron se ndryshimet ruhen të gjitha së bashku ose anulohen të gjitha.
        $conn->begin_transaction();

        // Tregon se transaksioni ka filluar me sukses.
        $filloi = true;

        // Përgatit kërkesën SQL për të marrë të dhënat e huazimit dhe për ta bllokuar rreshtin gjatë transaksionit.
        $stmt = $conn->prepare(
            "SELECT id, book_id, statusi
             FROM borrowings
             WHERE id = ?
             FOR UPDATE"
        );

        // Lidh ID-në e huazimit me parametrin e kërkesës SQL si numër të plotë.
        $stmt->bind_param("i", $huazimi_id);

        // Ekzekuton kërkesën për gjetjen e huazimit.
        $stmt->execute();

        // Merr të dhënat e huazimit në formë asociative.
        $huazimi = $stmt->get_result()->fetch_assoc();

        // Mbyll kërkesën SQL pasi janë marrë të dhënat.
        $stmt->close();

        // Kontrollon nëse huazimi ekziston dhe nëse statusi i tij është kërkesë për kthim.
        if (!$huazimi || $huazimi["statusi"] !== "kerkese_kthimi") {
            throw new Exception("Kjo kërkesë është përpunuar ose nuk ekziston."); // Ndalon procesin nëse huazimi nuk është në statusin e duhur.
        } // Përfundon kontrollin e huazimit.

        // Përgatit kërkesën SQL që ndryshon statusin e huazimit në të kthyer.
        $stmt = $conn->prepare(
            "UPDATE borrowings
             SET statusi = 'kthyer'
             WHERE id = ? AND statusi = 'kerkese_kthimi'"
        );

        // Lidh ID-në e huazimit me parametrin e kërkesës.
        $stmt->bind_param("i", $huazimi_id);

        // Ekzekuton ndryshimin e statusit të huazimit.
        $stmt->execute();

        // Kontrollon nëse është ndryshuar saktësisht një rresht në databazë.
        if ($stmt->affected_rows !== 1) {
            throw new Exception("Kthimi nuk u konfirmua."); // Krijon gabim nëse ndryshimi nuk është realizuar.
        } // Përfundon kontrollin e ndryshimit.

        // Mbyll kërkesën SQL për ndryshimin e statusit.
        $stmt->close();

        // Përgatit kërkesën SQL për të shtuar përsëri një kopje të librit në stok.
        $stmt = $conn->prepare(
            "UPDATE books SET sasia = sasia + 1 WHERE id = ?"
        );

        // Lidh ID-në e librit me parametrin e kërkesës SQL.
        $stmt->bind_param("i", $huazimi["book_id"]);

        // Ekzekuton përditësimin e sasisë së librit në databazë.
        $stmt->execute();

        // Kontrollon nëse është përditësuar një rresht në tabelën e librave.
        if ($stmt->affected_rows !== 1) {
            throw new Exception("Sasia e librit nuk u përditësua."); // Krijon gabim nëse sasia nuk është ndryshuar.
        } // Përfundon kontrollin e sasisë.

        // Mbyll kërkesën SQL për përditësimin e stokut.
        $stmt->close();

        // Konfirmon transaksionin dhe i ruan të gjitha ndryshimet në databazë.
        $conn->commit();

        // Vendos false sepse transaksioni tashmë është përfunduar.
        $filloi = false;

        // Vendos mesazhin që tregon se kthimi i librit është konfirmuar me sukses.
        $mesazhi = "Kthimi i librit u konfirmua me sukses!";

        // Përcakton se mesazhi është i llojit sukses.
        $lloji = "sukses";

    // Kap gabimet që mund të ndodhin gjatë procesit të kthimit.
    } catch (Throwable $e) {

        // Kontrollon nëse transaksioni ka filluar dhe ende nuk është përfunduar.
        if ($filloi) {

            // Anulon të gjitha ndryshimet e transaksionit nëse ka ndodhur ndonjë gabim.
            $conn->rollback();

        } // Përfundon kontrollin e transaksionit.

        // Ruajt mesazhin e gabimit për t'ia shfaqur administratorit.
        $mesazhi = "Gabim: " . $e->getMessage();

        // Përcakton se njoftimi është i llojit gabim.
        $lloji = "gabim";

    } // Përfundon blloku try-catch.

} // Përfundon procesi i konfirmimit të kthimit.

// Kontrollon nëse formulari POST është dërguar për konfirmimin e dorëzimit të rezervimit.
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "konfirmo_dorezimin") {

    // Merr ID-në e huazimit nga formulari dhe e shndërron në numër të plotë.
    $id = (int)($_POST["huazimi_id"] ?? 0);

    // Përgatit kërkesën SQL që ndryshon statusin nga rezervuar në huazuar.
    $stmt = $conn->prepare("UPDATE borrowings SET statusi = 'huazuar' WHERE id = ? AND statusi = 'rezervuar'");

    // Lidh ID-në e huazimit me parametrin e kërkesës SQL.
    $stmt->bind_param("i", $id);

    // Ekzekuton përditësimin e statusit të rezervimit.
    $stmt->execute();

    // Kontrollon nëse është ndryshuar saktësisht një rresht në databazë.
    $ok = $stmt->affected_rows === 1;

    // Mbyll kërkesën SQL pas ekzekutimit.
    $stmt->close();

    // Nëse ndryshimi ka pasur sukses, vendos mesazhin e suksesit; përndryshe, shfaq mesazh gabimi.
    $mesazhi = $ok ? "Dorëzimi u konfirmua." : "Rezervimi nuk u gjet.";

    // Përcakton llojin e mesazhit sipas rezultatit të veprimit.
    $lloji = $ok ? "sukses" : "gabim";

} // Përfundon procesin e konfirmimit të dorëzimit.

// Krijon kërkesën SQL për të marrë të gjitha huazimet së bashku me të dhënat e nxënësve dhe librave.
$sql = "
    SELECT
        br.id,             -- Merr ID-në e huazimit.
        br.user_id,        -- Merr ID-në e përdoruesit që ka huazuar librin.
        br.book_id,        -- Merr ID-në e librit të huazuar.
        br.data_huazimit,  -- Merr datën kur është huazuar libri.
        br.data_kthimit,   -- Merr datën e kthimit të librit.
        br.statusi,        -- Merr statusin aktual të huazimit.
        u.emri,            -- Merr emrin e nxënësit nga tabela users.
        u.username,        -- Merr username-in e nxënësit.
        b.titulli,         -- Merr titullin e librit nga tabela books.
        b.autori           -- Merr emrin e autorit të librit.
    FROM borrowings br
    INNER JOIN users u ON br.user_id = u.id
    INNER JOIN books b ON br.book_id = b.id
    ORDER BY
        CASE
            WHEN br.statusi = 'kerkese_kthimi' THEN 0 -- Vendos kërkesat për kthim në fillim të listës.
            WHEN br.statusi = 'huazuar' THEN 1       -- Vendos huazimet aktive pas kërkesave për kthim.
            ELSE 2                                   -- Vendos statuset e tjera në fund.
        END,
        br.id DESC -- Rendit huazimet sipas ID-së në rend zbritës.
"; // Përfundon kërkesa SQL.

// Ekzekuton kërkesën SQL për marrjen e të dhënave të huazimeve.
$result = $conn->query($sql);

// Kontrollon nëse kërkesa SQL është ekzekutuar me sukses.
if (!$result) {
    die("Gabim gjatë marrjes së huazimeve: " . h($conn->error)); // Shfaq gabimin e pastruar dhe ndalon skriptin.
} // Përfundon kontrollin e rezultatit.

?> <!-- Përfundon blloku PHP dhe fillon dokumenti HTML. -->

<!DOCTYPE html> <!-- Deklaron përdorimin e standardit HTML5. -->

<html lang="sq"> <!-- Fillon dokumentin HTML dhe përcakton gjuhën shqipe. -->

<head> <!-- Fillon pjesën head të dokumentit. -->

<meta charset="UTF-8"> <!-- Mundëson shfaqjen e saktë të shkronjave shqipe ë dhe ç. -->

<meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- Përshtat faqen me madhësinë e ekranit të pajisjes. -->

<title>Menaxhimi i huazimeve</title> <!-- Përcakton titullin që shfaqet në skedën e shfletuesit. -->

<link rel="preconnect" href="https://fonts.googleapis.com"> <!-- Përgatit lidhjen me serverin e Google Fonts. -->

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@500;700&display=swap" rel="stylesheet"> <!-- Importon fontet DM Sans dhe Playfair Display për dizajnin e faqes. -->

<link rel="stylesheet" href="theme.css?v=1"> <!-- Lidh faqen me skedarin CSS të temës. -->

</head> <!-- Përfundon pjesën head. -->

<body class="loans-admin"> <!-- Fillon pjesën e dukshme të faqes dhe cakton klasën për dizajnin e menaxhimit të huazimeve. -->

<header class="app-header"> <!-- Krijon shiritin e sipërm të faqes. -->

    <a class="app-brand" href="dashboard.php"><b>B</b> BIBLIOTEKA IME</a> <!-- Krijon logon që dërgon administratorin te paneli. -->

    <nav> <!-- Fillon menynë e navigimit. -->
        <span>Administratori</span> <!-- Tregon se faqja është pjesë e panelit të administratorit. -->
        <a href="dashboard.php">Paneli</a> <!-- Krijon lidhjen për t'u kthyer te paneli kryesor. -->
        <a href="explorimilibrat.php">Librat</a> <!-- Krijon lidhjen për të hapur faqen e librave. -->
        <a href="logout.php">Dil</a> <!-- Krijon lidhjen për të dalë nga llogaria. -->
    </nav> <!-- Përfundon menynë e navigimit. -->

</header> <!-- Përfundon shiritin e sipërm. -->

<div class="container"> <!-- Krijon një kuti që përmban pjesën kryesore të faqes. -->

    <h1>Menaxhimi i huazimeve</h1> <!-- Shfaq titullin kryesor të faqes. -->

    <p class="pershkrimi"> <!-- Fillon paragrafin përshkrues. -->
        Shiko cilët nxënës kanë huazuar libra dhe konfirmo kthimet. <!-- Shpjegon funksionin e faqes për administratorin. -->
    </p> <!-- Përfundon paragrafin përshkrues. -->

    <?php if ($mesazhi !== ""): ?> <!-- Kontrollon nëse ekziston një mesazh për t'u shfaqur. -->

        <div class="mesazhi <?= h($lloji) ?>"> <!-- Krijon kutinë e njoftimit dhe cakton klasën sipas llojit të mesazhit. -->

            <?= h($mesazhi) ?> <!-- Shfaq mesazhin duke pastruar karakteret HTML për siguri. -->

        </div> <!-- Përfundon kutinë e njoftimit. -->

    <?php endif; ?> <!-- Përfundon kushtin e shfaqjes së mesazhit. -->

    <?php if ($result->num_rows > 0): ?> <!-- Kontrollon nëse databaza ka kthyer të paktën një huazim. -->

        <div class="tabela"> <!-- Krijon një mbështjellës për tabelën e huazimeve. -->

            <table> <!-- Fillon tabelën ku do të shfaqen të dhënat e huazimeve. -->

                <thead> <!-- Fillon pjesën e sipërme të tabelës me emrat e kolonave. -->

                    <tr> <!-- Krijon një rresht për titujt e kolonave. -->
                        <th>Nxënësi</th> <!-- Kolona ku shfaqet emri i nxënësit. -->
                        <th>Username</th> <!-- Kolona ku shfaqet emri i përdoruesit. -->
                        <th>Libri</th> <!-- Kolona ku shfaqet titulli i librit. -->
                        <th>Autori</th> <!-- Kolona ku shfaqet autori i librit. -->
                        <th>Data e huazimit</th> <!-- Kolona ku shfaqet data e huazimit. -->
                        <th>Data e kthimit</th> <!-- Kolona ku shfaqet data e kthimit. -->
                        <th>Statusi</th> <!-- Kolona ku shfaqet gjendja aktuale e huazimit. -->
                        <th>Veprimi</th> <!-- Kolona ku shfaqen butonat e veprimeve për administratorin. -->
                    </tr> <!-- Përfundon rreshtin e titujve. -->

                </thead> <!-- Përfundon pjesën e titujve të tabelës. -->

                <tbody> <!-- Fillon pjesën e tabelës ku shfaqen të dhënat. -->

                <?php while ($r = $result->fetch_assoc()): ?> <!-- Merr një nga një rreshtat e rezultateve nga databaza. -->

                    <tr> <!-- Krijon një rresht të ri për huazimin aktual. -->

                        <td><?= h($r["emri"]) ?></td> <!-- Shfaq emrin e nxënësit në mënyrë të sigurt. -->

                        <td><?= h($r["username"]) ?></td> <!-- Shfaq username-in e nxënësit. -->

                        <td><?= h($r["titulli"]) ?></td> <!-- Shfaq titullin e librit të huazuar. -->

                        <td><?= h($r["autori"]) ?></td> <!-- Shfaq emrin e autorit të librit. -->

                        <td><?= h($r["data_huazimit"]) ?></td> <!-- Shfaq datën kur është bërë huazimi. -->

                        <td><?= h($r["data_kthimit"]) ?></td> <!-- Shfaq datën e paraparë ose të regjistruar të kthimit. -->

                        <td> <!-- Fillon qeliza ku paraqitet statusi i huazimit. -->

                            <span class="statusi <?= h($r["statusi"]) ?>"> <!-- Krijon elementin e statusit dhe përdor vlerën e statusit si klasë CSS. -->

                                <?php // Hap bllokun PHP për përkthimin e statuseve në tekst të kuptueshëm.

                                $emrat = [ // Krijon një varg asociativ që lidh statuset e databazës me emrat që shfaqen në faqe.
                                    "rezervuar" => "I rezervuar", // Përkthen statusin rezervuar në tekstin I rezervuar.
                                    "huazuar" => "I huazuar", // Përkthen statusin huazuar në tekstin I huazuar.
                                    "kerkese_kthimi" => "Kërkesë kthimi", // Përkthen statusin kerkese_kthimi në Kërkesë kthimi.
                                    "kthyer" => "I kthyer" // Përkthen statusin kthyer në tekstin I kthyer.
                                ]; // Përfundon vargun asociativ të statuseve.

                                echo h($emrat[$r["statusi"]] ?? $r["statusi"]); // Shfaq emrin e përkthyer të statusit; nëse nuk gjendet, shfaq vetë statusin e databazës.

                                ?> <!-- Përfundon bllokun PHP. -->

                            </span> <!-- Përfundon elementin që paraqet statusin. -->

                        </td> <!-- Përfundon qelizën e statusit. -->

                        <td> <!-- Fillon qeliza ku vendosen veprimet për huazimin. -->

                            <?php if ($r["statusi"] === "kerkese_kthimi"): ?> <!-- Kontrollon nëse nxënësi ka kërkuar kthimin e librit. -->

                                <form method="POST" action="menaxhohuazimet.php"
                                      data-konfirmo="A e ke pranuar fizikisht librin dhe dëshiron ta konfirmosh kthimin?"> <!-- Krijon formularin POST për konfirmimin e kthimit dhe përcakton mesazhin e konfirmimit. -->

                                    <?= csrf_fusha() ?> <!-- Shton fushën e fshehur me token-in CSRF për mbrojtjen e formularit. -->

                                    <input type="hidden" name="huazimi_id"
                                           value="<?= (int)$r["id"] ?>"> <!-- Dërgon ID-në e huazimit në mënyrë të fshehur te serveri. -->

                                    <button class="btn" type="submit"
                                            name="action"
                                            value="konfirmo_kthimin"> <!-- Krijon butonin që dërgon veprimin konfirmo_kthimin. -->

                                        Konfirmo kthimin <!-- Teksti që shfaqet brenda butonit. -->

                                    </button> <!-- Përfundon butonin e konfirmimit. -->

                                </form> <!-- Përfundon formularin për konfirmimin e kthimit. -->

                            <?php elseif ($r["statusi"] === "rezervuar"): ?> <!-- Nëse libri është rezervuar, shfaq mundësinë për konfirmimin e dorëzimit. -->

                                <form method="POST" action="menaxhohuazimet.php"> <!-- Krijon formularin POST për konfirmimin e dorëzimit të librit. -->

                                    <?= csrf_fusha() ?> <!-- Shton token-in CSRF për mbrojtjen e formularit. -->

                                    <input type="hidden" name="huazimi_id" value="<?= (int)$r["id"] ?>"> <!-- Dërgon ID-në e rezervimit te serveri pa e shfaqur në faqe. -->

                                    <button class="btn" type="submit" name="action" value="konfirmo_dorezimin">Konfirmo dorëzimin</button> <!-- Krijon butonin që ndryshon statusin e rezervimit në huazuar. -->

                                </form> <!-- Përfundon formularin e konfirmimit të dorëzimit. -->

                            <?php elseif ($r["statusi"] === "huazuar"): ?> <!-- Kontrollon nëse libri është ende në statusin huazuar. -->

                                <span>Ende i huazuar</span> <!-- Shfaq njoftimin se libri nuk është kthyer ende. -->

                            <?php elseif ($r["statusi"] === "kthyer"): ?> <!-- Kontrollon nëse libri është kthyer tashmë. -->

                                <span>U kthye</span> <!-- Shfaq njoftimin se libri është kthyer. -->

                            <?php else: ?> <!-- Ekzekutohet nëse statusi nuk përputhet me asnjërin nga rastet e mësipërme. -->

                                <span>Pa veprim</span> <!-- Shfaq njoftimin se nuk ka veprim të disponueshëm. -->

                            <?php endif; ?> <!-- Përfundon kontrollin e statuseve dhe veprimeve. -->

                        </td> <!-- Përfundon qelizën e veprimeve. -->

                    </tr> <!-- Përfundon rreshtin e huazimit aktual. -->

                <?php endwhile; ?> <!-- Përfundon ciklin që shfaq të gjitha huazimet. -->

                </tbody> <!-- Përfundon pjesën e të dhënave të tabelës. -->

            </table> <!-- Përfundon tabelën e huazimeve. -->

        </div> <!-- Përfundon mbështjellësin e tabelës. -->

    <?php else: ?> <!-- Ekzekutohet nëse nuk ka asnjë huazim në databazë. -->

        <div class="bosh"> <!-- Krijon një kuti për mesazhin kur tabela është bosh. -->

            <h3>Nuk ka ende huazime të regjistruara.</h3> <!-- Njofton administratorin se nuk ka huazime për t'u shfaqur. -->

        </div> <!-- Përfundon kutinë e mesazhit. -->

    <?php endif; ?> <!-- Përfundon kontrollin nëse ekzistojnë huazime. -->

</div> <!-- Përfundon kutinë kryesore të përmbajtjes. -->

<script src="konfirmo.js?v=1"></script> <!-- Përfshin JavaScript-in që menaxhon konfirmimin e veprimeve të formularëve. -->

</body> <!-- Përfundon pjesën e dukshme të dokumentit. -->

</html> <!-- Përfundon dokumentin HTML. -->

