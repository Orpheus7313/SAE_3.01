<?php

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = $_POST['nom'] ?? '';
    $prenom = $_POST['prenom'] ?? '';
    $date_debut = $_POST['start-date'] ?? '';
    $date_fin = $_POST['end-date'] ?? '';
    $motif = $_POST['motif'] ?? '';
    $commentaire = $_POST['commentaire'] ?? '';
    $piecejustificative = $_POST['piecejustificative'] ?? '';

    //$to = 'eleve@example.com';
    $to = 'erin.cousin@uphf.fr';
    $subject = "Enregistrement de l'absence confirmée";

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

    $headers[] = 'MIME-Version: 1.0';
    $headers[] = 'Content-type: text/html; charset=iso-8859-1';

    if (mail($to, $subject, $message, implode("\r\n", $headers))) {
        echo "Mail envoyé avec succès!";
    } else {
        echo "Erreur lors de l'envoi du mail.";
    }
} else {
    echo "Formulaire non soumis.";
}
?>