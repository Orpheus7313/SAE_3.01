<?php

use Model\Justificatif;

require '../../Model/Justificatif.php';
require '../../Model/Bdd.php';
require '../../Representation/JustificatifPresenter.php';

$message = ''; // Initialisation

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $j = new Justificatif();
    $j->nom = $_POST["name"];
    $j->prenom = $_POST["Surname"];
    $j->date_debut = $_POST["date_debut"];
    $j->date_fin = $_POST["date_Fin"];
    $presenter = new JustificatifPresenter($j);
    $error = $presenter->messageValidation();
    $bdd = new Bdd();

} ?>

<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portail Étudiant</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<nav class="navbar">
    <img src="../../images/UPHF_logo.svg%20(1).png" alt="Logo UPHF" class="logo">
    <ul>
        <li><a href="accueil.php" class="btn">Accueil </a></li>
        <li class="active"><a class="btn">Dépôt justificatif</a></li>
        <li><a class="btn">Historique d'absence</a></li>
        <li><a class="btn">Connexion</a></li>
    </ul>
</nav>

<main class="container">
    <section class="form">
        <br>
        <form method="POST" action="" onsubmit="return validateForm()">
            <label> Nom : <input type="text" name="name" id="name">
            </label>
            <br>
            <span style="color: red" id="nameError" class="error"></span><br>
            <br><br>
            <label> Prenom : <input type="text" name="Surname" id="surname">
                <br>
                <span style="color: red" id="surnameError" class="error"></span>
            </label>
            <br><br>
            <label>Date de début :</label>
            <input type="date" id="date_debut" name="date_debut">
            <br>
            <span style="color: red" id="dateError" class="error"></span>
            <br><br>
            <label>Date de fin :</label>
            <input type="date" id="date_Fin" name="date_Fin">
            <br>
            <span style="color: red" id="dateError1" class="error"></span>
            <br><br>

            <label>COMMENTAIRE :
                <br><textarea name="commentaire" rows="4" cols="50"></textarea>
            </label>
            <br><br>

            <label>PIÈCE JOINTE :
                <br><input type="file" name="fichier">
            </label>
            <br><br>
            <input type="submit" name="valider">

        </form>
    </section>
</main>

</body>
</html>
<script src="../js/Check.js"></script>

