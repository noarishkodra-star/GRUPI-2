
<?php
// Krijon lidhjen me databazën
$conn = new mysqli(
    "sql301.infinityfree.com",
    "if0_43067023",
    "Ajla20210101",
    "if0_43067023_bibloteka"
);

// Kontrollon nëse lidhja me databazën ka dështuar
if ($conn->connect_error) {
    die("Gabim ne lidhjen me databazen.");
}

// Përcakton kodimin për mbështetjen e karaktereve shqipe
$conn->set_charset("utf8mb4");
?>
