<?php
include_once __DIR__ . '/../../Representation/utils/verify_connexion.php';
require_once __DIR__ . '/../../Representation/utils/csrf.php';
require_once __DIR__ . '/../../Representation/logger.php';
require_once __DIR__ . '/../../Model/Bdd.php';

$pdo = null;
try {
    $bdd = Bdd::getInstance();
    $pdo = $bdd->getConnection();
} catch (Throwable $e) {
    $pdo = null;
}

if ($pdo instanceof PDO) {
    logAction($pdo, 'Depot secretaire ', 'Depot CSV secretaire');
}

$uploadVtCsrfToken = csrf_token('upload_vt_form');
?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Portail Secrétaire</title>
        <link rel="stylesheet" href="/View/css/global.css">
        <link rel="stylesheet" href="/View/css/depotSec.css">
    </head>
    <body>

    <script src="/View/js/activePage.js"></script>

<?php include_once(__DIR__ . '/components/header.php') ?>

    <main class="main-content">
        <h1 class="page-title">Déposer les fichiers de VT</h1>

        <form id="uploadForm" method="POST" action="/upload-absences" enctype="multipart/form-data">
            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($uploadVtCsrfToken, ENT_QUOTES, 'UTF-8') ?>">

        <div class="file-upload-sec">
            <input type="file" id="file-upload-sec" name="file-upload-sec[]" style="display:none;" accept=".csv" multiple>
            <label for="file-upload-sec" class="btn-primary">Choisir les fichiers à déposer</label>

            <div id="file-list-sec" class="file-list-sec"></div>
        </div>

        <button type="submit" class="btn-primary">Envoyer les fichiers</button>
        </form>
    </main>

<!--    Pop-up de notification-->
    <div id="flash-popup" style="
    display:none;
    position: fixed;
    top: 20px;
    right : 20px;
    background: #4CAF50;
    color: white;
    padding: 15px 25px;
    border-radius: 5px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.3);
    z-index: 1000;
    "></div>

    <script src="/View/js/DataTransfer.js"></script>
    <script src="/View/js/popupVT.js"></script>

</body>
