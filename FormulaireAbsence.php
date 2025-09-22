<!DOCTYPE html>
<?php
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $date_debut = $_POST["date_debut"];
    $date_fin = $_POST["date_Fin"];

    if ($date_debut && $date_fin) {
        $debut = strtotime($date_debut);
        $fin = strtotime($date_fin);

        if ($fin < $debut) {
            echo "<p style='color:red;'>Erreur : la date de fin ne peut pas être antérieure à la date de début.</p>";
        } else {
            echo "<p style='color:green;'>Formulaire soumis avec succès.</p>";
            // Ici tu peux continuer le traitement (enregistrement, envoi, etc.)
        }
    } else {
        echo "<p style='color:red;'>Veuillez remplir les deux dates.</p>";
    }
}
?>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Justificatif étudiant</title>
</head>
<body>

<h1> Justificatif d'absence </h1>
<form method="POST" action="" onsubmit="return verifierDates()">
    <label> Nom : <input type="text" name="nom">
    </label>
    <br><br>
    <label> Prenom : <input type="text" name="Surname">
    </label>
    <br><br>
    <label>Date de naissance :</label>
    <input type="date" id="date_naissance" name="date_naissance">
    <br><br>
    <label>Date de début :</label>
    <input type="date" id="date_debut" name="date_debut">
    <br><br>
    <label>Date de fin :</label>
    <input type="date" id="date_Fin" name="date_Fin">
    <br><br>
    <label>FORMATION :
        <select name="formation">
            <option value="Licence">Licence</option>
            <option value="Master">Master</option>
            <option value="Doctorat">Doctorat</option>
        </select>
    </label>
    <br><br>

    <label>MOTIF :
        <select name="motif">
            <option value="Maladie">Maladie</option>
            <option value="Rendez-vous">Rendez-vous</option>
            <option value="Autre">Autre</option>
        </select>
    </label>
    <br><br>

    <label>COMMENTAIRE :
        <textarea name="commentaire" rows="4" cols="50"></textarea>
    </label>
    <br><br>

    <label>PIÈCE JOINTE :
        <input type="file" name="fichier">
    </label>
    <br><br>

</form>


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
        box-shadow: 0 0 10px rgba(0,0,0,0.1);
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
        margin-bottom: 20px;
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