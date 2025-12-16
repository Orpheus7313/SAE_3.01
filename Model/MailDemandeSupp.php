<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/userData.php';
require_once __DIR__ . '/Justificatif.php';
require_once __DIR__ . '/AbsencesData.php';

/**
 * Classe pour envoyer une demande d'informations supplémentaires
 * (par e-mail) à l'étudiant au sujet d'un justificatif.
 *
 * @package Model
 */
class MailDemandeSupp
{
    /** @var PDO Connexion PDO */
    private $pdo;
    /** @var int Identifiant de l'utilisateur destinataire */
    private $userId;
    /** @var string Nom de l'étudiant */
    private $nom;
    /** @var string Prénom de l'étudiant */
    private $prenom;
    /** @var \Model\Justificatif Justificatif lié */
    private $justificatif;
    /** @var string Date début */
    private $date_debut;
    /** @var string Date fin */
    private $date_fin;
    /** @var string Motif */
    private $motif;
    /** @var string Commentaire du responsable */
    private $com_resp;
    /** @var string Destinataire */
    private $to;
    /** @var string Sujet */
    private $subject;
    /** @var array En-têtes */
    private $headers;

    /**
     * Constructeur.
     *
     * @param PDO $pdo
     * @param int $userId
     * @param \Model\Justificatif $justificatif
     * @param string $commentaire
     * @throws Exception Si la connexion PDO est nulle.
     */
    public function __construct($pdo, int $userId, \Model\Justificatif $justificatif, string $commentaire)
    {

        // debug connexion bdd
        if ($pdo === null) {
            throw new Exception("PDO connection is null");
        }

        $this->pdo = $pdo;
        $this->userId = $userId;
        $this->justificatif = $justificatif;
        $this->com_resp = $commentaire;

        $this->nom = '';
        $this->prenom = '';
        $this->date_debut = '';
        $this->date_fin = '';

        $this->motif = $justificatif->getMotif() ?? '';
        $startRaw = $justificatif->getDateDebut() ?? '';
        $endRaw   = $justificatif->getDateFin() ?? '';

        $absencesData = new AbsencesData($this->pdo);
        $absenceDetails = $absencesData->getAbsenceDetailsById($justificatif->getIdAbsence());

        if ($absenceDetails && is_array($absenceDetails)) {
            $this->nom = $absenceDetails['nom_etudiant'] ?? $absenceDetails['nom'] ?? $this->nom;
            $this->prenom = $absenceDetails['prenom_etudiant'] ?? $absenceDetails['prenom'] ?? $this->prenom;
        }
        $this->to = 'erin.cousin@uphf.fr';
//        $this->to= $etudiant ? $etudiant->getEmail():'eleve@example.com';
        $this->subject = "Demande d'informations supplémentaires pour le justificatif d'absence";
        $this->headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: noreply@uphf.fr',
        ];
    }

    /**
     * Format HTML du message à envoyer.
     * @return string
     */
    private function formatMessage()
    {
        return '
         <html>
         <meta charset="UTF-8">
          <head>
           <title>Demande supplémentaire</title>
          </head>
          <body>
           <h3>Le responsable pédagogique demande plus d\'information à propos de votre absence </h3>
           <span> <strong> Nom de l\'étudiant : </strong> ' . htmlspecialchars($this->nom) . ' </span><br>
           <span> <strong> Prénom de l\'étudiant : </strong> ' . htmlspecialchars($this->prenom) . ' </span><br>
           <span> <strong> Motif : </strong> ' . htmlspecialchars($this->motif) . ' </span><br>
           <span> <strong> Date de début : </strong> ' . htmlspecialchars($this->date_debut) . ' </span><br>
           <span> <strong> Date de fin : </strong> ' . htmlspecialchars($this->date_fin) . ' </span><br>
           <span> <strong> Commentaire du responsable pédagogique : </strong> ' . htmlspecialchars($this->com_resp) . ' </span><br>
           
           <hr>
           <div style="text-align:center;color:#888;margin-top:20px;">
            <span>Université Polytechnique Hauts-de-France</span><br>
            <span>Cet e-mail a été généré automatiquement par l\'Université Polytechnique Hauts-de-France.</span>
            <img src="cid:uphflogo" alt="UPHF" style="width:120px;">
           </div>
           
          </body>
         </html>
        ';
    }

    /**
     * Envoie l'e-mail via PHPMailer.
     * @return bool True si envoyé, false sinon.
     */
    public function send(): bool
    {
        // Configuration de PHP Mailer
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Debugoutput = 'html';

            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'u7456313258@gmail.com';
            $mail->Password = 'ndmdbeyupwyygrdc';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port = 465; // 465 pour SMTPS ou 587

            // Recipients
            $mail->setFrom('u7456313258@gmail.com', 'NoReply');
            $mail->addAddress($this->to);

            // Mail's content
            $mail->CharSet = 'UTF-8';
            $mail->isHTML(true);
            $mail->Subject = $this->subject;
            $mail->Body = $this->formatMessage();
            $mail->AltBody = "Demande supplémentaire";
            $mail->addEmbeddedImage(__DIR__ . '/../images/UPHF_logo.png', 'uphflogo');

            $mail->send();
            echo 'Mail envoyé !';
            return true;
        } catch (Exception $e) {
            error_log("Erreur PHPMailer : " . $mail->ErrorInfo);
            return false;
        }
    }
}
