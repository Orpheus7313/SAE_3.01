<?php
//Start Session and include necessary files
session_start();
require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/AbsencesData.php';
include_once __DIR__ . '/utils/verify_connexion.php';
//Get database connection
$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();
//Object instantiation
$absencesData = new AbsencesData($pdo);
//redirect if idAbsence is not set
if (!isset($_POST['idAbsence'])) {
    header('Location: /Representation/HistoRP.php?error=missing_id');
    exit();
}

$idAbsence = (int)$_POST['idAbsence'];

// check if user is ENSEIGNANT_RESPONSABLE
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'ENSEIGNANT_RESPONSABLE') {
    header('Location: /Representation/HistoRP.php?error=forbidden');
    exit();
}

$ok = $absencesData->setAbsenceStatus($idAbsence, 'VALIDATE');
// set popup
if ($ok) {
    $_SESSION['flash_message'] = 'La validation a été effectuée.';
} else {
    $_SESSION['flash_message'] = 'Echec lors de la validation.';
}

//redirect to details page with status
$redirect = '/Representation/Details.php?id=' . $idAbsence . '&status=validated' . ($ok ? '' : '&error=update_failed');
header('Location: ' . $redirect);
exit();
