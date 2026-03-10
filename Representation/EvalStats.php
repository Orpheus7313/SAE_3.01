<?php
session_start();
require_once __DIR__ . '/utils/verify_connexion.php';
require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/EvaluationData.php';
require_once __DIR__ . '/../Model/userData.php';

$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

$evalData = new EvaluationData($pdo);
$userData = new UserData($pdo);

$start = $_GET['start'] ?? null;
$end = $_GET['end'] ?? null;

// normaliser dates (vide => null)
$start = $start === '' ? null : $start;
$end = $end === '' ? null : $end;

// recueillir statistiques
$countsByMatiere = $evalData->countEvaluationsByMatiere($start, $end);
$rattr = $evalData->getRattrapageCounts($start, $end);

// obtenir la liste détaillée par matiere si demandé
$selectMatiere = isset($_GET['matiere']) ? (int)$_GET['matiere'] : null;
$evalCours = [];
if ($selectMatiere) {
    $evalCours = $evalData->getEvaluationsForMatiere($selectMatiere, $start, $end);
}

require __DIR__ . '/../View/php/eval_stats.php';

