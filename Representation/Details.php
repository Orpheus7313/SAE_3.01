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
if (isset($_GET['id'])) {
    $rawId = $_GET['id'];
} elseif (isset($_GET['id_absence'])) {
    $rawId = $_GET['id_absence'];
} elseif (isset($_POST['id'])) {
    $rawId = $_POST['id'];
} elseif (isset($_POST['id_absence'])) {
    $rawId = $_POST['id_absence'];
}

$idAbsence = (int)$rawId;

// Si aucun id valide n'est fourni, rediriger proprement vers l'historique
if ($idAbsence <= 0) {
    // Déterminer la page d'historique en fonction du rôle
    $redirect = (isset($_SESSION['role']) && $_SESSION['role'] === 'ENSEIGNANT_RESPONSABLE') ? '/Representation/HistoRP.php' : '/Representation/HistoAbsence.php';
    header('Location: ' . $redirect . '?error=missing_id');
    exit();
}

$justData = new JustificatifData($pdo);
$justificatifs = $justData->getJustificatifsByAbsence($idAbsence);

$absenceDetails = null;
if (isset($_SESSION['role']) && $_SESSION['role'] === 'ENSEIGNANT_RESPONSABLE') {
    $absenceDetails = $absencesData->getAbsenceDetailsById($idAbsence);
}

$target = (isset($_SESSION['role']) && $_SESSION['role'] === 'ENSEIGNANT_RESPONSABLE')
    ? '/Representation/HistoRP.php'
    : '/Representation/HistoAbsence.php';

require( __DIR__ . '/../View/php/justificatif_details.php');

?>