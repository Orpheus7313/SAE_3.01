<?php
global $pdo;
session_start();

require_once '../Model/AbsencesData.php';
require_once '../Model/Bdd.php';

include_once __DIR__ . '/../View/php/utils/verify_connexion.php';

$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

$absencesData = new AbsencesData($pdo);
$absences = $absencesData->getAbsencesByStudentId($_SESSION['user_id']);

require __DIR__.'/../View/php/depot.php';
?>