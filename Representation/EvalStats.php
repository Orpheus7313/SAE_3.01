<?php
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

$countsByMatiere = [];
$rattr = ['total_eval' => 0, 'eval_with_absents' => 0];
$selectMatiere = isset($_GET['matiere']) ? (int)$_GET['matiere'] : null;
$evalCours = [];
$statsError = null;

try {
    // recueillir statistiques
    $countsByMatiere = $evalData->countEvaluationsByMatiere($start, $end);
    $rattr = $evalData->getRattrapageCounts($start, $end);

    // obtenir la liste détaillée par matière si demandé
    if ($selectMatiere) {
        $evalCours = $evalData->getEvaluationsForMatiere($selectMatiere, $start, $end);
    }
} catch (Throwable $e) {
    error_log('EvalStats error: ' . $e->getMessage());
    $statsError = 'Impossible de charger les rattrapages pour le moment.';
}

require __DIR__ . '/../View/php/eval_stats.php';

