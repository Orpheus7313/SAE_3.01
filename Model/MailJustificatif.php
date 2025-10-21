<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require_once __DIR__ . '/../vendor/autoload.php';

class MailJustificatif {
    private $nom;
    private $prenom;
    private $date_debut;
    private $date_fin;
    private $motif;
    private $commentaire;
    private $to;
    private $subject;
    private $headers;

    public function __construct() {
        $this->nom = $_POST['nom'] ?? '';
        $this->prenom = $_POST['prenom'] ?? '';
        $this->date_debut = $_POST['date_debut'] ?? '';
        $this->date_fin = $_POST['date_fin'] ?? '';
        $this->motif = $_POST['motif'] ?? '';
        $this->commentaire = $_POST['commentaire'] ?? '';
        $this->to = 'erin.cousin@uphf.fr';//'eleve@example.com'; // Ici il faudra une requête sql je pense pour récup le mail avec les identifiants
        $this->subject = "Enregistrement de l'absence confirmée";
        $this->headers = [
                'MIME-Version: 1.0',
                'Content-type: text/html; charset=UTF-8',
                'From: noreply@tonsite.com',
                'Reply-To: noreply@tonsite.com'
        ];
    }

    private function formatMessage() {
        return '
         <html>
          <head>
           <title>Justificatif d\'absence</title>
          </head>
          <body>
           <p>Voici un récapitulatif de votre justificatif d\'absence :</p>
           <p>Nom : ' . htmlspecialchars($this->nom) . ' </p><br>
           <p>Prénom : ' . htmlspecialchars($this->prenom) . ' </p><br>
           <p>Date de début : ' . htmlspecialchars($this->date_debut) . ' </p><br>
           <p>Date de fin : ' . htmlspecialchars($this->date_fin) . ' </p><br>
           <p>Motif : ' . htmlspecialchars($this->motif) . ' </p><br>
           <p>Commentaire : ' . htmlspecialchars($this->commentaire) . ' </p><br>
          </body>
         </html>
        ';
    }

    public function send() {
        $mail = new PHPMailer(true);

        try {
            //Pour débug
            $mail->SMTPDebug = 2;
            $mail->Debugoutput = 'html';
            // debug

            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com'; // ton serveur SMTP
            $mail->SMTPAuth = true;
            $mail->Username = 'u7456313258@gmail.com'; // ton email
            $mail->Password = 'ndmdbeyupwyygrdc';      // ton mot de passe
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port = 465; // 465 pour SMTPS ou 587

            // Destinataires
            $mail->setFrom('u7456313258@gmail.com', 'NoReply');
            $mail->addAddress($this->to);

            // Contenu du mail
            $mail->isHTML(true);
            $mail->Subject = $this->subject;
            $mail->Body    = $this->formatMessage();

            $mail->send();
            echo 'Mail envoyé !';
            return true;
        } catch (Exception $e) {
            error_log("Erreur PHPMailer : " . $mail->ErrorInfo);
            return false;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mailer = new MailJustificatif();
    if ($mailer->send()) {
        echo "Mail envoyé avec succès!";
    } else {
        echo "Erreur lors de l'envoi du mail.";
    }
}
?>

<!--// Pour l'utiliser :-->
<!--if ($_SERVER['REQUEST_METHOD'] === 'POST') {-->
<!--$mailer = new MailJustificatif();-->
<!--if ($mailer->send()) {-->
<!--echo "Mail envoyé avec succès!";-->
<!--} else {-->
<!--echo "Erreur lors de l'envoi du mail.";-->
<!--}-->
<!--} else {-->
<!--echo "Formulaire non soumis.";-->
<!--}-->