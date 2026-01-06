<?php
//Start Session and include necessary files
session_start();
require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/AbsencesData.php';
require_once __DIR__ . '/../Model/JustificatifData.php';
include_once __DIR__ . '/utils/verify_connexion.php';
//Get database connection
$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();
//Object instantiation
$absencesData = new AbsencesData($pdo);
$justData = new JustificatifData($pdo);
//redirect if idAbsence is not set
if (!isset($_POST['idAbsence'])) {
    header('Location: /Representation/HistoRP.php?error=missing_id');
    exit();
}

$idAbsence = (int)$_POST['idAbsence'];

// check if user is ENSEIGNANT_RESPONSABLE
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'ENSEIGNANT_RESPONSABLE') {
    header('Location: /Representation/HistoRP.php?error=forbidden');
    exit();
}

// Si le formulaire fournit un justificatif précis, ne traiter que les absences liées à CE justificatif
$postedJustifId = isset($_POST['justif_id']) ? (int)$_POST['justif_id'] : null;

// Récupérer tous les justificatifs liés à cette absence
$justificatifs = $justData->getJustificatifsByAbsence($idAbsence);

// Si aucun justificatif trouvé, on se rabat sur la validation d'une seule absence
$allToValidate = [];
if ($postedJustifId) {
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
        header('Location: /Representation/Details.php');
        exit();
    }
} elseif (empty($justificatifs)) {
    $allToValidate[] = $idAbsence;
} else {
    // Ancien comportement : valider toutes les absences couvertes par les justificatifs liés à cette absence
    foreach ($justificatifs as $j) {
        $jid = $j->getIdJustificatif();
        $rows = $justData->getAbsencesdataForJustificatif($jid);
        foreach ($rows as $r) {
            if (isset($r['id_absence'])) {
                $allToValidate[] = (int)$r['id_absence'];
            }
        }
    }
    $allToValidate = array_values(array_unique($allToValidate));
}

$okCount = 0;
$errors = [];
try {
    if (!$pdo->inTransaction()) {
        $pdo->beginTransaction();
    }
    foreach ($allToValidate as $aid) {
        $res = $absencesData->setAbsenceStatus($aid, 'VALIDATE');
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
        $justData->setEtatJustificatif($postedJustifId, 'VALIDATE');
     } else {
         // update all justificatifs directly linked to initial absence
         foreach ($justificatifs as $jj) {
             $jid = $jj->getIdJustificatif();
            $justData->setEtatJustificatif($jid, 'VALIDATE');
         }
     }

    $pdo->commit();
} catch (\Throwable $e) {
    try { $pdo->rollBack(); } catch (\Throwable $_) {}
    $_SESSION['flash_message'] = 'Erreur lors de la validation (transaction annulée): ' . $e->getMessage();
    $_SESSION['current_absence_id'] = $idAbsence;
    header('Location: /Representation/Details.php');
    exit();
}

if ($okCount > 0) {
    $_SESSION['flash_message'] = 'La validation a été effectuée avec succès.';
} else {
    $_SESSION['flash_message'] = 'Echec lors de la validation.';
}

// Persist the current absence id in session so Details.php can use it without needing it in the URL
$_SESSION['current_absence_id'] = $idAbsence;

//redirect to details page with status only
$redirect = '/Representation/Details.php?status=validated' . ($okCount > 0 ? '' : '&error=update_failed');
header('Location: /Representation/Details.php');
exit();
