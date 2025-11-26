<?php
global $bdd;
global $pdo;
session_start();
require_once __DIR__ . '/../../Model/Bdd.php';
require_once __DIR__ . '/../../Model/Mail.php';
require_once __DIR__ . '/../../Model/JustificatifData.php';
require_once __DIR__ . '/../../Model/AbsencesData.php';
include_once(__DIR__ . '/utils/verify_connexion.php');

$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

if (!isset($_SESSION['user_id'])) {
    die('Utilisateur non connecté.');
}

function template_demande_supplementaire($nom, $prenom, $motif, $date_debut, $date_fin, $com_resp) {
    return '
        <html>
         <head>
          <meta charset="UTF-8">
          <title>Demande d\'informations supplémentaires</title>
         </head>
         <body>
          <h3>Le responsable pédagogique demande plus d\'information à propos de votre absence </h3>
          <span> <strong> Nom : </strong> ' . htmlspecialchars($nom) . ' </span><br>
          <span> <strong> Prénom : </strong> ' . htmlspecialchars($prenom) . ' </span><br>
          <span> <strong> Motif : </strong> ' . htmlspecialchars($motif) . ' </span><br>
          <span> <strong> Date de début : </strong> ' . htmlspecialchars($date_debut) . ' </span><br>
          <span> <strong> Date de fin : </strong> ' . htmlspecialchars($date_fin) . ' </span><br>
          <span> <strong> Commentaire du responsable pédagogique : </strong> ' . htmlspecialchars($com_resp) . ' </span><br>

          <hr>
          <div style="text-align:center;color:#888;margin-top:20px;">
           <span>Université Polytechnique Hauts-de-France</span><br>
           <span>Cet e-mail a été généré automatiquement par l\'Université Polytechnique Hauts-de-France.</span>
           <img src="cid:uphf_logo" alt="UPHF" style="width:120px;">
          </div>

         </body>
        </html>
       ';
}

$referer = $_SERVER['HTTP_REFERER'] ?? 'historiqueRP.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['commentaire_infos'])) {

    $idAbsence = isset($_POST['idAbsence']) ? (int)$_POST['idAbsence'] : 0;
    $commentaire = trim($_POST['commentaire_infos']);

    $justData = new JustificatifData($pdo);
    $justificatif = $justData->getJustificatifsByAbsence($idAbsence)[0] ?? null;

    if ($justificatif){
        $absence = new AbsencesData($pdo);
        $absenceDetails = $absence->getAbsenceDetailsById($idAbsence) ?? [];

        $nom = $absenceDetails['nom_etudiant'] ?? $absenceDetails['nom'] ?? '';
        $prenom = $absenceDetails['prenom'] ?? $absenceDetails['prenom_etudiant'] ?? '';
        $motif = $justificatif->getMotif() ?? '';
        $date_debut = $justificatif->getDateDebut() ?? '';
        $date_fin = $justificatif->getDateFin() ?? '';

        $htmlMessage = template_demande_supplementaire($nom, $prenom, $motif, $date_debut, $date_fin, $commentaire);

        $logoPath = __DIR__ . '/../../images/UPHF_logo.png';
        if (!file_exists($logoPath)) {
            die("Logo introuvable : " . $logoPath);
        }

        $mail = (new Mail())
            ->to('erin.cousin@uphf.fr')
            ->subject("Demande d'informations supplémentaires pour le justificatif d'absence")
            ->body($htmlMessage) ;

        if (file_exists($logoPath)){
            $mail->attachImage($logoPath, 'uphf_logo');
        }

        if ($mail->send()) {
            $_SESSION['flash_message'] = "Mail envoyé avec succès !";
        } else {
            $_SESSION['flash_message'] = "Erreur lors de l'envoi du mail.";
        }
    }

    else {
        $_SESSION['flash_message'] = "ID d'absence invalide.";
    }

    // Redirection vers la page précédente
    header("Location: " . $referer);
    exit();

} else {
    $_SESSION['flash_message'] = "Veuillez entrer un commentaire.";
    header("Location: " . $referer);
    exit();
}
