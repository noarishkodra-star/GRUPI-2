<?php // fillon kodi PHP
$conn = new mysqli( // vendos vlerën e conn
    "sql301.infinityfree.com", // instruksion PHP
    "if0_43067023", // instruksion PHP
    "Ajla20210101", // instruksion PHP
    "if0_43067023_bibloteka" // instruksion PHP
); // mbyll bllokun

if ($conn->connect_error) { // kontrollon kushtin
    die("Gabim ne lidhjen me databazen."); // ndalon skriptin
} // mbyll bllokun

$conn->set_charset("utf8mb4"); // instruksion PHP
?> <!-- tekst ose element i faqes -->

