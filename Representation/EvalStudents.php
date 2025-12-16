<?php
session_start();
require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/EvaluationData.php';

$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();
$evalData = new EvaluationData($pdo);

$idCours = isset($_GET['id_cours']) ? (int)$_GET['id_cours'] : 0;
if ($idCours <= 0) {
    die('Cours invalide');
}

$absents = $evalData->getAbsentStudentsForCours($idCours);
require __DIR__ . '/../View/php/eval_students.php';

