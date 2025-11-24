<?php
session_start();

include_once __DIR__ . '/utils/verify_connexion.php';
?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Portail Secrétaire</title>
        <link rel="stylesheet" href="../css/global.css">
    </head>
    <body>

    <script src="../js/activePage.js"></script>

<?php include_once(__DIR__ . '/components/header.php') ?>

    <main class="main-content">
        <h1 class="page-title">Déposer le fichier de VT</h1>

        <div class="file-upload-sec">
            <input type="file" id="file-upload-sec" name="file-upload-sec[]" style="display:none;" accept=".csv" multiple>
            <label for="file-upload-sec" class="btn-primary">Choisir les fichiers à déposer</label>
            <div id="file-list-sec" class="file-list-sec"></div>
        </div>



</body>
