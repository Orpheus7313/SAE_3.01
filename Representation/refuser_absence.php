<?php
require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/AbsencesData.php';
require_once __DIR__ . '/../Model/JustificatifData.php';
require_once __DIR__ . '/../Model/Mail.php';
require_once __DIR__ . '/utils/csrf.php';

include_once __DIR__ . '/utils/verify_connexion.php';

$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

$absencesData = new AbsencesData($pdo);
$justData = new JustificatifData($pdo);

if (!isset($_POST['idAbsence'])) {
    header('Location: /historique-decisions?error=missing_id');
    exit();
}

$idAbsence = (int)$_POST['idAbsence'];
$commentaire = isset($_POST['commentaire_infos']) ? trim($_POST['commentaire_infos']) : null;

// check if user is ENSEIGNANT_RESPONSABLE
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'ENSEIGNANT_RESPONSABLE') {
    header('Location: /historique-decisions?error=forbidden');
    exit();
}

if (!csrf_validate(csrf_post_token(), 'refuser_absence_form')) {
    $_SESSION['flash_message'] = 'Requete invalide (CSRF).';
    $_SESSION['current_absence_id'] = $idAbsence;
    header('Location: /details-justificatif');
    exit();
}

// Helper pour état final
function isFinalEtat(?string $etat): bool {
    $e = strtoupper((string)($etat ?? ''));
    return in_array($e, ['VALIDEE', 'REFUSEE', 'RETOURNEE'], true);
}

// Empêcher le traitement si l'absence elle-même est déjà dans un état final
$absenceDetails = $absencesData->getAbsenceDetailsById($idAbsence);
if ($absenceDetails !== null && isFinalEtat($absenceDetails['statut_absence'] ?? null)) {
    $_SESSION['flash_message'] = 'Impossible de traiter : l\'absence est déjà ' . ($absenceDetails['statut_absence'] ?? 'finale') . '.';
    $_SESSION['current_absence_id'] = $idAbsence;
    header('Location: /details-justificatif');
    exit();
}

// Si le formulaire fournit un justificatif précis, ne traiter que les absences liées à CE justificatif
$postedJustifId = isset($_POST['justif_id']) ? (int)$_POST['justif_id'] : null;

// Récupérer tous les justificatifs liés à cette absence
$justificatifs = $justData->getJustificatifsByAbsence($idAbsence);

// Si aucun justificatif trouvé, on se rabat sur le refus d'une seule absence
$allToRefuse = [];
if ($postedJustifId) {
    $justObj = $justData->getJustificatifById($postedJustifId);
    if ($justObj !== null && isFinalEtat($justObj->getEtat())) {
        $_SESSION['flash_message'] = "Impossible de refuser : le justificatif est déjà " . translateStatus($justObj->getEtat());
        $_SESSION['current_absence_id'] = $idAbsence;
        header('Location: /details-justificatif');
        exit();
    }

    $rows = $justData->getAbsencesdataForJustificatif($postedJustifId);
    foreach ($rows as $r) {
        if (isset($r['id_absence'])) {
            $allToRefuse[] = (int)$r['id_absence'];
        }
    }
    $allToRefuse = array_values(array_unique($allToRefuse));

    if (empty($allToRefuse)) {
        $_SESSION['flash_message'] = "Impossible de refuser : aucune absence liée à ce justificatif.";
        $_SESSION['current_absence_id'] = $idAbsence;
        header('Location: /details-justificatif');
        exit();
    }
} elseif (empty($justificatifs)) {
    $allToRefuse[] = $idAbsence;
} else {
    // Nouveau comportement : ne refuser que les absences des justificatifs non-final
    $collected = [];
    foreach ($justificatifs as $j) {
        $jid = $j->getIdJustificatif();
        if (isFinalEtat($j->getEtat())) {
            // ignorer les justificatifs déjà finalisés
            continue;
        }
        $rows = $justData->getAbsencesdataForJustificatif($jid);
        foreach ($rows as $r) {
            if (isset($r['id_absence'])) {
                $collected[] = (int)$r['id_absence'];
            }
        }
    }
    $collected = array_values(array_unique($collected));
    if (empty($collected)) {
        $_SESSION['flash_message'] = 'Aucune absence traitable : tous les justificatifs sont déjà validés ou refusés.';
        $_SESSION['current_absence_id'] = $idAbsence;
        header('Location: /details-justificatif');
        exit();
    }
    $allToRefuse = $collected;
}

$okCount = 0;
$errors = [];
try {
    if (!$pdo->inTransaction()) {
        $pdo->beginTransaction();
    }

    foreach ($allToRefuse as $aid) {
        // Ne pas modifier une absence qui est déjà dans un état final
        $det = $absencesData->getAbsenceDetailsById($aid);
        if ($det !== null && isFinalEtat($det['statut_absence'] ?? null)) {
            $errors[] = $aid;
            continue;
        }

        $res = $absencesData->setAbsenceStatus($aid, 'REFUSEE');
        if ($res) {
            $okCount++;
        } else {
            $errors[] = $aid;
        }
    }

    // Update justificatif state(s)
    $postedJustifId = isset($_POST['justif_id']) ? (int)$_POST['justif_id'] : null;
    if ($postedJustifId) {
        $okJust = $justData->setEtatJustificatif($postedJustifId, 'REFUSEE');
        if (!$okJust) {
            throw new \RuntimeException('Le justificatif ciblé est déjà finalisé ou n\'a pas pu être modifié.');
        }
    } else {
        foreach ($justificatifs as $jj) {
            $jid = $jj->getIdJustificatif();
            if (isFinalEtat($jj->getEtat())) continue;
            $okJust = $justData->setEtatJustificatif($jid, 'REFUSEE');
            if (!$okJust) {
                throw new \RuntimeException('Un justificatif lié est déjà finalisé ou n\'a pas pu être modifié.');
            }
        }
    }

    $pdo->commit();
} catch (\Throwable $e) {
    try { $pdo->rollBack(); } catch (\Throwable $_) {}
    $_SESSION['flash_message'] = 'Erreur lors du refus (transaction annulée): ' . $e->getMessage();
    $_SESSION['current_absence_id'] = $idAbsence;
    header('Location: /details-justificatif');
    exit();
}

$mailRefus = new Mail($pdo);
$mailRefus->envoyerRefus($idAbsence, $commentaire);

if ($okCount > 0) {
    $_SESSION['flash_message'] = 'Le refus a été effectué avec succès.';
} else {
    $_SESSION['flash_message'] = 'Echec lors du refus.';
}
// Persist current absence id in session so Details.php can read it
$_SESSION['current_absence_id'] = $idAbsence;
// Redirect back to Details.php and rely on session / flash for message
header('Location: /details-justificatif');
exit();
