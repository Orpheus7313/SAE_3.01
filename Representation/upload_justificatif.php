<?php
// File: View/php/upload_justificatif.php

require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/JustificatifData.php';

// Dossier où seront stockés les fichiers uploadés
$uploadDir = __DIR__ . '../uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0775, true);
}

// Récupération et conversion des données du formulaire
$idAbsence = $_POST['idAbsence'] ?? null;
if ($idAbsence === null) {
    header('Location: ../View/php/depot.php');
    die();
}

$startTimestamp = isset($_POST['start-date']) ? date('Y-m-d H:i:s', strtotime($_POST['start-date'])) : null;
$endTimestamp = isset($_POST['end-date']) ? date('Y-m-d H:i:s', strtotime($_POST['end-date'])) : null;
$motif = isset($_POST['motif']) ? trim($_POST['motif']) : null;
$commentaire = isset($_POST['commentaire']) ? trim($_POST['commentaire']) : null;

// Vérification de la présence du fichier
if (!isset($_FILES['file-upload']) || $_FILES['file-upload']['error'] !== UPLOAD_ERR_OK) {
    header('Content-Type: text/plain; charset=utf-8');
    echo 'error: Aucun fichier reçu ou erreur d\'upload.';
    exit;
}

$fileTmpPath = $_FILES['file-upload']['tmp_name'];
$fileName = basename($_FILES['file-upload']['name']);
$fileSize = $_FILES['file-upload']['size'];
$fileType = $_FILES['file-upload']['type'];
$fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

// Types autorisés
$allowedTypes = [
    'application/pdf',
    'image/jpeg',
    'image/png',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
];
$allowedExts = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];
$maxSize = 2 * 1024 * 1024; // 2 Mo

if (!in_array($fileType, $allowedTypes) || !in_array($fileExt, $allowedExts)) {
    header('Content-Type: text/plain; charset=utf-8');
    echo 'error: Type de fichier non autorisé.';
    exit;
}
if ($fileSize > $maxSize) {
    header('Content-Type: text/plain; charset=utf-8');
    echo 'error: Fichier trop volumineux (max 5 Mo).';
    exit;
}

// Générer un nom unique et déplacer le fichier
$newFileName = uniqid('justif_', true) . 'php' . $fileExt;
$destPath = $uploadDir . $newFileName;

if (!move_uploaded_file($fileTmpPath, $destPath)) {
    header('Content-Type: text/plain; charset=utf-8');
    echo 'error: Erreur lors de l\'upload du fichier.';
    exit;
}

// Utilisation de JustificatifData pour insérer
try {
    $bdd = new \Bdd();
    $pdo = $bdd->getConnection();

    $data = new JustificatifData($pdo);
    $insertedId = $data->insertJustificatif($idAbsence, $startTimestamp, $endTimestamp, $motif, $commentaire, $newFileName, $destPath);

    header('Content-Type: text/plain; charset=utf-8');
    echo "success\nid: {$insertedId}\npath: {$destPath}";
} catch (Exception $e) {
    if (file_exists($destPath)) {
        @unlink($destPath);
    }
    header('Content-Type: text/plain; charset=utf-8');
    echo 'error: ' . $e->getMessage();
    exit;
}