<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/userData.php';
require_once __DIR__ . '/Justificatif.php';

class MailDemandeSupp
{
    private $pdo;
    private $userId;
    private $nom;
    private $prenom;
    private $justificatif;
    private $date_debut;
    private $date_fin;
    private $motif;
    private $com_resp;
    private $to;
    private $subject;
    private $headers;

    public function __construct($pdo, int $userId, \Model\Justificatif $justificatif)
    {

        // debug connexion bdd
        if ($pdo === null) {
            throw new Exception("PDO connection is null");
        }

        $this->pdo = $pdo;
        $this->userId = $userId;
        $userData = new UserData($this->pdo);
        $user = $userData->getUserById($userId);

        if ($user) {
            $this->nom = $user->getNom();
            $this->prenom = $user->getPrenom();
        } else {
            $this->nom = '';
            $this->prenom = '';
        }

        $this->date_debut = $_POST['start-date'] ?? '';
        $this->date_fin = $_POST['end-date'] ?? '';
        $this->motif = $_POST['motif'] ?? '';
        $this->commentaire = $_POST['commentaire'] ?? '';

        $this->to = 'erin.cousin@uphf.fr';//'eleve@example.com'; // Ici il faudra une requête sql je pense pour récup le mail avec les identifiants
        $this->subject = "Demande d'informations supplémentaires pour le justificatif d'absence";
        $this->headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: noreply@uphf.fr',
        ];
    }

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
           <span> <strong> Absence concernée : </strong> ' . htmlspecialchars($this->justificatif) . ' </span><br>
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

            // Destinataires
            $mail->setFrom('u7456313258@gmail.com', 'NoReply');
            $mail->addAddress($this->to);

            // Contenu du mail
            $mail->CharSet = 'UTF-8';
            $mail->isHTML(true);
            $mail->Subject = $this->subject;
            $mail->Body = $this->formatMessage();
            $mail->AltBody = "Demande supplémentaire";
            $mail->addEmbeddedImage(__DIR__ . '/../images/UPHF_logo.svg (1).png', 'uphflogo');

            $mail->send();
            echo 'Mail envoyé !';
            return true;
        } catch (Exception $e) {
            error_log("Erreur PHPMailer : " . $mail->ErrorInfo);
            return false;
        }
    }
}
//if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
//    $mailer = new MailJustificatif($pdo, $_SESSION['user_id']);
//    $mailer->send();
//}


