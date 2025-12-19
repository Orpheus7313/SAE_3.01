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
include_once __DIR__ . '/utils/verify_connexion.php';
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

// --- Attach justificatifs info by delegating grouping to JustificatifData (before pagination) ---
$justData = new JustificatifData($pdo);
// collect IDs to check
$idsToCheckAll = [];
foreach ($absences as $a) {
    $id = isset($a['id_absence']) ? (int)$a['id_absence'] : (isset($a['id']) ? (int)$a['id'] : null);
    if ($id !== null) $idsToCheckAll[] = $id;
}

$justGroupsAll = [];
if (!empty($idsToCheckAll)) {
    $justGroupsAll = $justData->getJustificatifsRangesForAbsences($idsToCheckAll);
}

$mapAbsToJustAll = [];
$groupByJustAll = [];
foreach ($justGroupsAll as $g) {
    $jid = (int)$g['id_justificatif'];
    $aids = array_map('intval', $g['absence_ids']);
    foreach ($aids as $aid) $mapAbsToJustAll[$aid] = $jid;
    $groupByJustAll[$jid] = $g;
}

$displayAll = [];
$addedJustAll = [];
foreach ($absences as $a) {
    $aid = isset($a['id_absence']) ? (int)$a['id_absence'] : (isset($a['id']) ? (int)$a['id'] : null);
    if ($aid && isset($mapAbsToJustAll[$aid])) {
        $jid = $mapAbsToJustAll[$aid];
        if (isset($addedJustAll[$jid])) continue;
        $g = $groupByJustAll[$jid];
        $firstAid = $g['absence_ids'][0] ?? $aid;
        $displayAll[] = [
            'id_absence' => $firstAid,
            'id_justificatif' => $jid,
            'date_debut' => $g['start_dt'] ?? null,
            'date_fin' => $g['end_dt'] ?? null,
            'motif' => $a['motif'] ?? null,
            'commentaire' => $a['commentaire'] ?? null,
            'nom_fichier' => $g['nom_fichier'] ?? $g['nom'] ?? null,
            'chemin_fichier' => $g['chemin_fichier'] ?? $g['chemin'] ?? null,
            'merged' => true,
            'merged_absences' => $g['absence_ids'] ?? [],
            'prenom' => $a['prenom'] ?? '',
            'nom' => $a['nom'] ?? '',
            'status' => $a['status'] ?? '',
            'est_controle' => $a['est_controle'] ?? false,
        ];
        $addedJustAll[$jid] = true;
    } else {
        $displayAll[] = $a;
    }
}

// sort aggregated display by date_debut
usort($displayAll, function($x, $y) {
    $a = strtotime($x['date_debut'] ?? '');
    $b = strtotime($y['date_debut'] ?? '');
    return $a <=> $b;
});

$absences = $displayAll;

// build hasJustif map for the view
$hasJustif = [];
foreach ($absences as $entry) {
    $id = $entry['id_absence'] ?? null;
    if ($id !== null) $hasJustif[(int)$id] = isset($mapAbsToJustAll[(int)$id]);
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
require __DIR__ . '/../View/php/traiter_justificatifs.php';
?>