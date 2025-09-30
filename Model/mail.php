<?php
// Destinataire (voir comment recup l'adresse mail)
$to  = 'eleve@example.com';

// Sujet
$subject = "Enregistrement de l'absence confirmée";

// Message
$message = '
     <html>
      <head>
       <title>Justificatif d\'absence</title>
      </head>
      <body>
       <p>Voici un récapitulatif de votre justificatif d\'absence : </p>
       <p> Nom : <?php echo $_POST['$nom']; ?> </p> </br>
       <p> Prénom : <?php echo $_POST['$prenom']; ?></p> </br>
       <p> Date de début : <?php echo $_POST['$date_debut']; ?></p> </br>
       <p> Date de fin : <?php echo $_POST['$date_fin']; ?></p> </br>
       <p> Motif : <?php echo $_POST['$motif']; ?></p> </br>
       <p> Commentaire : <?php echo $_POST['$commentaire']; ?></p> </br>
       <p> Pièce justificative : <?php echo $_POST['$piecejustificative']; ?></p> </br>
      </body>
     </html>
     ';

// Content-type (ne pas supprimé)
$headers[] = 'MIME-Version: 1.0';
$headers[] = 'Content-type: text/html; charset=iso-8859-1';

// Envoi du mail
mail($to, $subject, $message, implode("\r\n", $headers));
?>