<?php
global $bdd;
global $pdo;
session_start();
require_once '../Model/AbsencesData.php';
require_once '../Model/Bdd.php';

$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

include_once('../View/php/utils/verify_connexion.php');

$statut = isset($_GET['statut']) && $_GET['statut'] !== '' ? $_GET['statut'] : null;
$absencesData = new AbsencesData($pdo);


$absences = $absencesData->getAbsencesByStudentId($_SESSION['user_id']);

header('Location: ../View/php/historique.php');

