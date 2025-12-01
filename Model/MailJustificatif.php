<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$autoloadPath = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoloadPath)) {
    require_once $autoloadPath;
} else {
    // Ne pas provoquer d'erreur fatale si composer n'a pas été installé
    error_log('Composer autoload not found: ' . $autoloadPath);
}
require_once __DIR__ . '/userData.php';

/**
 * Class MailJustificatif that manage sending Documentary proof mail with PHPMailer when we create a Documentary proof.
 */
class MailJustificatif {
    private $pdo;
    private $userId;
    private $nom;
    private $prenom;
    private $date_debut;
    private $date_fin;
    private $motif;
    private $commentaire;
    private $to;
    private $subject;
    private $headers;

    public function __construct($pdo, int $userId) {

        // debug connexion bdd
        if ($pdo === null) {
            throw new \Exception("PDO connection is null");
        }

        $this->pdo = $pdo;
        $this->userId = $userId;
        $userData = new UserData($this->pdo);
        $user = $userData->getUserById($userId);

        if ($user) {
            $this->nom = $user->getNom();
            $this->prenom = $user->getPrenom();
        }
        else {
            $this->nom = '';
            $this->prenom = '';
        }

        $starDateRaw = $_POST['start-date'] ?? '';
        $endDateRaw = $_POST['end-date'] ?? '';

        $this->date_debut = $starDateRaw ? (new DateTime($starDateRaw))->format('d/m/Y H:i') : '';
        $this->date_fin = $endDateRaw ? (new DateTime($endDateRaw))->format('d/m/Y H:i') : '';

//        $this->date_debut = $_POST['start-date'] ?? '';
//        $this->date_fin = $_POST['end-date'] ?? '';

        $this->motif = $_POST['motif'] ?? '';
        $this->commentaire = $_POST['commentaire'] ?? '';

        $this->to = 'erin.cousin@uphf.fr';//'eleve@example.com'; // Ici il faudra une requête sql je pense pour récup le mail avec les identifiants
        $this->subject = "Enregistrement de l'absence confirmée";
        $this->headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: noreply@uphf.fr',
        ];
    }

    private function formatMessage() {
        return '
         <html>
         <meta charset="UTF-8">
          <head>
           <title>Justificatif d\'absence</title>
          </head>
          <body>
           <h3>Voici un récapitulatif de votre justificatif d\'absence :</h3>
           <span> <strong> Nom : </strong> ' . htmlspecialchars($this->nom) . ' </span><br>
           <span> <strong> Prénom : </strong> ' . htmlspecialchars($this->prenom) . ' </span><br>
           <span> <strong> Date de début : </strong> ' . htmlspecialchars($this->date_debut) . ' </span><br>
           <span> <strong> Date de fin : </strong> ' . htmlspecialchars($this->date_fin) . ' </span><br>
           <span> <strong> Motif : </strong> ' . htmlspecialchars($this->motif) . ' </span><br>
           <span> <strong> Commentaire : </strong> ' . htmlspecialchars($this->commentaire) . ' </span><br>
           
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
        // Si PHPMailer n'est pas installé, on log et on ne tente pas d'envoyer
        if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
            error_log('PHPMailer class not found, skipping mail send.');
            return false;
        }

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
            $mail->AltBody = "Justificatif d'absence";
            $mail->addEmbeddedImage(__DIR__ . '/../images/UPHF_logo.png', 'uphflogo');

            $mail->send();
            echo 'Mail envoyé !';
            return true;
        } catch (\Exception $e) {
            error_log("Erreur PHPMailer : " . ($mail->ErrorInfo ?? $e->getMessage()));
            return false;
        }
    }
}
//if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
//    $mailer = new MailJustificatif($pdo, $_SESSION['user_id']);
//    $mailer->send();
//}

?>
