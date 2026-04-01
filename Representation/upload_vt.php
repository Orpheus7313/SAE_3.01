<?php

declare(strict_types=1);

// Bloque les affichage php
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

ob_start();

include_once __DIR__ . '/utils/verify_connexion.php';
require_once __DIR__ . '/../Model/Bdd.php';

// Initialisation de la réponse JSON pour le popup
$response = [
    'success' => false,
    'messages' => []
];

// Vérification CSRF
if (
    !isset($_POST['_csrf_token'], $_SESSION['csrf_token']) ||
    !hash_equals((string)$_SESSION['csrf_token'], (string)$_POST['_csrf_token'])
) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'messages' => ['Jeton CSRF invalide.']
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Connexion à la base de données
$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

// Vérification de l'upload si les fichiers ont été uploadés
if (isset($_FILES['file-upload-sec']) && !empty($_FILES['file-upload-sec']['name'][0])) {
    $files = $_FILES['file-upload-sec'];

    for ($i = 0; $i < count($files['name']); $i++) {
        $fileName = $files['name'][$i];
        $fileTmp = $files['tmp_name'][$i];

        // Vérifie que le fichier a été correctement uploadé
        if (!is_uploaded_file($fileTmp)) {
            $response['messages'][] = "Le fichier $fileName n'a pas été correctement uploadé.";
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

                $response['messages'][] = "Le fichier $fileName a été importé avec succès.";
                $response['success'] = true;
            } catch (Exception $e) {
                $response['messages'][] = "Erreur lors de l'importation du fichier $fileName : " . $e->getMessage();
            }
        } else {
            $response['messages'][] = "Le fichier $fileName n'est pas un fichier CSV valide.";
        }
    }
} else {
    $response['messages'][] = "Aucun fichier téléchargé.";
}

ob_clean();

header('Content-Type: application/json; charset=utf-8');
echo json_encode($response, JSON_UNESCAPED_UNICODE);
exit;
?>