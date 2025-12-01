<?php
session_start();
require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/JustificatifData.php';
require_once __DIR__ . '/../Model/AbsencesData.php';

include_once __DIR__ . '/../View/php/utils/verify_connexion.php';

$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

$absencesData = new AbsencesData($pdo);

$rawId = null;
$rawJustifId = null;
if (isset($_GET['id'])) {
    $rawId = $_GET['id'];
} elseif (isset($_GET['id_absence'])) {
    $rawId = $_GET['id_absence'];
} elseif (isset($_POST['id'])) {
    $rawId = $_POST['id'];
} elseif (isset($_POST['id_absence'])) {
    $rawId = $_POST['id_absence'];
}

// Support for justif_id to show a specific justificatif directly
if (isset($_GET['justif_id'])) {
    $rawJustifId = $_GET['justif_id'];
} elseif (isset($_POST['justif_id'])) {
    $rawJustifId = $_POST['justif_id'];
}

$idAbsence = (int)$rawId;
$justifId = $rawJustifId !== null ? (int)$rawJustifId : null;

// If a justificatif id is provided, fetch that justificatif directly
$justData = new JustificatifData($pdo);
$justificatifs = [];
$absenceDetails = null;

if ($justifId !== null && $justifId > 0) {
    $just = $justData->getJustificatifById($justifId);
    if ($just !== null) {
        $justificatifs[] = $just;
        // try to set associated absence id for context
        $idAbsence = $just->getIdAbsence() ?? $idAbsence;
        // load absenceDetails if responsable
        if (isset($_SESSION['role']) && $_SESSION['role'] === 'ENSEIGNANT_RESPONSABLE') {
            $absenceDetails = $absencesData->getAbsenceDetailsById((int)$idAbsence);
        }
    }
} else {
    // Si aucun id justificatif, on continue avec le fonctionnement par id_absence
    if ($idAbsence > 0) {
        $justificatifs = $justData->getJustificatifsByAbsence($idAbsence);
        if (isset($_SESSION['role']) && $_SESSION['role'] === 'ENSEIGNANT_RESPONSABLE') {
            $absenceDetails = $absencesData->getAbsenceDetailsById($idAbsence);
        }
    }
}

// Si aucun id valable fourni et aucune justificatif, rediriger
if (($idAbsence <= 0) && empty($justificatifs)) {
    // Déterminer la page d'historique en fonction du rôle
    $redirect = (isset($_SESSION['role']) && $_SESSION['role'] === 'ENSEIGNANT_RESPONSABLE') ? '/Representation/HistoRP.php' : '/Representation/HistoAbsence.php';
    header('Location: ' . $redirect . '?error=missing_id');
    exit();
}


$target = (isset($_SESSION['role']) && $_SESSION['role'] === 'ENSEIGNANT_RESPONSABLE')
    ? '/Representation/HistoRP.php'
    : '/Representation/HistoAbsence.php';

require( __DIR__ . '/../View/php/justificatif_details.php');

?>