<?php

use Model\Justificatif;

// Récupération des variables
$nom = $_POST['nom'] ?? '';
$prenom = $_POST['prenom'] ?? '';
$date_debut = $_POST['date_debut'] ?? '';
$date_fin = $_POST['date_fin'] ?? '';
$motif = $_POST['motif'] ?? '';
$commentaire = $_POST['commentaire'] ?? '';
$piecejustificative = $_POST['piecejustificative'] ?? '';

// Destinataire (voir comment recup l'adresse mail)
$to  = 'eleve@example.com';

// Sujet
$subject = "Enregistrement de l'absence confirmée";

// Message
// htmlspecialchars = sécurité dans le mail
$message = '
     <html>
      <head>
       <title>Justificatif d\'absence</title>
      </head>
      <body>
       <p>Voici un récapitulatif de votre justificatif d\'absence :</p>
       <p> Nom : ' . htmlspecialchars($nom) . ' </p><br>
       <p> Prénom : ' . htmlspecialchars($prenom) . ' </p><br>
       <p> Date de début : ' . htmlspecialchars($date_debut) . ' </p><br>
       <p> Date de fin : ' . htmlspecialchars($date_fin) . ' </p><br>
       <p> Motif : ' . htmlspecialchars($motif) . ' </p><br>
       <p> Commentaire : ' . htmlspecialchars($commentaire) . ' </p><br>
       <p> Pièce justificative : ' . htmlspecialchars($piecejustificative) . ' </p><br>
      </body>
     </html>
     ';

// Content-type (ne pas supprimé)
$headers[] = 'MIME-Version: 1.0';
$headers[] = 'Content-type: text/html; charset=iso-8859-1';

// Envoi du mail
mail($to, $subject, $message, implode("\r\n", $headers));
?>