<?php
// start the session and include necessary files
session_start();
require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/AbsencesData.php';
require_once __DIR__ . '/../Model/Mail.php';
// check if user is logged in
include_once __DIR__ . '/../View/php/utils/verify_connexion.php';
//get database connection
$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

$absencesData = new AbsencesData($pdo);
if (!isset($_POST['idAbsence'])) {
    header('Location: /Representation/HistoRP.php?error=missing_id');
    exit();
}

$idAbsence = (int)$_POST['idAbsence'];
$commentaire = isset($_POST['commentaire_infos']) ? trim($_POST['commentaire_infos']) : null;

// check if user has the right role if not redirect to forbidden page.
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'ENSEIGNANT_RESPONSABLE') {
    header('Location: /Representation/HistoRP.php?error=forbidden');
    exit();
}

// update absence status to RETURNED
$ok = $absencesData->setAbsenceStatus($idAbsence, 'RETURNED');

// send email for additional information request to the student
$MailInfoSupp = new Mail($pdo);
$success = $MailInfoSupp->envoyerDemandeInfos($idAbsence, $commentaire);

// flash message based on the operation result
if ($ok && $success) {
    $_SESSION['flash_message'] = "La demande d'informations supplémentaires a été envoyée avec succès.";
} else {
    $_SESSION['flash_message'] ="Echec lors de la demande d'informations supplémentaires.";
}

$redirect = '/Representation/Details.php?id=' . $idAbsence . '&status=returned' . ($ok ? '' : '&error=update_failed');
header('Location: ' . $redirect);
exit();

