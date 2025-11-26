<?php
global $bdd;
global $pdo;
session_start();
require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/AbsencesData.php';
include_once(__DIR__ . '/../View/php/utils/verify_connexion.php');

$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();
$absencesData = new AbsencesData($pdo);

// Récupérer les absences de l'étudiant connecté
$absences = $absencesData->getAbsencesByStudentId($_SESSION['user_id']);

// Dédupliquer par id si besoin (prévention contre doublons côté SQL)
$unique = [];
foreach ($absences as $a) {
    $unique[$a->id] = $a;
}
$absences = array_values($unique);

// --- Filtres ---
$filterStatut = isset($_GET['statut']) && $_GET['statut'] !== "" ? $_GET['statut'] : null;
$filterDate   = isset($_GET['date']) && $_GET['date'] !== "" ? $_GET['date'] : null;

// Filtrer par statut
if ($filterStatut) {
    $absences = array_filter($absences, function($a) use ($filterStatut) {
        return $a->statut === $filterStatut;
    });
}

// Filtrer par date (normalisation Y-m-d)
if ($filterDate) {
    $absences = array_filter($absences, function($a) use ($filterDate) {
        if (!$a->date_debut) return false;
        $absenceDate = date("Y-m-d", strtotime($a->date_debut));
        return $absenceDate === $filterDate;
    });
}

// --- Pagination ---
$limits = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limits;
$totalAbsences = count($absences);
$totalPages = max(1, ceil($totalAbsences / $limits));
$page = max(1, min($page, $totalPages));

$absences = array_slice($absences, $offset, $limits);

//Faire fonctionner les filtres de la page (pas toucher)
function buildPageUrl($page, $statut, $date) {
    $params = ['page' => $page];
    if ($statut) $params['statut'] = $statut;
    if ($date)   $params['date'] = $date;
    return '?' . http_build_query($params);
}
require __DIR__ . '/../View/php/historique.php';
?>