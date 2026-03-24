<?php
// start the session and include necessary files
session_start();
require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/AbsencesData.php';
require_once __DIR__ . '/../Model/JustificatifData.php';
include_once __DIR__ . '/utils/verify_connexion.php';

// get database connection
$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

// instantiate AbsencesData
$absencesData = new AbsencesData($pdo);
// instantiate JustificatifData early for stats
$justData = new JustificatifData($pdo);

// retrieve all absences for the logged-in student (unpaginated) --- keep a copy for stats
$allAbsencesFull = $absencesData->getAbsencesByStudentId($_SESSION['user_id']);

// retrieve absences for the logged-in student (will be filtered/paginated below)
$absences = $allAbsencesFull;

// compute unjustified count on the full set
$idsAll = [];
foreach ($allAbsencesFull as $a) {
    $id = is_object($a) ? ($a->id ?? $a->getId()) : ($a['id_absence'] ?? null);
    if ($id !== null) $idsAll[] = (int)$id;
}
$unjustifiedCount = 0;
if (!empty($idsAll)) {
    // fetch justificatif states grouped by absence in a single query
    $placeholders = implode(',', array_fill(0, count($idsAll), '?'));
    $sql = "SELECT aj.id_absence AS id_absence, j.etat AS etat FROM abs_justif aj JOIN justificatifs j ON aj.id_justificatif = j.id_justificatif WHERE aj.id_absence IN ($placeholders)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($idsAll);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);


    // build map id_absence => list of etats
    $etatMap = [];
    foreach ($rows as $r) {
        $aid = (int)($r['id_absence'] ?? 0);
        $etat = $r['etat'] ?? null;
        if (!isset($etatMap[$aid])) $etatMap[$aid] = [];
        $etatMap[$aid][] = $etat;
    }

    foreach ($idsAll as $aid) {
        // if no justificatif linked -> unjustified
        if (empty($etatMap[(int)$aid] ?? [])) {
            $unjustifiedCount++;
            continue;
        }
        // If all linked justificatifs are EN ATTENTE, consider unjustified
        $etats = $etatMap[(int)$aid];
        $allPending = true;
        foreach ($etats as $e) {
            if ($e !== null && strtoupper((string)$e) !== 'EN ATTENTE') {
                $allPending = false;
                break;
            }
        }
        if ($allPending) $unjustifiedCount++;
    }
}
// points lost: 0.1 per unjustified absence starting from the 5th
$pointsLost = 0.0;
if ($unjustifiedCount > 4) {
    // nouvelle règle : au 5e on perd 0,5, puis +0,1 par absence supplémentaire => équivalent à 0,1 * nb_abs
    $pointsLost = ((float)$unjustifiedCount) * 0.1;
}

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
    // return an absolute URL that points to the front controller and includes the route
    $base = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $route = 'rep/HistoAbsence';
    return $base . '?route=' . rawurlencode($route) . '&' . http_build_query($params);
}

// render the historique view
require __DIR__ . '/../View/php/historique.php';
