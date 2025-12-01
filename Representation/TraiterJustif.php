<?php
// Start the session and include necessary files
session_start();
global $pdo;

require_once __DIR__ . '/../Model/AbsencesData.php';
require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/JustificatifData.php';
require_once __DIR__ . '/../Model/UserData.php';
// Get database connection
$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();
// Verify that user is logged in
include_once __DIR__ . '/../View/php/utils/verify_connexion.php';
// Object instantiation
$absencesData = new AbsencesData($pdo);
$absences = $absencesData->getAbsencesPend();
$userData = new UserData($pdo);

$allStudents = $userData->getAllStudents();

//fetch filters from URL
$filterDate = isset($_GET['filter_date']) && $_GET['filter_date'] !== '' ? $_GET['filter_date'] : null;
$filterStatut = isset($_GET['filter_statut']) && $_GET['filter_statut'] !== '' ? $_GET['filter_statut'] : null;
$filterStudent = isset($_GET['filter_student']) && $_GET['filter_student'] !== '' ? $_GET['filter_student'] : null;

// PHP-side filtering
if ($filterDate) {
    $absences = array_filter($absences, function ($a) use ($filterDate) {
        if (empty($a['date_debut'])) return false;
        $absenceDate = date('Y-m-d', strtotime($a['date_debut']));
        return $absenceDate === $filterDate;
    });
}
// filter by status
if ($filterStatut) {
    $absences = array_filter($absences, function ($a) use ($filterStatut) {
        return (string)($a['status'] ?? '') === (string)$filterStatut;
    });
}
//filter by student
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

// function to build page URL with filters
function buildPageUrl($page, $filterDate = null, $filterStatut = null, $filterStudent = null)
{
    $params = ['page' => $page];
    if ($filterDate) $params['filter_date'] = $filterDate;
    if ($filterStatut) $params['filter_statut'] = $filterStatut;
    if ($filterStudent) $params['filter_student'] = $filterStudent;
    return '?' . http_build_query($params);
}
// render the HistoriqueRP view
require __DIR__ . '/../View/php/historiqueRP.php';
?>