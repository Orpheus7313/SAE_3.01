<?php
require_once 'Bdd.php';
global $bdd;

$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

// Chemin vers le fichier CSV
$csvFile = '../Ressources/Test_import.CSV';
$csvFile1 = '../Ressources/BUT3-240122-240223_anonymise.CSV';

$bdd->getVTData($csvFile1);

?>