<?php
session_start();
require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/AbsencesData.php';

include_once __DIR__ . '/utils/verify_connexion.php';

$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

$absencesData = new AbsencesData($pdo);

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

$ok = $absencesData->setAbsenceStatus($idAbsence, 'DECLINED');
// set popup
if ($ok) {
    $_SESSION['flash_message'] = 'Le refus a été effectué.';
} else {
    $_SESSION['flash_message'] = 'Echec lors du refus.';
}
// Redirect back to the absence details page with status
$redirect = '/Representation/Details.php?id=' . $idAbsence . '&status=declined' . ($ok ? '' : '&error=update_failed');
header('Location: ' . $redirect);
exit();

