<?php
// Start the session and include necessary files
session_start();
global $pdo;

require_once __DIR__ . '/../Model/AbsencesData.php';
require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/JustificatifData.php';
require_once __DIR__ . '/../Model/UserData.php';
require_once __DIR__ . '/utils/token_utils.php';
// Get database connection
$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();
// Verify that user is logged in
include_once __DIR__ . '/utils/verify_connexion.php';
// Object instantiation
$absencesData = new AbsencesData($pdo);
$userData = new UserData($pdo);
$justData = new JustificatifData($pdo);

// POST handling: process actions valider/refuser/demander_infos
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['jid'])) {
    // only RP can perform actions
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'ENSEIGNANT_RESPONSABLE') {
        header('HTTP/1.1 403 Forbidden');
        exit('Forbidden');
    }

    $action = $_POST['action'];
    $jid = (int)$_POST['jid'];
    // Map action to etat
    $map = [
        'valider' => 'VALIDATE',
        'refuser' => 'DECLINED',
        'demander_infos' => 'RETURNED'
    ];
    if (!isset($map[$action])) {
        header('Location: ' . $_SERVER['REQUEST_URI']);
        exit();
    }
    $newEtat = $map[$action];

    // helper to detect final states
    $isFinalEtat = function (?string $etat): bool {
        $e = strtoupper((string)($etat ?? ''));
        return in_array($e, ['VALIDATE', 'DECLINED'], true);
    };

    // load justificatif and check current state
    $justObj = $justData->getJustificatifById($jid);
    if ($justObj !== null && $isFinalEtat($justObj->getEtat())) {
        // already final: refuse to change
        $_SESSION['flash_message'] = 'Impossible d\'effectuer cette action : le justificatif est déjà ' . translateStatus($justObj->getEtat());
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }

    try {
        // Use model methods and wrap in transaction for atomic update
        if (!$pdo->inTransaction()) $pdo->beginTransaction();

        $updatedJust = $justData->setEtatJustificatif($jid, $newEtat);
        $updatedAbsCount = $justData->setEtatAbsencesForJustificatif($jid, $newEtat);

        if ($pdo->inTransaction()) $pdo->commit();

        // After processing, redirect back to the same page to avoid form re-submission
        header('Location: ' . $_SERVER['PHP_SELF'] . '?success=1');
        exit();

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        // Log and redirect with error
        error_log('TraiterJustif action error: ' . $e->getMessage());
        header('Location: ' . $_SERVER['PHP_SELF'] . '?error=1');
        exit();
    }
}

// get all students (for filter dropdown)
$allStudents = $userData->getAllStudents();

// fetch filters from URL (kept for compatibility)
$filterDate = isset($_GET['filter_date']) && $_GET['filter_date'] !== '' ? $_GET['filter_date'] : null;
$filterStudent = isset($_GET['filter_student']) && $_GET['filter_student'] !== '' ? (int)$_GET['filter_student'] : null;

// Pagination
$limits = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$page = max(1, $page);
$offset = ($page - 1) * $limits;

// Retrieve justificatifs with filters and pagination using JustificatifData
// Handle statut: removed default 'PENDING' - we no longer filter by statut server-side
$filterStatut = null;

// Count total matching justificatifs
$totalJust = $justData->countJustificatifsForResponsableFiltered($filterDate, $filterStatut, $filterStudent);
$totalPages = max(1, (int)ceil($totalJust / $limits));
if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $limits;
}

// Fetch the page of justificatifs
$rows = $justData->getJustificatifsForResponsableFiltered($filterDate, $filterStatut, $filterStudent, $limits, $offset);

$justificatifs = [];
$tokenMap = [];
foreach ($rows as $j) {
    $jid = isset($j['id_justificatif']) ? (int)$j['id_justificatif'] : null;
    if (!$jid) continue;

     // get absences and course info for this justificatif
     $absList = $justData->getAbsencesdataForJustificatif($jid);

    // gather student names (unique), absence ids, and min/max dates
    $absenceIds = [];
    $students = [];
    $dates = [];
    foreach ($absList as $a) {
        $absenceIds[] = (int)($a['id_absence'] ?? 0);
        if (!empty($a['date_debut'])) $dates[] = $a['date_debut'];
        $prenom = $a['prenom'] ?? $a['prenom_etudiant'] ?? '';
        $nom = $a['nom'] ?? $a['nom_etudiant'] ?? '';
        $studId = $a['id_etudiant'] ?? null;
        $key = ($studId !== null) ? (int)$studId : ($prenom . ' ' . $nom);
        if (!isset($students[$key])) {
            $students[$key] = ['id' => $studId, 'prenom' => $prenom, 'nom' => $nom];
        }
    }

    // If no students were collected from absences (edge case), try a direct model call
    if (empty($students)) {
        $students = [];
        $stuRows = $justData->getStudentsForJustificatif($jid);
        foreach ($stuRows as $s) {
            $students[($s['id'] ?? $s['prenom'] . ' ' . $s['nom'])] = $s;
        }
    }

    // Use the row data for motif/commentaire/nom_fichier if present
    $motif = $j['motif'] ?? null;
    $commentaire = $j['commentaire'] ?? null;
    $nomFichier = $j['nom_fichier'] ?? $j['nom'] ?? null;
    $cheminFichier = $j['chemin_fichier'] ?? $j['chemin'] ?? null;

    // Derive start/end from dates if available
    $start = null; $end = null;
    if (!empty($dates)) {
        $ts = array_filter(array_map(function($d){ return $d ? strtotime($d) : null; }, $dates));
        if (!empty($ts)) {
            $start = date('Y-m-d H:i:s', min($ts));
            $end = date('Y-m-d H:i:s', max($ts));
        }
    }

    // Si aucun fichier n'est lié, on n'affiche pas ce justificatif
    if (empty($nomFichier) && empty($cheminFichier)) {
        continue;
    }

    // Générer le token uniquement pour les justificatifs affichés
    $tokenMap[$jid] = generate_justif_token($jid);

    $justificatifs[] = [
        'id_justificatif' => $jid,
        'absence_ids' => array_values(array_unique($absenceIds)),
        'students' => array_values($students),
        'date_debut' => $start,
        'date_fin' => $end,
        'motif' => $motif,
        'commentaire' => $commentaire,
        'nom_fichier' => $nomFichier,
        'chemin_fichier' => $cheminFichier,
        'etat' => $j['status'] ?? $filterStatut,
        'absences_details' => $absList
    ];
}

// The results are already paginated by the model; provide variables expected by the view
$absences = $justificatifs; // view expects $absences; now each entry is a justificatif

// build a simple map hasJustif for compatibility (every entry has justificatif)
$hasJustif = [];
foreach ($justificatifs as $entry) {
    $aid = $entry['absence_ids'][0] ?? null;
    if ($aid !== null) $hasJustif[(int)$aid] = true;
}

// function to build page url
// Build pagination URL while preserving filter parameters. Use isset/null checks
function buildPageUrl($page, $filterDate = null, $filterStatut = null, $filterStudent = null)
{
    $params = ['page' => $page];
    if ($filterDate !== null) $params['filter_date'] = $filterDate;
    if ($filterStatut !== null) $params['filter_statut'] = $filterStatut;
    if ($filterStudent !== null) $params['filter_student'] = $filterStudent;
    return '?' . http_build_query($params);
}

// export token map for view
$tokenMap = $tokenMap ?? [];

// render the view (the same view file but we'll adapt it to handle justificatifs entries)
require __DIR__ . '/../View/php/traiter_justificatifs.php';
?>