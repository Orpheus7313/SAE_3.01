<?php
//Start Session and include necessary files
require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/AbsencesData.php';
require_once __DIR__ . '/../Model/JustificatifData.php';
require_once __DIR__ . '/../Model/Mail.php';
require_once __DIR__ . '/utils/csrf.php';
include_once __DIR__ . '/utils/verify_connexion.php';
//Get database connection
$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();
//Object instantiation
$absencesData = new AbsencesData($pdo);
$justData = new JustificatifData($pdo);
//redirect if idAbsence is not set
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

if (!csrf_validate(csrf_post_token(), 'valider_absence_form')) {
    $_SESSION['flash_message'] = 'Requete invalide (CSRF).';
    $_SESSION['current_absence_id'] = $idAbsence;
    header('Location: /details-justificatif');
    exit();
}

// Helper pour état final
function isFinalEtat(?string $etat): bool {
    $e = strtoupper((string)($etat ?? ''));
    // Considérer RETOURNEE (à revoir) comme état final également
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

// Si aucun justificatif trouvé, on se rabat sur la validation d'une seule absence
$allToValidate = [];
if ($postedJustifId) {
    $justObj = $justData->getJustificatifById($postedJustifId);
    if ($justObj !== null && isFinalEtat($justObj->getEtat())) {
        $_SESSION['flash_message'] = "Impossible de valider : le justificatif est déjà " . translateStatus($justObj->getEtat());
        $_SESSION['current_absence_id'] = $idAbsence;
        header('Location: /details-justificatif');
        exit();
    }

    $rows = $justData->getAbsencesdataForJustificatif($postedJustifId);
    foreach ($rows as $r) {
        if (isset($r['id_absence'])) {
            $allToValidate[] = (int)$r['id_absence'];
        }
    }
    $allToValidate = array_values(array_unique($allToValidate));

    // Si aucune absence n'est trouvée, on refuse de valider (évite de valider une absence hors justificatif)
    if (empty($allToValidate)) {
        $_SESSION['flash_message'] = "Impossible de valider : aucune absence liée à ce justificatif.";
        $_SESSION['current_absence_id'] = $idAbsence;
        header('Location: /details-justificatif');
        exit();
    }
} elseif (empty($justificatifs)) {
    $allToValidate[] = $idAbsence;
} else {
    // Nouveau comportement : ne valider que les absences des justificatifs non-final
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
    $allToValidate = $collected;
}

$okCount = 0;
$errors = [];
try {
    if (!$pdo->inTransaction()) {
        $pdo->beginTransaction();
    }
    foreach ($allToValidate as $aid) {
        // Ne pas modifier une absence qui est déjà dans un état final
        $det = $absencesData->getAbsenceDetailsById($aid);
        if ($det !== null && isFinalEtat($det['statut_absence'] ?? null)) {
            // marquer comme erreur sans écraser
            $errors[] = $aid;
            continue;
        }

        $res = $absencesData->setAbsenceStatus($aid, 'VALIDEE');
        if ($res) {
            $okCount++;
        } else {
            $errors[] = $aid;
        }
    }

    // Update justificatif state(s) if possible
    // If a specific justificatif id was provided (from the form), update it; otherwise update all justificatifs linked to the original idAbsence.
    $postedJustifId = isset($_POST['justif_id']) ? (int)$_POST['justif_id'] : null;
     if ($postedJustifId) {
        $okJust = $justData->setEtatJustificatif($postedJustifId, 'VALIDEE');
        if (!$okJust) {
            throw new \RuntimeException('Le justificatif ciblé est déjà finalisé ou n\'a pas pu être modifié.');
        }
     } else {
         // update all justificatifs directly linked to initial absence, but skip those already final
         foreach ($justificatifs as $jj) {
             $jid = $jj->getIdJustificatif();
             if (isFinalEtat($jj->getEtat())) continue;
             $okJust = $justData->setEtatJustificatif($jid, 'VALIDEE');
             if (!$okJust) {
                 throw new \RuntimeException('Un justificatif lié est déjà finalisé ou n\'a pas pu être modifié.');
             }
         }
     }

    $pdo->commit();
} catch (\Throwable $e) {
    try { $pdo->rollBack(); } catch (\Throwable $_) {}
    $_SESSION['flash_message'] = 'Erreur lors de la validation (transaction annulée): ' . $e->getMessage();
    $_SESSION['current_absence_id'] = $idAbsence;
    header('Location: /details-justificatif');
    exit();
}

// send email for additional information request to the student
$MailValide = new Mail($pdo);
$success = $MailValide->envoyerValidation($idAbsence, $commentaire);

if ($okCount > 0) {
    $_SESSION['flash_message'] = 'La validation a été effectuée avec succès.';
} else {
    $_SESSION['flash_message'] = 'Echec lors de la validation.';
}

// Persist the current absence id in session so Details.php can use it without needing it in the URL
$_SESSION['current_absence_id'] = $idAbsence;

// redirect to details page
header('Location: /details-justificatif');
exit();
