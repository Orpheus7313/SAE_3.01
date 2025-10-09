<?php
global$username; session_start();
?><!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portail Étudiant</title>
    <link rel="stylesheet" href="../css/global.css">
    <style>
        .reglement-text ul li {
            padding: 6px 0; /* espace vertical entre chaque point */
        }
    </style>
</head>
<body>

<header class="header">
    <div class="logo-section">
        <img src="../../images/UPHF_logo.svg (1).png" width="100" alt="logo UPHF">
    </div>
    <nav class="nav-tabs">
        <a href="../php/accueil.php" class="nav-tab active">Accueil</a>
        <a href="../php/depot.php" class="nav-tab">Dépôt justificatif</a>
        <a href="../php/historique.php" class="nav-tab">Historique d'absence</a>
    </nav>
</header>

<main class="main-content">
    <h1 class="welcome-title">Bienvenue <?= $username ?> sur votre page d'accueil</h1>
    <section class="reglement-section">
        <h2 class="reglement-title">Rappel du règlement concernant l'assiduité et les absences :</h2>
        <div class="reglement-text">
            <p>
                Les étudiants inscrits à l’université s’engagent à être assidus à tous les enseignements.
                Toute absence doit être justifiée dès le retour de l’étudiant par la présentation, auprès du secrétariat pédagogique, d’un document justificatif écrit.
                Passé le délai de 5 jours ouvrés après le retour, aucune justification ne peut être acceptée et l’absence sera considérée de fait, comme non justifiée.
            </p>

            <p><strong>Sont considérés comme motifs valables d’absences les cas suivants :</strong></p>
            <ul>
                <li>Maladie ou maternité avec certificat médical original ;</li>
                <li>Décès du conjoint, d’un parent, d’un grand-parent, d’un frère ou d’une sœur, avec acte officiel ;</li>
                <li>Journée de préparation à la défense et à la citoyenneté sur présentation de la convocation ;</li>
                <li>Convocation aux épreuves du permis de conduire ;</li>
                <li>Obligations administratives avec convocation.</li>
            </ul>

            <p>
                L’appréciation de la validité des autres motifs d’absence relève de la seule compétence du président du jury.
            </p>

            <p><strong>Étudiants boursiers :</strong><br>
                L’université est tenue d’informer le CROUS en cas de défaut d’assiduité des étudiants boursiers (art D821-1 du code de l’éducation :
                si l’étudiant ne remplit pas les conditions générales de scolarité et d’assiduité auxquelles est subordonné son droit à bourse,
                il est tenu au reversement des sommes indûment perçues).
            </p>

            <p><strong>Dispense d’assiduité :</strong><br>
                Des dispenses d’assiduité peuvent être décidées au vu de la situation personnelle de l’étudiant, dans le cadre d’un contrat pédagogique.
                Il convient de se faire connaître de son directeur d’études afin de mettre en place des aménagements demandés (voir situation...).
            </p>

            <p><strong> Voir le règlement : </strong> <br>
            <a href="/SAE_3.01/RI_IUT.pdf" download>Télécharger le PDF</a>
            </p>

        </div>
    </section>
</main>

<footer class="footer">
    <div><a href="https://www.uphf.fr/contacts-uphf">Contacts</a></div>
    <div class="footer-copyright">Copyright © 2025 UPHF Maubeuge.</div>
</footer>
</body>
</html>