<?php
global $pdo;
//start session
session_start();

require_once '../Model/AbsencesData.php';
require_once '../Model/Bdd.php';
require_once '../Model/Mail.php';
//check connexion
include_once __DIR__ . '/utils/verify_connexion.php';
//receive PDO connexion
$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();
//Instanciation of AbsencesData
$absencesData = new AbsencesData($pdo);
//get absences by student id
$absences = $absencesData->getAbsencesByStudentId($_SESSION['user_id']);

// Send email for information about the justificatif to the student
// NOTE: Ne pas envoyer automatiquement le récapitulatif à chaque affichage de la page.
// L'envoi doit être déclenché explicitement après la création d'un justificatif (upload_justificatif)
// ou via un paramètre explicite pour debug/confirmation.
$success = false;
if (isset($_GET['send_recap']) && (string)$_GET['send_recap'] === '1') {
    $MailRecap = new Mail($pdo);
    $success = $MailRecap->envoyerRecapitulatif($_SESSION['user_id']);
}

//render the depot view
require __DIR__.'/../View/php/depot.php';
?>