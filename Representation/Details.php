<?php
session_start();
require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/JustificatifData.php';
require_once __DIR__ . '/../Model/AbsencesData.php';
require_once __DIR__ . '/utils/token_utils.php';

include_once __DIR__ . '/utils/verify_connexion.php';

$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

$absencesData = new AbsencesData($pdo);

// If a GET request contains 'id', persist it in session and redirect to same page without the 'id' parameter.
// This removes the id from the browser address bar while keeping the selected absence in session.
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    $idFromGet = (int)$_GET['id'];
    if ($idFromGet > 0) {
        $_SESSION['current_absence_id'] = $idFromGet;
        // rebuild query string without 'id'
        $params = $_GET;
        unset($params['id']);
        $qs = http_build_query($params);
        $redirect = '/Representation/Details.php' . ($qs ? ('?' . $qs) : '');
        header('Location: ' . $redirect, true, 303);
        exit();
    }
}

$rawId = null;
$rawJustifId = null;
if (isset($_GET['id'])) {
    $rawId = $_GET['id'];
} elseif (isset($_GET['id_absence'])) {
    $rawId = $_GET['id_absence'];
} elseif (isset($_POST['id'])) {
    $rawId = $_POST['id'];
} elseif (isset($_POST['id_absence'])) {
    $rawId = $_POST['id_absence'];
}

// Use session fallback if no id provided
if (empty($rawId) && isset($_SESSION['current_absence_id']) && (int)$_SESSION['current_absence_id'] > 0) {
    $rawId = $_SESSION['current_absence_id'];
}

// Support for justif_id to show a specific justificatif directly
if (isset($_GET['token'])) {
    $token = $_GET['token'];
    $resolved = validate_justif_token($token);
    if ($resolved !== false) {
        $rawJustifId = $resolved;
    } else {
        // invalid token: optional fallback to numeric justif_id
        if (isset($_GET['justif_id'])) $rawJustifId = $_GET['justif_id'];
    }
} elseif (isset($_GET['justif_id'])) {
    $rawJustifId = $_GET['justif_id'];
} elseif (isset($_POST['justif_id'])) {
    $rawJustifId = $_POST['justif_id'];
}

$idAbsence = (int)$rawId;
$justifId = $rawJustifId !== null ? (int)$rawJustifId : null;

// If a justificatif id is provided, fetch that justificatif directly
$justData = new JustificatifData($pdo);
$justificatifs = [];
$absenceDetails = null;
$linkedAbsences = []; // liste des absences/cours liés au justificatif (si on affiche un justificatif)

if ($justifId !== null && $justifId > 0) {
    $just = $justData->getJustificatifById($justifId);
    if ($just !== null) {
        $justificatifs[] = $just;
        // try to set associated absence id for context
        $idAbsence = $just->getIdAbsence() ?? $idAbsence;
        // load absenceDetails if responsable
        if (isset($_SESSION['role']) && $_SESSION['role'] === 'ENSEIGNANT_RESPONSABLE') {
            $absenceDetails = $absencesData->getAbsenceDetailsById((int)$idAbsence);
        }
        // Récupérer la liste des absences / cours associés au justificatif
        $linkedAbsences = $justData->getAbsencesdataForJustificatif($justifId);
    }
} else {
    // if there is no id justificatif, we have to use it with id_absence
    if ($idAbsence > 0) {
        $justificatifs = $justData->getJustificatifsByAbsence($idAbsence);
        if (isset($_SESSION['role']) && $_SESSION['role'] === 'ENSEIGNANT_RESPONSABLE') {
            $absenceDetails = $absencesData->getAbsenceDetailsById($idAbsence);
        }

        // Pour l'affichage "Cours manqué" côté étudiant, on récupère les cours liés au justificatif.
        // Hypothèse métier: une absence a un seul justificatif (sinon on prend le premier).
        if (!empty($justificatifs)) {
            $first = $justificatifs[0];
            $firstJid = null;
            if (is_object($first) && method_exists($first, 'getIdJustificatif')) {
                $firstJid = (int)$first->getIdJustificatif();
            } elseif (is_array($first)) {
                $firstJid = (int)($first['id_justificatif'] ?? $first['id'] ?? 0);
            }
            if ($firstJid && $firstJid > 0) {
                $linkedAbsences = $justData->getAbsencesdataForJustificatif($firstJid);
            }
        }
    }
}

// if again there isn't any id valable redirect the person to another file
if (($idAbsence <= 0) && empty($justificatifs)) {
    // determine person's status in order to give him wich "rôles" her need for the historique
    $redirect = (isset($_SESSION['role']) && $_SESSION['role'] === 'ENSEIGNANT_RESPONSABLE') ? '/Representation/HistoRP.php' : '/Representation/HistoAbsence.php';
    header('Location: ' . $redirect . '?error=missing_id');
    exit();
}

// Determine where to return after viewing details: allow an 'origin' parameter from the link/form
$origin = null;
if (isset($_GET['origin'])) $origin = $_GET['origin'];
if (isset($_POST['origin'])) $origin = $_POST['origin'];

$target = (isset($_SESSION['role']) && $_SESSION['role'] === 'ENSEIGNANT_RESPONSABLE')
    ? '/Representation/HistoRP.php'
    : '/Representation/HistoAbsence.php';

// If the caller told us it came from the traiter page, return there instead
if ($origin === 'traiter' && isset($_SESSION['role']) && $_SESSION['role'] === 'ENSEIGNANT_RESPONSABLE') {
    $target = '/Representation/TraiterJustif.php';
}

require( __DIR__ . '/../View/php/justificatif_details.php');

?>