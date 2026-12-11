<?php // fillon kodi PHP
if (session_status() === PHP_SESSION_NONE) session_start(); // menaxhon sesionin e përdoruesit
require_once __DIR__ . '/db.php'; // përfshin skedarin e nevojshëm
if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; } // kontrollon kushtin
$userId = (int)$_SESSION['user_id']; // vendos vlerën e userId
$stmt = $conn->prepare('SELECT emri, username, email, roli FROM users WHERE id = ? LIMIT 1'); // përgatit kërkesën SQL
if (!$stmt) { http_response_code(500); exit('Nuk mund të hapet profili.'); } // kontrollon kushtin
$stmt->bind_param('i', $userId); // lidh vlerat me kërkesën
$stmt->execute(); // ekzekuton kërkesën
$user = $stmt->get_result()->fetch_assoc(); // lexon rreshtin nga rezultati
$stmt->close(); // mbyll kërkesën
if (!$user) { $_SESSION = []; session_destroy(); header('Location: login.php'); exit; } // menaxhon sesionin e përdoruesit
function profile_h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } // funksioni profile_h
$role = (string)($user['roli'] ?? 'nxenes/e'); // vendos vlerën e role
?> <!-- tekst ose element i faqes -->
<!DOCTYPE html><html lang="sq"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Profili im | Biblioteka Ime</title><link rel="stylesheet" href="style.css"><style> /* dokument HTML5 */
.profile-wrap{max-width:850px;margin:55px auto;padding:0 20px}.profile-card{background:#fff;border:1px solid #e7e3d9;padding:clamp(24px,5vw,45px);box-shadow:0 15px 40px rgba(20,31,45,.07)}.profile-head{display:flex;align-items:center;gap:18px;margin-bottom:30px}.profile-avatar{width:64px;height:64px;border-radius:50%;display:grid;place-items:center;background:#e6f3f0;color:#147d82;font:700 28px Georgia,serif}.profile-head h1{margin:0 0 4px;font:700 30px Georgia,serif}.profile-head p{margin:0;color:#77808c;font-size:13px}.profile-data{display:grid;grid-template-columns:1fr 1fr;gap:14px}.profile-item{padding:16px;background:#f7f6f1;border:1px solid #ebe8df}.profile-item small{display:block;color:#77808c;font-size:10px;letter-spacing:.12em;text-transform:uppercase;margin-bottom:6px}.profile-item strong{overflow-wrap:anywhere;font-size:14px}.profile-actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:25px}.profile-actions a{padding:12px 17px;background:#1fa8a8;color:#102331;text-decoration:none;font-size:12px;font-weight:700}.profile-actions a.secondary{background:#172235;color:#fff}@media(max-width:560px){.profile-data{grid-template-columns:1fr}.profile-head h1{font-size:24px}} /* stil për .profile-wrap, .profile-card, .profile-head etj. */
</style><link rel="preconnect" href="https://fonts.googleapis.com"> <!-- mbyll elementin style -->
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@500;700&display=swap" rel="stylesheet"> <!-- lidh stilet ose fontet -->
<link rel="stylesheet" href="theme.css?v=1"> <!-- lidh stilet ose fontet -->
</head><body> <!-- mbyll elementin head -->
<header class="topbar"><a class="brand" href="index.php"><span>📚 Biblioteka Ime</span></a><nav><a href="index.php">Ballina</a><a href="dashboard.php">Paneli</a><a href="logout.php">Dil</a></nav></header> <!-- koka e dokumentit -->
<main class="profile-wrap"><section class="profile-card"><div class="profile-head"><div class="profile-avatar"><?= profile_h(mb_strtoupper(mb_substr((string)$user['emri'],0,1,'UTF-8'),'UTF-8')) ?></div><div><h1>Profili im</h1><p>Të dhënat e llogarisë tënde në Biblioteka Ime</p></div></div><div class="profile-data"><div class="profile-item"><small>Emri i plotë</small><strong><?= profile_h($user['emri']) ?></strong></div><div class="profile-item"><small>Username</small><strong><?= profile_h($user['username']) ?></strong></div><div class="profile-item"><small>Email</small><strong><?= profile_h($user['email']) ?></strong></div><div class="profile-item"><small>Roli</small><strong><?= profile_h($role) ?></strong></div></div><div class="profile-actions"><a href="dashboard.php">Kthehu te paneli →</a><a class="secondary" href="huazimet.php">Huazimet e mia</a></div></section></main><footer>© <?= date('Y') ?> Biblioteka Ime</footer></body></html> <!-- përmbajtja kryesore -->
