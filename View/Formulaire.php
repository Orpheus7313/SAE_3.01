<?php

use Model\Justificatif;

require '../Model/Justificatif.php';
require '../Model/Bdd.php';
require '../Representation/JustificatifPresenter.php';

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
    <link rel="stylesheet" href="../style.css">
</head>
<body>
<nav class="navbar">
    <img src="images/logo-uphf.png" alt="Logo UPHF" class="logo">
    <ul>
        <li >Accueil</li>
        <li class="active">Dépôt justificatif</li>
        <li>Historique absence</li>
        <li>Connexion</li>
    </ul>
</nav>

<main >
    <section class="reglement">
        <h1>Justificatif d'absence</h1>
        <form method="POST" action="" onsubmit="return validateForm()">
            <label> Nom : <input type="text" name="name" id="name">
            </label>
            <span style="color: red" id="nameError" class="error"></span><br>
            <br><br>
            <label> Prenom : <input type="text" name="Surname" id="surname">
                <span style="color: red" id="surnameError" class="error"></span>
            </label>
            <br><br>
            <label>Date de début :</label>
            <input type="date" id="date_debut" name="date_debut">
            <span></span>
            <br><br>
            <label>Date de fin :</label>
            <input type="date" id="date_Fin" name="date_Fin">
            <br><br>
            <br><br>

            <label>COMMENTAIRE :
                <textarea name="commentaire" rows="4" cols="50"></textarea>
            </label>
            <br><br>

            <label>PIÈCE JOINTE :
                <input type="file" name="fichier">
            </label>
            <br><br>
            <input type="submit" name="valider">

        </form>
    </section>
</main>

</body>
</html>
<style>
    body {
        font-family: Arial, sans-serif;
        background-color: #f4f6f8;
        margin: 0;
        padding: 20px;
    }

    h1 {
        text-align: center;
        color: #2c3e50;
    }

    form {
        max-width: 600px;
        margin: auto;
        background-color: #ffffff;
        padding: 30px;
        border-radius: 10px;
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
    }

    label {
        display: block;
        margin-bottom: 10px;
        color: #34495e;
        font-weight: bold;
    }

    input[type="text"],
    input[type="date"],
    select,
    textarea {
        width: 100%;
        padding: 10px;
        margin-top: 5px;
        border: 1px solid #ccc;
        border-radius: 5px;
        box-sizing: border-box;
    }

    input[type="file"] {
        margin-bottom: 20px;
    }

    input[type="submit"] {
        background-color: #3498db;
        color: white;
        border: none;
        padding: 12px 20px;
        border-radius: 5px;
        cursor: pointer;
        font-size: 16px;
    }

    input[type="submit"]:hover {
        background-color: #2980b9;
    }

    p {
        text-align: center;
        font-size: 16px;
    }
</style>
<script src="../Check.js"></script>

