<?php
session_start();
global $pdo;

require_once __DIR__ . '/../Model/AbsencesData.php';
require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/JustificatifData.php';
require_once __DIR__ . '/../Model/UserData.php';

$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

include_once __DIR__ . '/../View/php/utils/verify_connexion.php';

$absencesData = new AbsencesData($pdo);
$absences = $absencesData->getAbsencesPend();
$justificatifData = new JustificatifData($pdo);
$userData = new UserData($pdo);

$allStudents = $userData->getAllStudents();

$absences = array_filter($absences, function ($a) {
    return isset($a['status']) && $a['status'] === 'PENDING';
});

// Récupération des filtres depuis l'URL
$filterDate = isset($_GET['filter_date']) && $_GET['filter_date'] !== '' ? $_GET['filter_date'] : null;
$filterStatut = isset($_GET['filter_statut']) && $_GET['filter_statut'] !== '' ? $_GET['filter_statut'] : null;
$filterStudent = isset($_GET['filter_student']) && $_GET['filter_student'] !== '' ? $_GET['filter_student'] : null;

// Filtrage côté PHP
if ($filterDate) {
    $absences = array_filter($absences, function ($a) use ($filterDate) {
        if (empty($a['date_debut'])) return false;
        $absenceDate = date('Y-m-d', strtotime($a['date_debut']));
        return $absenceDate === $filterDate;
    });
}

if ($filterStatut) {
    $absences = array_filter($absences, function ($a) use ($filterStatut) {
        return (string)($a['status'] ?? '') === (string)$filterStatut;
    });
}

if ($filterStudent) {
    $absences = array_filter($absences, function ($a) use ($filterStudent) {
        return (string)($a['id_etudiant'] ?? '') === (string)$filterStudent;
    });
}


// Pagination
$limits = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limits;
$totalAbsences = count($absences);
$totalPages = max(1, ceil($totalAbsences / $limits));
$page = max(1, min($page, $totalPages));

$absences = array_slice($absences, $offset, $limits);

// Fonction pour générer les URLs de pagination avec filtres
function buildPageUrl($page, $filterDate = null, $filterStatut = null, $filterStudent = null)
{
    $params = ['page' => $page];
    if ($filterDate) $params['filter_date'] = $filterDate;
    if ($filterStatut) $params['filter_statut'] = $filterStatut;
    if ($filterStudent) $params['filter_student'] = $filterStudent;
    return '?' . http_build_query($params);
}

require __DIR__ . '/../View/php/historiqueRP.php';
?>