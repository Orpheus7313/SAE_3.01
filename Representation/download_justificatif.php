<?php
// Téléchargement d'un ou plusieurs fichiers d'un justificatif.
// - Si 1 fichier: download direct
// - Si plusieurs: zip et download

//if (session_status() === PHP_SESSION_NONE) {
//    session_start();
//}

require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/JustificatifData.php';
require_once __DIR__ . '/utils/verify_connexion.php';
require_once __DIR__ . '/utils/token.php';

$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();
$justData = new JustificatifData($pdo);

// Paramètre obligatoire
//$jid = isset($_GET['jid']) ? (int)$_GET['jid'] : 0;
//if ($jid <= 0) {
//    header('HTTP/1.1 400 Bad Request');
//    exit('Missing justificatif id');
//}
$token = (string)($_GET['token'] ?? '');
if ($token === '') {
    header('HTTP/1.1 400 Bad Request');
    exit('Missing token');
}

$jid = validate_justif_token(
    $token,
    'download',
    ['ETUDIANT', 'ENSEIGNANT_RESPONSABLE', 'SECRETAIRE']
);

if ($jid === false) {
    header('HTTP/1.1 403 Forbidden');
    exit('Invalid or expired token');
}

// Sécurité: RP peut télécharger tout; étudiant peut télécharger seulement ses justificatifs
if (isset($_SESSION['role']) && $_SESSION['role'] === 'ETUDIANT') {
    $studentId = (int)($_SESSION['user_id'] ?? 0);
    if ($studentId <= 0 || !$justData->isJustificatifOwnedByStudent($jid, $studentId)) {
        header('HTTP/1.1 403 Forbidden');
        exit('Forbidden');
    }
}

$files = $justData->getFichiersByJustificatifId($jid);
if (empty($files)) {
    header('HTTP/1.1 404 Not Found');
    exit('No file');
}

// Résoudre chemin disque à partir du chemin stocké.
// On suppose que les chemins en base sont relatifs à la racine /uploads.
function resolveUploadPath(string $storedPath): array {
    // normaliser
    $p = str_replace('\\', '/', $storedPath);
    $p = preg_replace('#^\.{1,2}/#', '', $p);

    // ex: uploads/user_1/xxx.pdf
    $root = realpath(__DIR__ . '/../');
    $full = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim($p, '/'));

    return [$full, basename($p)];
}

// 1 fichier -> download direct
if (count($files) === 1) {
    $f = $files[0];
    [$fullPath, $downloadName] = resolveUploadPath((string)$f['chemin']);

    if (!is_file($fullPath)) {
        header('HTTP/1.1 404 Not Found');
        exit('File not found');
    }

    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . str_replace('"', '', $downloadName) . '"');
    header('Content-Length: ' . filesize($fullPath));
    readfile($fullPath);
    exit();
}

// Plusieurs fichiers -> zip
if (!class_exists('ZipArchive')) {
    header('HTTP/1.1 500 Internal Server Error');
    exit('ZipArchive not available');
}

$tmpDir = sys_get_temp_dir();
$zipPath = $tmpDir . DIRECTORY_SEPARATOR . 'justificatif_' . $jid . '_' . bin2hex(random_bytes(6)) . '.zip';
$zip = new ZipArchive();
if ($zip->open($zipPath, ZipArchive::CREATE) !== true) {
    header('HTTP/1.1 500 Internal Server Error');
    exit('Unable to create zip');
}

$added = 0;
foreach ($files as $f) {
    [$fullPath, $downloadName] = resolveUploadPath((string)$f['chemin']);
    if (!is_file($fullPath)) {
        continue;
    }
    // éviter collisions de noms dans le zip
    $nameInZip = $downloadName;
    if ($zip->locateName($nameInZip) !== false) {
        $nameInZip = pathinfo($downloadName, PATHINFO_FILENAME) . '_' . $added . '.' . pathinfo($downloadName, PATHINFO_EXTENSION);
    }
    if ($zip->addFile($fullPath, $nameInZip)) {
        $added++;
    }
}
$zip->close();

if ($added === 0 || !is_file($zipPath)) {
    @unlink($zipPath);
    header('HTTP/1.1 404 Not Found');
    exit('No valid file to zip');
}

header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="justificatif_' . $jid . '.zip"');
header('Content-Length: ' . filesize($zipPath));
readfile($zipPath);
@unlink($zipPath);
exit();

