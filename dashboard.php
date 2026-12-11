<?php

// Kontrollon nëse sesioni nuk është aktiv
// Nëse nuk është aktiv, e fillon atë
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Përfshin lidhjen me databazën
require_once "db.php";

// Kontrollon nëse përdoruesi është i kyçur
if (!isset($_SESSION["user_id"])) {

    // Nëse nuk është i kyçur, e dërgon te login.php
    header("Location: login.php");
    exit;
}

// Merr ID-në e përdoruesit nga sesioni
$user_id = (int) $_SESSION["user_id"];

// Përgatit kërkesën për të marrë emrin dhe rolin nga databaza
$stmt = $conn->prepare("SELECT emri, roli FROM users WHERE id = ?");

// Lidh ID-në me kërkesën SQL
$stmt->bind_param("i", $user_id);

// Ekzekuton kërkesën
$stmt->execute();

// Merr rezultatin nga databaza
$rezultati = $stmt->get_result();

// Merr të dhënat e përdoruesit
$perdoruesi = $rezultati->fetch_assoc();

// Mbyll kërkesën
$stmt->close();

// Kontrollon nëse përdoruesi ekziston
if (!$perdoruesi) {

    // Shkatërron sesionin
    session_destroy();

    // Kthen përdoruesin te faqja e kyçjes
    header("Location: login.php");
    exit;
}

// Merr emrin e përdoruesit
$emri = $perdoruesi["emri"] ?? "Përdorues";

// Merr rolin dhe largon hapësirat e panevojshme
$roli = strtolower(trim($perdoruesi["roli"] ?? ""));

// Normalizon rolet e përdoruesve
if (in_array($roli, ["administrator", "admin"], true)) {

    // Nëse është administrator, cakton rolin administrator
    $roli = "administrator";

} elseif (in_array($roli, ["punetor", "punetor/e", "punëtor/e", "puntor/e"], true)) {

    // Nëse është punëtor, cakton rolin punetor/e
    $roli = "punetor/e";

} else {

    // Çdo rol tjetër trajtohet si nxënës
    $roli = "nxenes/e";
}

// Kontrollon nëse roli është bosh ose pa rol
if (
    empty($perdoruesi["roli"]) ||
    strtolower(trim($perdoruesi["roli"])) === "pa rol"
) {

    // Përgatit kërkesën për ndryshimin e rolit në databazë
    $ndrysho = $conn->prepare("UPDATE users SET roli = ? WHERE id = ?");

    // Cakton rolin e ri
    $roliRi = "nxenes/e";

    // Lidh rolin e ri dhe ID-në me kërkesën
    $ndrysho->bind_param("si", $roliRi, $user_id);

    // Ekzekuton ndryshimin
    $ndrysho->execute();

    // Mbyll kërkesën
    $ndrysho->close();
}

// Përditëson të dhënat e përdoruesit në sesion
$_SESSION["emri"] = $emri;
$_SESSION["roli"] = $roli;

// Kontrollon nëse përdoruesi është administrator
$eshteAdmin = ($roli === "administrator");

// Cakton emrin e rolit që do të shfaqet në faqe
if ($roli === "administrator") {
    $roliShfaq = "Administrator";

} elseif ($roli === "punetor/e") {
    $roliShfaq = "Punëtor";

} else {
    $roliShfaq = "Nxënës";
}

?>
