<?php
session_start();
require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/AbsencesData.php';
require_once __DIR__ . '/../Model/InfoSupp.php';

include_once __DIR__ . '/../View/php/utils/verify_connexion.php';

$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

$absencesData = new AbsencesData($pdo);

if (!isset($_POST['idAbsence'])) {
    header('Location: /Representation/HistoRP.php?error=missing_id');
    exit();
}

$idAbsence = (int)$_POST['idAbsence'];
$commentaire = isset($_POST['commentaire_infos']) ? trim($_POST['commentaire_infos']) : null;

// Vérifier le rôle
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'ENSEIGNANT_RESPONSABLE') {
    header('Location: /Representation/HistoRP.php?error=forbidden');
    exit();
}

// Mettre à jour le statut sur RETURNED (retour pour complément d'information)
$ok = $absencesData->setAbsenceStatus($idAbsence, 'RETURNED');

// Envoyer le mail
$infoSupp = new InfoSupp($pdo);
$success = $infoSupp->envoyerDemandeInfos($idAbsence, $commentaire);

// Message flash
if ($ok && $success) {
    $_SESSION['flash_message'] = "La demande d'informations supplémentaires a été envoyée avec succès.";
} else {
    $_SESSION['flash_message'] ="Echec lors de la demande d'informations supplémentaires.";
}

$redirect = '/Representation/Details.php?id=' . $idAbsence . '&status=returned' . ($ok ? '' : '&error=update_failed');
header('Location: ' . $redirect);
exit();

