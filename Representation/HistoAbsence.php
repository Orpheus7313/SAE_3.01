<?php
session_start();
require_once '../../Model/AbsencesData.php';
require_once '../../Model/Bdd.php';

$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

include_once('utils/verify_connexion.php');

$statut = isset($_GET['statut']) && $_GET['statut'] !== '' ? $_GET['statut'] : null;
$absencesData = new AbsencesData($pdo);

if ($statut) {
    $absences = $absencesData->getAbsencesByStudentIdAndStatus($_SESSION['user_id'], $statut);
    var_dump($absences);

    include __DIR__ . '/../View/historique.php';

} else {
    $absences = $absencesData->getAbsencesByStudentId($_SESSION['user_id']);
    var_dump($absences);
    include __DIR__ . '/../View/historique.php';

}