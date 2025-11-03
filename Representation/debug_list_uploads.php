<?php
// Debug page: View/php/debug_list_uploads.php
// Usage: debug_list_uploads.php?idAbsence=123

require_once __DIR__ . '/../../Model/Bdd.php';
require_once __DIR__ . '/../../Model/JustificatifData.php';

$idAbsence = isset($_GET['idAbsence']) ? (int) $_GET['idAbsence'] : null;
if ($idAbsence === null) {
    header('Content-Type: text/plain; charset=utf-8');
    echo "Usage: ?idAbsence=<id>\n";
    exit;
}

$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();
$data = new \JustificatifData($pdo);

$justifs = $data->getJustificatifsByAbsence($idAbsence);

// Liste les enregistrements en base
$result = [
    'db' => [],
    'files_on_disk' => [],
];
foreach ($justifs as $j) {
    $result['db'][] = [
        'id' => $j->getIdJustificatif(),
        'id_absence' => $j->getIdAbsence(),
        'date_debut' => $j->getDateDebut(),
        'date_fin' => $j->getDateFin(),
        'motif' => $j->getMotif(),
        'commentaire' => $j->getCommentaire(),
        'nom_fichier' => $j->getNomFichier(),
        'chemin_fichier' => $j->getCheminFichier(),
    ];
}

// Liste les fichiers présents dans le dossier uploads/absence_<id>
$uploadsRoot = dirname(__DIR__, 1) . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR; // fix relative
// Correction: la racine du projet est deux niveaux au dessus de View/php
$projectRoot = dirname(__DIR__, 2);
$uploadsRoot = $projectRoot . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR;
$dir = $uploadsRoot . 'absence_' . $idAbsence . DIRECTORY_SEPARATOR;

if (is_dir($dir)) {
    $files = array_values(array_filter(scandir($dir), function($f) use ($dir) {
        return is_file($dir . $f) && $f !== '.' && $f !== '..';
    }));
    foreach ($files as $f) {
        $result['files_on_disk'][] = $dir . $f;
    }
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

