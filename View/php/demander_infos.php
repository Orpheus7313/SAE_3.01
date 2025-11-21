<?php
session_start();
require_once __DIR__ . '/../../Model/Bdd.php';
require_once __DIR__ . '/../../Model/MailDemandeSupp.php';
require_once __DIR__ . '/../../Model/JustificatifData.php';
require_once __DIR__ . '/../../Model/AbsencesData.php';
include_once(__DIR__ . '/utils/verify_connexion.php');

$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

if (!isset($_SESSION['user_id'])) {
    die('Utilisateur non connecté.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['commentaire_infos'])) {

    $idAbsence = (int)($_POST['idAbsence'] ?? 0);
    $commentaire = trim($_POST['commentaire_infos']);

    if ($idAbsence > 0) {
        $justData = new JustificatifData($pdo);
        $justificatif = $justData->getJustificatifsByAbsence($idAbsence)[0] ?? null;

        if ($justificatif) {
            $mailer = new MailDemandeSupp($pdo, $_SESSION['user_id'], $justificatif, $commentaire);

            if ($mailer->send()) {
                $_SESSION['flash_message'] = "Mail envoyé avec succès !";
            } else {
                $_SESSION['flash_message'] = "Erreur lors de l'envoi du mail.";
            }
        } else {
            $_SESSION['flash_message'] = "Justificatif introuvable.";
        }
    } else {
        $_SESSION['flash_message'] = "ID d'absence invalide.";
    }

    // Redirection vers la page précédente
    header("historiqueRP.php" . $_SERVER['HTTP_REFERER']);
    exit();

} else {
    $_SESSION['flash_message'] = "Veuillez entrer un commentaire.";
    header("Location: " . $_SERVER['HTTP_REFERER']);
    exit();
}
