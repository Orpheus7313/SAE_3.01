<?php
// session start if not already started
session_start();
global $pdo;

include_once __DIR__ . '/utils/verify_connexion.php';
require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/JustificatifData.php';
require_once __DIR__ . '/../Model/UserData.php';

// get database connection
$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

$userData = new UserData($pdo);
$justData = new JustificatifData($pdo);

$allStudents = $userData->getAllStudents();

// filtres
$filterDate = isset($_GET['filter_date']) && $_GET['filter_date'] !== '' ? $_GET['filter_date'] : null;
$filterStatut = isset($_GET['filter_statut']) && $_GET['filter_statut'] !== '' ? strtoupper((string)$_GET['filter_statut']) : null;
$filterStudent = isset($_GET['filter_student']) && $_GET['filter_student'] !== '' ? (int)$_GET['filter_student'] : null;

// Pagination
$limits = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$page = max(1, $page);
$offset = ($page - 1) * $limits;

// Charger justificatifs historisés
$allowed = ['VALIDATE', 'DECLINED', 'RETURNED'];
$etats = $filterStatut ? [$filterStatut] : $allowed;
// sécurité filtre
$etats = array_values(array_intersect($etats, $allowed));
if (empty($etats)) $etats = $allowed;

$justifs = $justData->listJustificatifsForRPByEtats($etats);

// Regrouper les justificatifs qui couvrent les mêmes absences
$justifs = $justData->groupJustificatifsBySameAbsences($justifs);

// filtres complémentaires
$justifs = array_values(array_filter($justifs, function($j) use ($filterDate, $filterStudent) {
    if ($filterStudent !== null) {
        if ((int)($j['id_etudiant'] ?? 0) !== (int)$filterStudent) return false;
    }
    if ($filterDate) {
        $db = $j['date_debut'] ?? null;
        if (!$db) return false;
        $d = date('Y-m-d', strtotime($db));
        if ($d !== $filterDate) return false;
    }
    return true;
}));

$totalAbsences = count($justifs);
$totalPages = max(1, (int)ceil($totalAbsences / $limits));
if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $limits;
}
$absences = array_slice($justifs, $offset, $limits);

function buildPageUrl($page, $filterDate = null, $filterStatut = null, $filterStudent = null) {
    $params = ['page' => $page];
    if ($filterDate) $params['filter_date'] = $filterDate;
    if ($filterStatut) $params['filter_statut'] = $filterStatut;
    if ($filterStudent !== null && $filterStudent !== '') $params['filter_student'] = $filterStudent;
    return '?' . http_build_query($params);
}

require __DIR__ . '/../View/php/historiqueRP.php';
?>