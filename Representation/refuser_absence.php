<?php
session_start();
require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/AbsencesData.php';
require_once __DIR__ . '/../Model/JustificatifData.php';

include_once __DIR__ . '/utils/verify_connexion.php';

$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

$absencesData = new AbsencesData($pdo);
$justData = new JustificatifData($pdo);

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

// Si aucun justificatif trouvé, on se rabat sur le refus d'une seule absence
$allToRefuse = [];
if ($postedJustifId) {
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
        header('Location: /Representation/Details.php');
        exit();
    }
} elseif (empty($justificatifs)) {
    $allToRefuse[] = $idAbsence;
} else {
    foreach ($justificatifs as $j) {
        $jid = $j->getIdJustificatif();
        $rows = $justData->getAbsencesdataForJustificatif($jid);
        foreach ($rows as $r) {
            if (isset($r['id_absence'])) {
                $allToRefuse[] = (int)$r['id_absence'];
            }
        }
    }
    $allToRefuse = array_values(array_unique($allToRefuse));
}

$okCount = 0;
$errors = [];
try {
    if (!$pdo->inTransaction()) {
        $pdo->beginTransaction();
    }

    foreach ($allToRefuse as $aid) {
        $res = $absencesData->setAbsenceStatus($aid, 'DECLINED');
        if ($res) {
            $okCount++;
        } else {
            $errors[] = $aid;
        }
    }

    // Update justificatif state(s)
    $postedJustifId = isset($_POST['justif_id']) ? (int)$_POST['justif_id'] : null;
    if ($postedJustifId) {
        $justData->setEtatJustificatif($postedJustifId, 'DECLINED');
    } else {
        foreach ($justificatifs as $jj) {
            $jid = $jj->getIdJustificatif();
            $justData->setEtatJustificatif($jid, 'DECLINED');
        }
    }

    $pdo->commit();
} catch (\Throwable $e) {
    try { $pdo->rollBack(); } catch (\Throwable $_) {}
    $_SESSION['flash_message'] = 'Erreur lors du refus (transaction annulée): ' . $e->getMessage();
    $_SESSION['current_absence_id'] = $idAbsence;
    header('Location: /Representation/Details.php');
    exit();
}

if ($okCount > 0) {
    $_SESSION['flash_message'] = 'Le refus a été effectué avec succès.';
} else {
    $_SESSION['flash_message'] = 'Echec lors du refus.';
}
// Persist current absence id in session so Details.php can read it
$_SESSION['current_absence_id'] = $idAbsence;
// Redirect back to Details.php and rely on session / flash for message
header('Location: /Representation/Details.php');
exit();
