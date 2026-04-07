<?php
// start the session and include necessary files
//if (session_status() === PHP_SESSION_NONE) {
//    session_start();
//}
require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/AbsencesData.php';
require_once __DIR__ . '/../Model/JustificatifData.php';
require_once __DIR__ . '/../Model/Mail.php';
require_once __DIR__ . '/utils/csrf.php';
// check if user is logged in
include_once __DIR__ . '/../Representation/utils/verify_connexion.php';
//get database connection
$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

$absencesData = new AbsencesData($pdo);
if (!isset($_POST['idAbsence'])) {
    header('Location: /historique-decisions?error=missing_id');
    exit();
}

$idAbsence = (int)$_POST['idAbsence'];
$commentaire = isset($_POST['commentaire_infos']) ? trim($_POST['commentaire_infos']) : null;

// check if user has the right role if not redirect to forbidden page.
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'ENSEIGNANT_RESPONSABLE') {
    header('Location: /historique-decisions?error=forbidden');
    exit();
}

if (!csrf_validate(csrf_post_token(), 'demander_infos_form')) {
    $_SESSION['flash_message'] = 'Requete invalide (CSRF).';
    $_SESSION['current_absence_id'] = $idAbsence;
    header('Location: /details-justificatif');
    exit();
}

// If a specific justificatif is targeted, ensure it's not final
$justData = new JustificatifData($pdo);
$postedJustifId = isset($_POST['justif_id']) ? (int)$_POST['justif_id'] : null;
function isFinalEtat(?string $etat): bool {
    $e = strtoupper((string)($etat ?? ''));
    return in_array($e, ['VALIDEE', 'REFUSEE'], true);
}
if ($postedJustifId) {
    $justObj = $justData->getJustificatifById($postedJustifId);
    if ($justObj !== null && isFinalEtat($justObj->getEtat())) {
        $_SESSION['flash_message'] = "Impossible de demander des informations : le justificatif est déjà " . translateStatus($justObj->getEtat());
        $_SESSION['current_absence_id'] = $idAbsence;
        header('Location: /details-justificatif');
        exit();
    }
}

// update absence status to RETOURNEE
$ok = $absencesData->setAbsenceStatus($idAbsence, 'RETOURNEE');

// send email for additional information request to the student
$MailInfoSupp = new Mail($pdo);
$success = $MailInfoSupp->envoyerDemandeInfos($idAbsence, $commentaire);

// Update justificatif state(s)
$postedJustifId = isset($_POST['justif_id']) ? (int)$_POST['justif_id'] : null;
if ($postedJustifId) {
    $okJust = $justData->setEtatJustificatif($postedJustifId, 'RETOURNEE');
    if (!$okJust) {
        $_SESSION['flash_message'] = "Impossible de demander des informations : le justificatif ciblé est déjà finalisé ou n\'a pas pu être modifié.";
        $_SESSION['current_absence_id'] = $idAbsence;
        header('Location: /details-justificatif');
        exit();
    }
} else {
    // update all justificatifs linked to this absence, but skip finals
    $justificatifs = $justData->getJustificatifsByAbsence($idAbsence);
    foreach ($justificatifs as $jj) {
        $jid = $jj->getIdJustificatif();
        if (isFinalEtat($jj->getEtat())) continue;
        $okJust = $justData->setEtatJustificatif($jid, 'RETOURNEE');
        if (!$okJust) {
            $_SESSION['flash_message'] = "Impossible de demander des informations : un justificatif lié est déjà finalisé ou n\'a pas pu être modifié.";
            $_SESSION['current_absence_id'] = $idAbsence;
            header('Location: /details-justificatif');
            exit();
        }
    }
}

// flash message based on the operation result
if ($ok && $success) {
    $_SESSION['flash_message'] = "La demande d'informations supplémentaires a été envoyée avec succès.";
} else {
    $_SESSION['flash_message'] ="Echec lors de la demande d'informations supplémentaires.";
}

// Persist current absence id for Details view
$_SESSION['current_absence_id'] = $idAbsence;

header('Location: /details-justificatif');
exit();
