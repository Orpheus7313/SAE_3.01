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
// We'll now work by justificatifs. No need to prefetch absences list here.
// Fetch filters from URL already parsed below.

// Pagination handled by the model (SQL)
$limits = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$page = max(1, $page);
$offset = ($page - 1) * $limits;

// get filters from URL
$filterDate = isset($_GET['filter_date']) && $_GET['filter_date'] !== '' ? $_GET['filter_date'] : null;
$filterStatut = isset($_GET['filter_statut']) && $_GET['filter_statut'] !== '' ? $_GET['filter_statut'] : null;
$filterStudent = isset($_GET['filter_student']) && $_GET['filter_student'] !== '' ? (int)$_GET['filter_student'] : null;

// En Historique de décisions, n'afficher *par défaut* pas les justificatifs en attente.
if ($filterStatut === null) {
    $filterStatut = 'NO_PENDING';
}

// Use justificatif-focused methods
$justData = new JustificatifData($pdo);

// Count and paginate by justificatifs
$totalJust = $justData->countJustificatifsForResponsableFiltered($filterDate, $filterStatut, $filterStudent);
$totalPages = max(1, (int)ceil($totalJust / $limits));
if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $limits;
}

// get the justificatifs for the current page with filters applied
$justificatifs = $justData->getJustificatifsForResponsableFiltered($filterDate, $filterStatut, $filterStudent, $limits, $offset);

// For each justificatif retrieve associated absences (détails) to build display rows
$displayAll = [];
foreach ($justificatifs as $j) {
    // each $j is an associative array from the model
    $jid = isset($j['id_justificatif']) ? (int)$j['id_justificatif'] : null;
    if (!$jid) continue;
    $absForJ = $justData->getAbsencesdataForJustificatif($jid);
    // determine student/name/status from the first linked absence if present
    $first = $absForJ[0] ?? null;
    $displayAll[] = [
        'id_justificatif' => $jid,
        'id_absence' => $first['id_absence'] ?? null,
        'date_debut' => $j['date_debut'] ?? null,
        'date_fin' => $j['date_fin'] ?? null,
        'motif' => $j['motif'] ?? null,
        'commentaire' => $j['commentaire'] ?? null,
        'nom_fichier' => $j['nom_fichier'] ?? $j['nom'] ?? null,
        'chemin_fichier' => $j['chemin_fichier'] ?? $j['chemin'] ?? null,
        'merged' => true,
        'merged_absences' => array_map(function($a){return (int)$a['id_absence'];}, $absForJ),
        'prenom' => $j['prenom'] ?? ($first['prenom'] ?? ''),
        'nom' => $j['nom'] ?? ($first['nom'] ?? ''),
        'status' => $j['status'] ?? null,
        'est_controle' => $first['est_controle'] ?? false,
        'absences_details' => $absForJ
    ];
}

// We already fetched a page of justificatifs; displayAll is the page
$absences = $displayAll;

// Build helper hasJustif map: in this mode, every displayed row is a justificatif
$hasJustif = [];
foreach ($displayAll as $entry) {
    $id = $entry['id_absence'] ?? null;
    if ($id !== null) $hasJustif[(int)$id] = true;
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
    $normalized['id_justificatif'] = $normalized['id_justificatif'] ?? $normalized['id_justificatif'] ?? null;

    $absences[$i] = $normalized;
}

//Function to generate pagination URLs with filters
function buildPageUrl($page, $filterDate = null, $filterStatut = null, $filterStudent = null) {
    $params = ['page' => $page];
    if ($filterDate) $params['filter_date'] = $filterDate;
    // Do not expose the internal 'NO_PENDING' marker in querystring; it's a server-side behavior
    if ($filterStatut && $filterStatut !== 'NO_PENDING') $params['filter_statut'] = $filterStatut;
    if ($filterStudent) $params['filter_student'] = $filterStudent;
    return '?' . http_build_query($params);
}
// include RP historique view
require __DIR__ . '/../View/php/historiqueRP.php';
?>