<?php
declare(strict_types=1);

require_once __DIR__ . '/utils/SecurityHeaders.php';
SecurityHeaders::configureSecureSession();
SecurityHeaders::applySecurityHeaders();

// Telechargement d'un ou plusieurs fichiers d'un justificatif.
// - Si 1 fichier : download direct
// - Si plusieurs : zip et download

require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/JustificatifData.php';
require_once __DIR__ . '/utils/verify_connexion.php';
require_once __DIR__ . '/utils/token.php';
require_once __DIR__ . '/utils/file_security_utils.php';


$bdd      = Bdd::getInstance();
$pdo      = $bdd->getConnection();
$justData = new JustificatifData($pdo);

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

// Controle d'acces
$role   = $_SESSION['role']    ?? null;
$userId = (int)($_SESSION['user_id'] ?? 0);

if ($role === null || $userId <= 0) {
    header('HTTP/1.1 401 Unauthorized');
    exit('Non authentifie');
}

if ($role === 'ETUDIANT') {
    if (!$justData->isJustificatifOwnedByStudent($jid, $userId)) {
        header('HTTP/1.1 403 Forbidden');
        exit('Forbidden');
    }
} elseif (!in_array($role, ['ENSEIGNANT_RESPONSABLE', 'SECRETAIRE'], true)) {
    header('HTTP/1.1 403 Forbidden');
    exit('Role non autorise');
}

// Recuperation des fichiers
$files = $justData->getFichiersByJustificatifId($jid);
if (empty($files)) {
    header('HTTP/1.1 404 Not Found');
    exit('No file');
}

// Resolution du chemin disque
$uploadsRoot = realpath(__DIR__ . '/../uploads');
if ($uploadsRoot === false) {
    header('HTTP/1.1 500 Internal Server Error');
    exit('Upload directory unavailable');
}

function resolveUploadPath(string $storedPath, string $uploadsRoot): array
{
    $p = str_replace('\\', '/', trim($storedPath));
    $p = ltrim($p, '/');

    // Compatibilité ascendante: les anciens enregistrements stockent parfois déjà 'uploads/...'
    if (str_starts_with($p, 'uploads/')) {
        $p = substr($p, strlen('uploads/'));
    }

    if ($p === '' || str_contains($p, '..') || str_contains($p, "\0")) {
        return [null, null];
    }

    $candidate = realpath($uploadsRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $p));
    if ($candidate === false || !str_starts_with($candidate, $uploadsRoot . DIRECTORY_SEPARATOR)) {
        return [null, null];
    }

    return [$candidate, basename($p)];
}

// FIX -- getMimeForExtension() derive de UploadPolicy pour eviter
// la desynchronisation avec la whitelist centrale.
function getMimeForExtension(string $filePath): string
{
    $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

    // On inverse la map UploadPolicy : extension => mime
    foreach (UploadPolicy::allowedMimeToExt() as $mime => $exts) {
        if (in_array($ext, $exts, true)) {
            return $mime;
        }
    }

    return 'application/octet-stream';
}

// 1 fichier : download direct
if (count($files) === 1) {
    $f = $files[0];
    [$fullPath, $downloadName] = resolveUploadPath((string)$f['chemin'], $uploadsRoot);

    if (!is_string($fullPath) || !is_file($fullPath)) {
        header('HTTP/1.1 404 Not Found');
        exit('File not found');
    }

    $scanReason = null;
    if (!scanFileForMalware($fullPath, $uploadsRoot, $scanReason)) {
        error_log('Download blocked (jid=' . $jid . '): ' . ($scanReason ?? 'scan failed'));
        header('HTTP/1.1 422 Unprocessable Entity');
        exit('File blocked by security policy');
    }

    header('Content-Type: ' . getMimeForExtension($fullPath));
    header('Content-Disposition: attachment; filename="' . str_replace('"', '', (string)$downloadName) . '"');
    header('Content-Length: ' . filesize($fullPath));
    readfile($fullPath);
    exit();
}

// Plusieurs fichiers : zip
if (!class_exists('ZipArchive')) {
    header('HTTP/1.1 500 Internal Server Error');
    exit('ZipArchive not available');
}

$tmpDir  = sys_get_temp_dir();
$zipPath = $tmpDir . DIRECTORY_SEPARATOR . 'justificatif_' . $jid . '_' . bin2hex(random_bytes(6)) . '.zip';
$zip     = new ZipArchive();

if ($zip->open($zipPath, ZipArchive::CREATE) !== true) {
    header('HTTP/1.1 500 Internal Server Error');
    exit('Unable to create zip');
}

$added = 0;
foreach ($files as $f) {
    [$fullPath, $downloadName] = resolveUploadPath((string)$f['chemin'], $uploadsRoot);
    if (!is_string($fullPath) || !is_file($fullPath)) {
        continue;
    }

    $scanReason = null;
    if (!scanFileForMalware($fullPath, $uploadsRoot, $scanReason)) {
        error_log('Zip download blocked (jid=' . $jid . '): ' . ($scanReason ?? 'scan failed'));
        continue;
    }

    $nameInZip = (string)$downloadName;
    if ($zip->locateName($nameInZip) !== false) {
        $nameInZip = pathinfo((string)$downloadName, PATHINFO_FILENAME)
            . '_' . $added . '.'
            . pathinfo((string)$downloadName, PATHINFO_EXTENSION);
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

try {
    readfile($zipPath);
} finally {
    @unlink($zipPath);
}
exit();