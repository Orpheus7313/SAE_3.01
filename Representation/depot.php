<?php
global $pdo;
//start session
session_start();

require_once '../Model/AbsencesData.php';
require_once '../Model/Bdd.php';
require_once '../Model/Mail.php';
//check connexion
include_once __DIR__ . '/../View/php/utils/verify_connexion.php';
//Récupérer la connexion PDO
$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();
//Instanciation of AbsencesData
$absencesData = new AbsencesData($pdo);
//get absences by student id
$absences = $absencesData->getAbsencesByStudentId($_SESSION['user_id']);

// Send email for information about the justificatif to the student
$MailRecap = new Mail($pdo);
$success = $MailRecap->envoyerRecapitulatif($_SESSION['user_id']);

//render the depot view
require __DIR__.'/../View/php/depot.php';
?>