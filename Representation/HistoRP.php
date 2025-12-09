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
$filterStudent = isset($_GET['filter_student']) && $_GET['filter_student'] !== '' ? $_GET['filter_student'] : null;

// Filtrage côté PHP
if ($filterDate) {
    //array_filter to filter absences by date
    $absences = array_filter($absences, function($a) use ($filterDate) {
        if (empty($a['date_debut'])) return false;
        $absenceDate = date('Y-m-d', strtotime($a['date_debut']));
        return $absenceDate === $filterDate;
    });
}

if ($filterStatut) {
    $absences = array_filter($absences, function($a) use ($filterStatut) {
        return (string)($a['status'] ?? '') === (string)$filterStatut;
    });
}

if ($filterStudent) {
    $absences = array_filter($absences, function($a) use ($filterStudent) {
        return (string)($a['id_etudiant'] ?? '') === (string)$filterStudent;
    });
}

// --- GROUPING OF ABSENCES BY JUSTIFICATION (BEFORE PAGINATION) ---
$justData = new JustificatifData($pdo);
$idsToCheckAll = [];
foreach ($absences as $a) {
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
foreach ($absences as $a) {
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
            'nom_fichier' => $g['nom_fichier'] ?? null,
            'chemin_fichier' => $g['chemin_fichier'] ?? null,
            'merged' => true,
            'merged_absences' => $g['absence_ids'],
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

// sort and then replace the absence list with the aggregated version
usort($displayAll, function($x, $y) {
    $a = strtotime($x['date_debut'] ?? '');
    $b = strtotime($y['date_debut'] ?? '');
    return $a <=> $b;
});

$absences = $displayAll;
// --- End of grouping ---

// pagination limits = 10
$limits = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limits;
$totalAbsences = count($absences);
$totalPages = max(1, ceil($totalAbsences / $limits));
$page = max(1, min($page, $totalPages));

$absences = array_slice($absences, $offset, $limits);

// check for justificatifs for each absence
$justData = new JustificatifData($pdo);
$hasJustif = [];
$idsToCheck = [];
foreach ($absences as $a) {
    $id = $a['id_absence'] ?? null;
    if ($id !== null) {
        $idsToCheck[] = (int)$id;
    }
}

$justGroups = [];
if (!empty($idsToCheck)) {
    // Retrieves for each supporting document associated with the displayed absences: id_justificatif, absence_ids[], start_dt, end_dt
    $justGroups = $justData->getJustificatifsRangesForAbsences($idsToCheck);
}

// Create a mapping from absence_id to id_justificatif and group by justification.
$mapAbsToJust = [];
$groupByJust = [];
foreach ($justGroups as $g) {
    $jid = (int)$g['id_justificatif'];
    $aids = array_map('intval', $g['absence_ids']);
    foreach ($aids as $aid) {
        $mapAbsToJust[$aid] = $jid;
    }
    $groupByJust[$jid] = $g;
}

// Construct the final display list: skip individual absences covered by a justification.
$display = [];
$addedJust = [];
foreach ($absences as $a) {
    $aid = isset($a['id_absence']) ? (int)$a['id_absence'] : null;
    if ($aid && isset($mapAbsToJust[$aid])) {
        $jid = $mapAbsToJust[$aid];
        if (isset($addedJust[$jid])) {
            continue;
        }
        // add a summary entry representing the supporting documentation group
        $g = $groupByJust[$jid];
        $firstAid = $g['absence_ids'][0] ?? $aid;
        $display[] = [
            'id_absence' => $firstAid,
            'id_justificatif' => $jid,
            'date_debut' => $g['start_dt'],
            'date_fin' => $g['end_dt'],
            'motif' => $a['motif'] ?? null,
            'commentaire' => $a['commentaire'] ?? null,
            'nom_fichier' => $g['nom_fichier'] ?? null,
            'chemin_fichier' => $g['chemin_fichier'] ?? null,
            'merged' => true,
            'merged_absences' => $g['absence_ids'],
            // user information for the view
            'prenom' => $a['prenom'] ?? '',
            'nom' => $a['nom'] ?? '',
            'status' => $a['status'] ?? '',
            'est_controle' => $a['est_controle'] ?? false
        ];
        $addedJust[$jid] = true;
    } else {
        // Uncovered absence, add as is
        $display[] = $a;
    }
}

// Build $hasJustif awaited by the view
$hasJustif = [];
foreach ($idsToCheck as $id) {
    $hasJustif[(int)$id] = isset($mapAbsToJust[(int)$id]);
}

// Optional : order $display with date_debut
usort($display, function($x, $y) {
    $a = strtotime($x['date_debut'] ?? '');
    $b = strtotime($y['date_debut'] ?? '');
    return $a <=> $b;
});

$absences = $display;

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