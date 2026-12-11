<?php
// Krijimi i lidhjes me databazën MySQL
$conn = new mysqli(
    "sql301.infinityfree.com", // Serveri i databazës
    "if0_43067023",            // Emri i përdoruesit
    "Ajla20210101",            // Fjalëkalimi
    "if0_43067023_bibloteka"   // Emri i databazës
);

// Kontrollimi nëse lidhja me databazën ka dështuar
if ($conn->connect_error) {

    // Shfaqja e mesazhit në rast të gabimit
    die("Gabim ne lidhjen me databazen.");
}

// Përcaktimi i kodimit UTF-8 për ruajtjen e shkronjave speciale
$conn->set_charset("utf8mb4");

?>
