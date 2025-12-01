<?php
// start the session and include necessary files
session_start();
require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/AbsencesData.php';
require_once __DIR__ . '/../Model/JustificatifData.php';
include_once __DIR__ . '/../View/php/utils/verify_connexion.php';

// get database connection
$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

// instantiate AbsencesData
$absencesData = new AbsencesData($pdo);

// retrieve absences for the logged-in student
$absences = $absencesData->getAbsencesByStudentId($_SESSION['user_id']);

// fetch filters from URL
$filterDate   = isset($_GET['filter_date']) && $_GET['filter_date'] !== "" ? $_GET['filter_date'] : null;
$filterStatut = isset($_GET['filter_statut']) && $_GET['filter_statut'] !== "" ? $_GET['filter_statut'] : null;

// PHP-side filtering
if ($filterDate) {
    $absences = array_filter($absences, fn($a) => !empty($a->date_debut) && date('Y-m-d', strtotime($a->date_debut)) === $filterDate);
}
if ($filterStatut) {
    $absences = array_filter($absences, fn($a) => $a->statut === $filterStatut);
}

//Pagination
$limits = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$totalAbsences = count($absences);
$totalPages = max(1, ceil($totalAbsences / $limits));
$page = max(1, min($page, $totalPages));
$offset = ($page - 1) * $limits;
$absences = array_slice($absences, $offset, $limits);

// check for justificatifs for each absence
$justData = new JustificatifData($pdo);
$hasJustif = [];
$idsToCheck = [];
foreach ($absences as $a) {
    $id = is_object($a) ? ($a->id ?? $a->getId()) : ($a['id_absence'] ?? null);
    if ($id !== null) {
        $idsToCheck[] = (int)$id;
    }
}
if (!empty($idsToCheck)) {
    $hasJustif = $justData->hasJustificatifsForAbsences($idsToCheck);
}

// function that generate the pagination URLs with filters
function buildPageUrl($page, $filterDate = null, $filterStatut = null) {
    $params = ['page' => $page];
    if ($filterDate) $params['filter_date'] = $filterDate;
    if ($filterStatut) $params['filter_statut'] = $filterStatut;
    return '?' . http_build_query($params);
}

// render the historique view
require __DIR__ . '/../View/php/historique.php';
