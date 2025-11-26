<?php
session_start();
require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/AbsencesData.php';

include_once __DIR__ . '/../View/php/utils/verify_connexion.php';

$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

$absencesData = new AbsencesData($pdo);

if (!isset($_POST['idAbsence'])) {
    header('Location: /Representation/HistoRP.php?error=missing_id');
    exit();
}

$idAbsence = (int)$_POST['idAbsence'];

// Vérifier le rôle
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'ENSEIGNANT_RESPONSABLE') {
    header('Location: /Representation/HistoRP.php?error=forbidden');
    exit();
}

$ok = $absencesData->setAbsenceStatus($idAbsence, 'VALIDATE');

$redirect = '/Representation/Details.php?id=' . $idAbsence . '&status=validated' . ($ok ? '' : '&error=update_failed');
header('Location: ' . $redirect);
exit();

