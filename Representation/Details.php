<?php
session_start();
require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/JustificatifData.php';
require_once __DIR__ . '/../Model/AbsencesData.php';
require_once __DIR__ . '/utils/token_utils.php';

include_once __DIR__ . '/utils/verify_connexion.php';

$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

// debug serveur sans sortie navigateur
error_log('Details.php role=' . ($_SESSION['role'] ?? ''));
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
        $redirect = '/details-justificatif' . ($qs ? ('?' . $qs) : '');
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
$linkedAbsences = [];

if ($justifId !== null && $justifId > 0) {
    $just = $justData->getJustificatifById($justifId);

    // Fallback: certains liens pointent vers un justificatif qui existe mais n'a pas d'absence/fichier,
    // ou vers un id plus valide dans un "groupe". Dans ce cas, on tente de récupérer au moins une absence liée.
    if ($just === null) {
        // essayer de retrouver une absence liée à ce justificatif
        try {
            $stmt = $pdo->prepare('SELECT id_absence FROM abs_justif WHERE id_justificatif = :jid LIMIT 1');
            $stmt->execute([':jid' => $justifId]);
            $aid = $stmt->fetchColumn();
            if ($aid) {
                $idAbsence = (int)$aid;
                $justificatifs = $justData->getJustificatifsByAbsence($idAbsence);
                if (!empty($justificatifs)) {
                    // prendre le premier justificatif existant
                    $justificatifs = [$justificatifs[0]];
                    $justifId = (int)$justificatifs[0]->getIdJustificatif();
                    $just = $justificatifs[0];
                }
            }
        } catch (Throwable $e) {
            // noop; on gérera plus bas
        }
    }

    if ($just !== null) {
        $justificatifs = [$just];
        $idAbsence = $just->getIdAbsence() ?? $idAbsence;

        if (isset($_SESSION['role']) && $_SESSION['role'] === 'ENSEIGNANT_RESPONSABLE' && $idAbsence > 0) {
            $absenceDetails = $absencesData->getAbsenceDetailsById((int)$idAbsence);
        }

        $linkedAbsences = $justData->getAbsencesdataForJustificatif((int)$justifId);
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

// Sécurité: un étudiant ne peut consulter que ses propres absences/justificatifs.
if (($_SESSION['role'] ?? '') === 'ETUDIANT') {
    $currentUserId = (int)($_SESSION['user_id'] ?? 0);
    $isOwner = false;

    if ($currentUserId > 0 && $idAbsence > 0) {
        $ownerId = $absencesData->getStudentIdByAbsenceId($idAbsence);
        $isOwner = ($ownerId !== null && (int)$ownerId === $currentUserId);
    }

    if (!$isOwner && !empty($linkedAbsences)) {
        foreach ($linkedAbsences as $linked) {
            $linkedId = (int)($linked['id_absence'] ?? 0);
            if ($linkedId <= 0) {
                continue;
            }
            $ownerId = $absencesData->getStudentIdByAbsenceId($linkedId);
            if ($ownerId !== null && (int)$ownerId === $currentUserId) {
                $isOwner = true;
                break;
            }
        }
    }

    if (!$isOwner) {
        http_response_code(403);
        exit('403 Forbidden');
    }
}

// si pas de justificatif et pas d'absence, redirection propre
if (($idAbsence <= 0) && empty($justificatifs)) {
    $redirect = (isset($_SESSION['role']) && $_SESSION['role'] === 'ENSEIGNANT_RESPONSABLE') ? '/historique-decisions' : '/historique';
    header('Location: ' . $redirect . '?error=not_found');
    exit();
}

$mode = isset($_GET['mode']) ? (string)$_GET['mode'] : null;
$isReadOnly = ($mode === 'history');

$target = (isset($_SESSION['role']) && $_SESSION['role'] === 'ENSEIGNANT_RESPONSABLE')
    ? '/historique-decisions'
    : '/historique';

require( __DIR__ . '/../View/php/justificatif_details.php');

?>
