<?php
global $pdo;
//start session
session_start();

require_once __DIR__ . '/../Model/AbsencesData.php';
require_once __DIR__ .'/../Model/Bdd.php';
require_once __DIR__ . '/../Model/Mail.php';
//check connexion
include_once __DIR__ . '/utils/verify_connexion.php';
//receive PDO connexion
$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();
//Instanciation of AbsencesData
$absencesData = new AbsencesData($pdo);
//get absences by student id
$absences = $absencesData->getAbsencesByStudentId($_SESSION['user_id']);

$success = false;
if (isset($_GET['send_recap']) && (string)$_GET['send_recap'] === '1') {
    $MailRecap = new Mail($pdo);
    $success = $MailRecap->envoyerRecapitulatif($_SESSION['user_id']);
}

//render the depot view
require __DIR__.'/../View/php/depot.php';
?>