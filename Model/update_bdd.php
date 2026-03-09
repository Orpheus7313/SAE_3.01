<?php
require_once __DIR__ . '/Bdd.php';
global $bdd;
// Instantiating the database connection
$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

// Path to the CSV file
$csvFile = '../Ressources/Test_import.CSV';
$csvFile1 = '../Ressources/BUT3-240122-240223_anonymise.CSV';
// Import data from the CSV file
$bdd->getVTData($csvFile1);
?>