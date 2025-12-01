<?php
// start the session and include necessary files
session_start();
require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/JustificatifData.php';
require_once __DIR__ . '/../Model/AbsencesData.php';
// check user connexion
include_once __DIR__ . '/../View/php/utils/verify_connexion.php';

$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();
// instanciation of AbsencesData
$absencesData = new AbsencesData($pdo);
// get absence id from GET or POST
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

// if no valid id, redirect to history page with error
if ($idAbsence <= 0) {
    // Déterminer la page d'historique en fonction du rôle
    $redirect = (isset($_SESSION['role']) && $_SESSION['role'] === 'ENSEIGNANT_RESPONSABLE') ? '/Representation/HistoRP.php' : '/Representation/HistoAbsence.php';
    header('Location: ' . $redirect . '?error=missing_id');
    exit();
}
// instanciation and fetch justificatifs for the absence
$justData = new JustificatifData($pdo);
$justificatifs = $justData->getJustificatifsByAbsence($idAbsence);
//retrieve absence details based on user role
$absenceDetails = null;
if (isset($_SESSION['role']) && $_SESSION['role'] === 'ENSEIGNANT_RESPONSABLE') {
    $absenceDetails = $absencesData->getAbsenceDetailsById($idAbsence);
}else{
    require (__DIR__."/login.php");
}
// determine target history page based on role
$target = (isset($_SESSION['role']) && $_SESSION['role'] === 'ENSEIGNANT_RESPONSABLE')
    ? '/Representation/HistoRP.php'
    : '/Representation/HistoAbsence.php';

require( __DIR__ . '/../View/php/justificatif_details.php');

?>