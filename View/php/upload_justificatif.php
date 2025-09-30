<?php
// Dossier où seront stockés les fichiers uploadés
$uploadDir = '../../uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0775, true);
}

// Initialisation des variables
$startTimestamp = null;
$endTimestamp = null;
$motif = null;
$commentaire = null;
$filePath = null;

// Récupération et conversion des données du formulaire
if (isset($_POST['start-date'])) {
    $startTimestamp = strtotime($_POST['start-date']);
}
if (isset($_POST['end-date'])) {
    $endTimestamp = strtotime($_POST['end-date']);
}
if (isset($_POST['motif'])) {
    $motif = trim($_POST['motif']);
}
if (isset($_POST['commentaire'])) {
    $commentaire = trim($_POST['commentaire']);
}

// Vérification de la présence du fichier
if (isset($_FILES['file-upload']) && $_FILES['file-upload']['error'] === UPLOAD_ERR_OK) {
    $fileTmpPath = $_FILES['file-upload']['tmp_name'];
    $fileName = basename($_FILES['file-upload']['name']);
    $fileSize = $_FILES['file-upload']['size'];
    $fileType = $_FILES['file-upload']['type']; // Correction ici
    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

    // Types autorisés
    $allowedTypes = ['application/pdf', 'image/jpeg', 'image/png', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
    $allowedExts = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx']; // à modifier selon les besoins
    $maxSize = 5 * 1024 * 1024; // 5 Mo

    if (!in_array($fileType, $allowedTypes) || !in_array($fileExt, $allowedExts)) {
        header('Content-Type: application/json');
        echo json_encode(["error" => "Type de fichier non autorisé."]);
        exit;
    }
    if ($fileSize > $maxSize) {
        header('Content-Type: application/json');
        echo json_encode(["error" => "Fichier trop volumineux (max 5 Mo)."]);
        exit;
    }

    // Générer un nom unique pour éviter les collisions
    $newFileName = uniqid('justif_', true) . '.' . $fileExt;
    $destPath = $uploadDir . $newFileName;

    if (move_uploaded_file($fileTmpPath, $destPath)) {
        $filePath = $destPath;
    } else {
        header('Content-Type: application/json');
        echo json_encode(["error" => "Erreur lors de l'upload du fichier."]);
        exit;
    }
} else {
    header('Content-Type: application/json');
    echo json_encode(["error" => "Aucun fichier reçu ou erreur d'upload."]);
    exit;
}

// Préparation des données pour la BDD
$data = [
    'start_timestamp' => $startTimestamp,
    'end_timestamp' => $endTimestamp,
    'motif' => $motif,
    'commentaire' => $commentaire,
    'pdf_path' => $filePath
];

// Envoi des données au format JSON
header('Content-Type: application/json');
echo json_encode($data);
?>
