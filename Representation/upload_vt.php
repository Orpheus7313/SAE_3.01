<?php

//include_once __DIR__ . '/../View/php/utils/verify_connexion.php';
//require_once __DIR__ . '/../Model/Bdd.php';
include_once __DIR__ . '/utils/verify_connexion.php';
require_once __DIR__ . '/../Model/Bdd.php';

// Connexion à la base de données
$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

// Vérification de l'upload si les fichiers ont été uploadés
if (isset($_FILES['file-upload-sec']) && !empty($_FILES['file-upload-sec']['name'][0])) {
    $files = $_FILES['file-upload-sec'];
    $message = [];

    for ($i = 0; $i < count($files['name']); $i++) {
        $fileName = $files['name'][$i];
        $fileTmp = $files['tmp_name'][$i];

        // Vérifie que le fichier a été correctement uploadé
        if (!is_uploaded_file($fileTmp)) {
            $message[] = "Le fichier $fileName n'a pas été correctement uploadé.";
            continue;
        }

        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        // MIME
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $fileTmp);

        $allowedMimeTypes = ['text/csv', 'application/vnd.ms-excel', 'text/plain'];

        // Vérifier que le fichier est un CSV
        if ($fileExt === 'csv' && in_array($mime, $allowedMimeTypes)) {
            try {
                // Lire le fichier CSV et insérer les données dans la base de données
                $bdd->getVTData($fileTmp);
                $message[] = "Le fichier $fileName a été importé avec succès.";
            } catch (Exception $e) {
                $message[] = "Erreur lors de l'importation du fichier $fileName : " . $e->getMessage();
            }
        } else {
            $message[] = "Le fichier $fileName n'est pas un fichier CSV valide.";
        }
    }
    foreach ($message as $msg) {
        echo "<p>" . htmlspecialchars($msg) . "</p>";
    }

} else {
        echo "<p> Aucun fichier téléchargé. </p>";
}

?>