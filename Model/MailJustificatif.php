<?php

class MailJustificatif {
    private $nom;
    private $prenom;
    private $date_debut;
    private $date_fin;
    private $motif;
    private $commentaire;
    private $piecejustificative;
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
        $this->piecejustificative = $_POST['piecejustificative'] ?? '';
        $this->to = 'eleve@example.com'; // Ici il faudra une requête sql je pense pour récup le mail avec les identifiants
        $this->subject = "Enregistrement de l'absence confirmée";
        $this->headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=iso-8859-1'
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
           <p>Pièce justificative : ' . htmlspecialchars($this->piecejustificative) . ' </p><br>
          </body>
         </html>
        ';
    }

    public function send() {
        return mail(
            $this->to,
            $this->subject,
            $this->formatMessage(),
            implode("\r\n", $this->headers)
        );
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