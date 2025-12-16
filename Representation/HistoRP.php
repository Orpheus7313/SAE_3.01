<?php
// session start if not already started
session_start();
global $pdo;

include_once __DIR__ . '/utils/verify_connexion.php';
require_once __DIR__ . '/../Model/AbsencesData.php';
require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/JustificatifData.php';
require_once __DIR__ . '/../Model/UserData.php';
// get database connection
$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();
// object instanciation
$absencesData = new AbsencesData($pdo);
$userData = new UserData($pdo);
// get all students
$allStudents = $userData->getAllStudents();
//get all absences for the responsable
$absences = $absencesData->getAbsencesForResponsable();

// get filters from URL
$filterDate = isset($_GET['filter_date']) && $_GET['filter_date'] !== '' ? $_GET['filter_date'] : null;
$filterStatut = isset($_GET['filter_statut']) && $_GET['filter_statut'] !== '' ? $_GET['filter_statut'] : null;
$filterStudent = isset($_GET['filter_student']) && $_GET['filter_student'] !== '' ? (int)$_GET['filter_student'] : null;

// Pagination handled by the model (SQL)
$limits = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$page = max(1, $page);
$offset = ($page - 1) * $limits;

// Use model methods to get total count and the page of absences
$totalAbsences = $absencesData->countAbsencesForResponsableFiltered($filterDate, $filterStatut, $filterStudent);
$totalPages = max(1, (int)ceil($totalAbsences / $limits));
if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $limits;
}

// Get the absences for the current page with filters applied
$absences = $absencesData->getAbsencesForResponsableFiltered($filterDate, $filterStatut, $filterStudent, $limits, $offset);

// get all absences for the responsable (these already INNER JOIN abs_justif => only absences with justificatif)
$allAbsencesWithJustif = $absencesData->getAbsencesForResponsable();

// Apply additional filters (date and student) and keep only VALIDATE or DECLINED
$filteredAbs = array_filter($allAbsencesWithJustif, function($a) use($filterDate, $filterStudent) {
    // ensure statut is VALIDATE or DECLINED
    $status = strtoupper((string)($a['status'] ?? ''));
    if (!in_array($status, ['VALIDATE', 'DECLINED'])) return false;

    // filter by date if requested
    if ($filterDate) {
        $d = isset($a['date_debut']) ? date('Y-m-d', strtotime($a['date_debut'])) : null;
        if ($d !== $filterDate) return false;
    }

    // filter by student if requested
    if ($filterStudent !== null && $filterStudent !== '') {
        if (((int)($a['id_etudiant'] ?? 0)) !== (int)$filterStudent) return false;
    }

    return true;
});

// Re-index
$filteredAbs = array_values($filteredAbs);

// --- GROUPING OF ABSENCES BY JUSTIFICATION (AGGREGATE BEFORE PAGINATION) ---
$justData = new JustificatifData($pdo);
$idsToCheckAll = [];
foreach ($filteredAbs as $a) {
    $id = $a['id_absence'] ?? null;
    if ($id !== null) $idsToCheckAll[] = (int)$id;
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
foreach ($filteredAbs as $a) {
    $aid = isset($a['id_absence']) ? (int)$a['id_absence'] : null;
    if ($aid && isset($mapAbsToJustAll[$aid])) {
        $jid = $mapAbsToJustAll[$aid];
        if (isset($addedJustAll[$jid])) continue;
        $g = $groupByJustAll[$jid];
        $firstAid = $g['absence_ids'][0] ?? $aid;
        $displayAll[] = [
            'id_absence' => $firstAid,
            'id_justificatif' => $jid,
            'date_debut' => $g['start_dt'],
            'date_fin' => $g['end_dt'],
            'motif' => $a['motif'] ?? null,
            'commentaire' => $a['commentaire'] ?? null,
            'nom_fichier' => $g['nom_fichier'] ?? $g['nom'] ?? null,
            'chemin_fichier' => $g['chemin_fichier'] ?? $g['chemin'] ?? null,
            'merged' => true,
            'merged_absences' => $g['absence_ids'],
            'prenom' => $a['prenom'] ?? '',
            'nom' => $a['nom'] ?? '',
            'status' => $a['status'] ?? '',
            'est_controle' => $a['est_controle'] ?? false,
        ];
        $addedJustAll[$jid] = true;
    } else {
        if ($aid && isset($mapAbsToJustAll[$aid])) {
            $displayAll[] = $a;
        }
    }
}

// sort and then replace the absence list with the aggregated version
usort($displayAll, function($x, $y) {
    $a = strtotime($x['date_debut'] ?? '');
    $b = strtotime($y['date_debut'] ?? '');
    return $a <=> $b;
});

$totalAbsences = count($displayAll);
$totalPages = max(1, (int)ceil($totalAbsences / $limits));
if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $limits;
}
$displayPage = array_slice($displayAll, $offset, $limits);

$absences = $displayPage;

$hasJustif = [];
foreach ($displayAll as $entry) {
    $id = $entry['id_absence'] ?? null;
    if ($id !== null) $hasJustif[(int)$id] = isset($mapAbsToJustAll[(int)$id]);
}


// Normalize the inputs: convert objects into arrays and ensure the expected keys are used.
foreach ($absences as $i => $entry) {
    $normalized = [];
    if (is_object($entry)) {
        // convert public properties to an array
        $entry = (array)$entry;
    }
    if (is_array($entry)) {
        $normalized = $entry;
    } else {
        // Unexpected values: force a minimal array
        $normalized = [];
    }

    // Text field awaited by the view
    $normalized['id_absence'] = $normalized['id_absence'] ?? $normalized['id'] ?? null;
    $normalized['id_etudiant'] = $normalized['id_etudiant'] ?? $normalized['id_user'] ?? $normalized['idEtudiant'] ?? null;
    $normalized['prenom'] = $normalized['prenom'] ?? $normalized['prenom_etudiant'] ?? '';
    $normalized['nom'] = $normalized['nom'] ?? $normalized['nom_etudiant'] ?? '';
    $normalized['date_debut'] = $normalized['date_debut'] ?? $normalized['db'] ?? $normalized['dateDebut'] ?? null;
    $normalized['date_fin'] = $normalized['date_fin'] ?? $normalized['df'] ?? null;
    $normalized['motif'] = $normalized['motif'] ?? $normalized['raison'] ?? null;
    $normalized['status'] = $normalized['status'] ?? $normalized['etat'] ?? $normalized['statut'] ?? '';
    $normalized['est_controle'] = $normalized['est_controle'] ?? $normalized['controle'] ?? false;
    $normalized['merged'] = $normalized['merged'] ?? false;
    $normalized['id_justificatif'] = $normalized['id_justificatif'] ?? null;

    $absences[$i] = $normalized;
}

//Function to generate pagination URLs with filters
function buildPageUrl($page, $filterDate = null, $filterStatut = null, $filterStudent = null) {
    $params = ['page' => $page];
    if ($filterDate) $params['filter_date'] = $filterDate;
    if ($filterStatut) $params['filter_statut'] = $filterStatut;
    if ($filterStudent) $params['filter_student'] = $filterStudent;
    return '?' . http_build_query($params);
}
// include RP historique view
require __DIR__ . '/../View/php/historiqueRP.php';
?>