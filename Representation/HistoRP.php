<?php
// Start the session and include necessary files
session_start();
global $pdo;

require_once __DIR__ . '/../Model/AbsencesData.php';
require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/JustificatifData.php';
require_once __DIR__ . '/../Model/userData.php';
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

// Route canonique pour cette page
$route = 'rep/HistoRP';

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
        'valider' => 'VALIDEE',
        'refuser' => 'REFUSEE',
        'demander_infos' => 'RETOURNEE'
    ];
    if (!isset($map[$action])) {
        header('Location: ' . $_SERVER['REQUEST_URI']);
        exit();
    }
    $newEtat = $map[$action];

    try {
        // Use model methods and wrap in transaction for atomic update
        if (!$pdo->inTransaction()) $pdo->beginTransaction();

        $updatedJust = $justData->setEtatJustificatif($jid, $newEtat);
        $updatedAbsCount = $justData->setEtatAbsencesForJustificatif($jid, $newEtat);

        if ($pdo->inTransaction()) $pdo->commit();

        // After processing, redirect back to the same page to avoid form re-submission
        header('Location: ' . $_SERVER['PHP_SELF'] . '?' . http_build_query(['route' => $route, 'success' => 1]));
        exit();

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        // Log and redirect with error
        error_log('TraiterJustif action error: ' . $e->getMessage());
        header('Location: ' . $_SERVER['PHP_SELF'] . '?' . http_build_query(['route' => $route, 'error' => 1]));
        exit();
    }
}

// get all students (for filter dropdown)
$allStudents = $userData->getAllStudents();

// fetch filters from URL (kept for compatibility)
$filterDate = isset($_GET['filter_date']) && $_GET['filter_date'] !== '' ? $_GET['filter_date'] : null;
$filterStudent = isset($_GET['filter_student']) && $_GET['filter_student'] !== '' ? (int)$_GET['filter_student'] : null;
// statut select (utilisé par la vue pour garder la sélection)
$filterStatut = isset($_GET['filter_statut']) && $_GET['filter_statut'] !== '' ? strtoupper((string)$_GET['filter_statut']) : '';

// Pagination
$limits = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$page = max(1, $page);
$offset = ($page - 1) * $limits;

// Retrieve justificatifs in EN ATTENTE state (1 ligne = 1 justificatif)
try {
    $justificatifs = $justData->listJustificatifsForRPByEtats(['VALIDEE','RETOURNEE', 'REFUSEE']);
    // Regroupement: si le projet a créé 1 justificatif par absence, on fusionne ceux qui couvrent les mêmes absences
    $justificatifs = $justData->groupJustificatifsBySameAbsences($justificatifs);
} catch (Throwable $e) {
    $justificatifs = [];
    $errorMsg = $e->getMessage();
}

// Champ stable pour la vue: id de justificatif à utiliser pour ouvrir Details.php
foreach ($justificatifs as $i => $j) {
    $jid = (int)($j['id_justificatif'] ?? 0);
    if (!empty($j['justificatif_ids']) && is_array($j['justificatif_ids'])) {
        $jid = (int)($j['justificatif_ids'][0] ?? $jid);
    }
    $justificatifs[$i]['jid_for_details'] = $jid;
}

// filtres côté contrôleur (date/etudiant/statut)
$justificatifs = array_values(array_filter($justificatifs, function($j) use ($filterDate, $filterStudent, $filterStatut) {
    if ($filterStudent !== null) {
        if ((int)($j['id_etudiant'] ?? 0) !== (int)$filterStudent) return false;
    }
    if ($filterDate) {
        $db = $j['date_debut'] ?? null;
        if (!$db) return false;
        $d = date('Y-m-d', strtotime($db));
        if ($d !== $filterDate) return false;
    }
    if ($filterStatut !== '') {
        $etat = strtoupper((string)($j['etat'] ?? ''));
        if ($etat !== $filterStatut) return false;
    }
    return true;
}));

// Pagination
$totalJust = count($justificatifs);
$totalPages = max(1, (int)ceil($totalJust / $limits));
if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $limits;
}
$displayPage = array_slice($justificatifs, $offset, $limits);

// debug dump: affiche le contenu envoyé à la vue en JSON si on ajoute ?dump=1
if (isset($_GET['dump']) && (int)$_GET['dump'] === 1) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_values($displayPage), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit();
}

// compat vue
$absences = $displayPage;
$hasJustif = [];
foreach ($displayPage as $entry) {
    $jid = (int)($entry['jid_for_details'] ?? $entry['id_justificatif'] ?? 0);
    if ($jid > 0) $hasJustif[$jid] = ((int)($entry['nb_fichiers'] ?? 0)) > 0;
}

// helper to build pagination URLs used by the view
function buildPageUrl($page, $filterDate = null, $filterStatut = null, $filterStudent = null) {
    $base = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $params = [
        'route' => 'rep/HistoRP',
        'page' => $page,
    ];
    if ($filterDate) $params['filter_date'] = $filterDate;
    if ($filterStatut) $params['filter_statut'] = $filterStatut;
    if ($filterStudent !== null && $filterStudent !== '') $params['filter_student'] = $filterStudent;
    return $base . '?' . http_build_query($params);
}

require __DIR__ . '/../View/php/historiqueRP.php';
?>