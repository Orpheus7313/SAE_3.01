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

    private function formatMessage(): string {
        return "
        <html>
            <body>
                <h3>Récapitulatif de votre justificatif d'absence</h3>
                <p><strong>Nom :</strong> " . htmlspecialchars($this->nom) . "</p>
                <p><strong>Prénom :</strong> " . htmlspecialchars($this->prenom) . "</p>
                <p><strong>Date de début :</strong> " . htmlspecialchars($this->date_debut) . "</p>
                <p><strong>Date de fin :</strong> " . htmlspecialchars($this->date_fin) . "</p>
                <p><strong>Motif :</strong> " . htmlspecialchars($this->motif) . "</p>
                <p><strong>Commentaire :</strong> " . htmlspecialchars($this->commentaire) . "</p>
            </body>
        </html>
    ";
    }


    public function send() {
        $mail = new PHPMailer(true);

        try {
            // debug
            $mail->SMTPDebug = 2; //Changer pour 0 quand terminé pour dégager le débugage
            $mail->Debugoutput = 'html';
            // debug

            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'u7456313258@gmail.com';
            $mail->Password = 'ndmdbeyupwyygrdc';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port = 465;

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