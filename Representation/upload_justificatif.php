<?php
declare(strict_types=1);

// Bufferiser la sortie pour éviter les problèmes de headers
ob_start();

require_once __DIR__ . '/utils/SecurityHeaders.php';
SecurityHeaders::configureSecureSession();
SecurityHeaders::applySecurityHeaders();

global $bdd;
global $pdo;

require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/JustificatifData.php';
require_once __DIR__ . '/../Model/AbsencesData.php';
require_once __DIR__ . '/../Model/Mail.php';
require_once __DIR__ . '/utils/file_security_utils.php';

$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();


$role   = $_SESSION['role']    ?? null;
$userId = (int)($_SESSION['user_id'] ?? 0);

if ($userId <= 0) {
    ob_end_clean();
    header('Location: /depot');
    exit;
}

if ($role !== 'ETUDIANT') {
    ob_end_clean();
    header('HTTP/1.1 403 Forbidden');
    exit('Reserve aux etudiants');
}

$enableBrowserDebug = false;
$enableServerDebug  = false;

function saveOldInput(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $old = [
        'start-date'  => $_POST['start-date']  ?? '',
        'end-date'    => $_POST['end-date']    ?? '',
        'motif'       => $_POST['motif']       ?? '',
        'commentaire' => $_POST['commentaire'] ?? '',
    ];

    $fileNames = [];
    if (isset($_FILES['file-upload'])) {
        $filePost = $_FILES['file-upload'];
        if (!is_array($filePost['name'])) {
            if (!empty($filePost['name']) && $filePost['error'] !== UPLOAD_ERR_NO_FILE) {
                $fileNames[] = $filePost['name'];
            }
        } else {
            foreach ($filePost['name'] as $idx => $name) {
                $error = $filePost['error'][$idx] ?? UPLOAD_ERR_NO_FILE;
                if ($error !== UPLOAD_ERR_NO_FILE && $name !== '') {
                    $fileNames[] = $name;
                }
            }
        }
    }
    $old['file_names']     = $fileNames;
    $_SESSION['old_input'] = $old;
}

function notifyAndRedirect(string $message, string $type = 'error', string $redirectUrl = '/depot', int $delayMs = 5000, bool $isHtml = false): void
{
    if ($type !== 'success') {
        saveOldInput();
    } else {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        unset($_SESSION['old_input']);
    }

    // Nettoyer le buffer de sortie pour éviter les erreurs de headers
    if (ob_get_level() > 0) {
        ob_end_clean();
    }

    $delaySeconds = (int)ceil($delayMs / 1000);
    header('Refresh: ' . $delaySeconds . '; url=' . $redirectUrl);

    $class = $type === 'success' ? 'notif-success' : 'notif-error';
    echo '<!doctype html><html lang="fr"><head><meta charset="utf-8"><title>Notification</title>';
    echo '<style>.notif{position:fixed;top:20px;right:20px;padding:15px;border-radius:6px;color:#fff;font-family:Arial,Helvetica,sans-serif;z-index:9999;max-width:520px;word-wrap:break-word} .notif-success{background:#4caf50} .notif-error{background:#f44336} .notif ul{margin:8px 0 0 18px;padding:0} .notif li{margin:6px 0;color:#fff}</style>';
    echo '</head><body>';

    if ($isHtml) {
        echo '<div class="notif ' . $class . '">' . $message . '</div>';
    } else {
        $safeMsg = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        echo '<div class="notif ' . $class . '">' . nl2br($safeMsg) . '</div>';
    }

    echo '</body></html>';
    exit;
}

$uploadsRoot = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR;
if (!is_dir($uploadsRoot)) {
    if (!mkdir($uploadsRoot, 0777, true) && !is_dir($uploadsRoot)) {
        notifyAndRedirect('Impossible de creer le dossier d\'upload. Vérifiez les permissions du serveur.', 'error');
    }
    // Vérifier que le dossier est accessible en écriture
    if (!is_writable($uploadsRoot)) {
        notifyAndRedirect('Le dossier uploads n\'est pas accessible en écriture. Vérifiez les permissions.', 'error');
    }
}

// Vérifier l'espace disque disponible
$freeSpace = @disk_free_space($uploadsRoot);
if ($freeSpace === false || $freeSpace < 10485760) { // 10 MB minimum
    notifyAndRedirect('Espace disque insuffisant sur le serveur. Contact l\'administrateur.', 'error');
}

if (!hash_equals((string)($_SESSION['csrf_token'] ?? ''), (string)($_POST['csrf_token'] ?? ''))) {
    notifyAndRedirect('Requete invalide (CSRF). Merci de recharger la page puis reessayer.', 'error');
}

$safeUser  = preg_replace('/[^a-zA-Z0-9_\-]/', '_', (string)$userId);
$uploadDir = $uploadsRoot . 'user_' . $safeUser . DIRECTORY_SEPARATOR;
if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0777, true) && !is_dir($uploadDir)) {
        notifyAndRedirect('Impossible de creer le dossier d\'upload utilisateur. Vérifiez les permissions du serveur.', 'error');
    }
    // Vérifier que le dossier est accessible en écriture
    if (!is_writable($uploadDir)) {
        notifyAndRedirect('Le dossier utilisateur n\'est pas accessible en écriture. Vérifiez les permissions.', 'error');
    }
}

$startTimestamp = trim((string)(filter_input(INPUT_POST, 'start-date',   FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''));
$endTimestamp   = trim((string)(filter_input(INPUT_POST, 'end-date',     FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''));
$motif          = trim((string)(filter_input(INPUT_POST, 'motif',        FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''));
$commentaire    = trim((string)(filter_input(INPUT_POST, 'commentaire',  FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''));

$allowedMotifs = ['raison-medical', 'probleme-transport', 'convocation-permis', 'probleme-personnel', 'autre'];
if (!in_array($motif, $allowedMotifs, true)) {
    notifyAndRedirect('Motif invalide.', 'error');
}

if (mb_strlen($commentaire, 'UTF-8') > 2000) {
    notifyAndRedirect('Le commentaire est trop long (2000 caracteres max).', 'error');
}

function normalize_datetime_local_input(?string $raw): ?string
{
    if ($raw === null || trim($raw) === '') return null;
    $s = str_replace('T', ' ', trim($raw));
    foreach (['Y-m-d H:i', 'Y-m-d H:i:s'] as $fmt) {
        $dt = DateTime::createFromFormat($fmt, $s);
        if ($dt !== false) return $dt->format('Y-m-d H:i:s');
    }
    $ts = strtotime($s);
    return $ts !== false ? date('Y-m-d H:i:s', $ts) : null;
}

$startTimestamp = normalize_datetime_local_input($startTimestamp);
$endTimestamp   = normalize_datetime_local_input($endTimestamp);

if ($startTimestamp === null || $endTimestamp === null) {
    notifyAndRedirect('Format de date invalide ou incomplet.', 'error');
}

$startTsUnix = strtotime($startTimestamp);
$endTsUnix   = strtotime($endTimestamp);
if ($startTsUnix === false || $endTsUnix === false || $endTsUnix < $startTsUnix) {
    notifyAndRedirect('Intervalle de dates invalide (la date de fin doit etre apres la date de debut).', 'error');
}

function normalize_files_array(array $filePost): array
{
    $files = [];
    if (!isset($filePost['name'])) return [];

    if (!is_array($filePost['name'])) {
        if (empty($filePost['name']) || (isset($filePost['error']) && $filePost['error'] === UPLOAD_ERR_NO_FILE)) {
            return [];
        }
        return [$filePost];
    }

    $count = count($filePost['name']);
    for ($i = 0; $i < $count; $i++) {
        $name  = $filePost['name'][$i]  ?? '';
        $error = $filePost['error'][$i] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_NO_FILE || $name === '') continue;
        $files[] = [
            'name'     => $name,
            'type'     => $filePost['type'][$i]     ?? null,
            'tmp_name' => $filePost['tmp_name'][$i] ?? null,
            'error'    => $error,
            'size'     => $filePost['size'][$i]     ?? 0,
        ];
    }
    return $files;
}

$files = [];
if (isset($_FILES['file-upload'])) {
    $files = normalize_files_array($_FILES['file-upload']);
}

$allowedTypes = array_keys(UploadPolicy::allowedMimeToExt());
$maxSize      = UploadPolicy::MAX_SIZE_BYTES;
$maxFiles     = UploadPolicy::MAX_FILES;

if (count($files) > $maxFiles) {
    notifyAndRedirect('Trop de fichiers envoyes (max ' . $maxFiles . ').', 'error');
}

$movedFiles  = [];
$fileEntries = [];

try {

    foreach ($files as $file) {

        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new Exception('Erreur upload fichier');
        }

        $tmp  = $file['tmp_name'];
        $name = basename($file['name']);
        $size = $file['size'];
        $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        if (!is_uploaded_file($tmp)) {
            throw new Exception('Fichier invalide (pas HTTP POST)');
        }

        $mime = detectMimeType($tmp);

        if (!in_array($mime, $allowedTypes, true) ||
            !isExtensionAllowedForMime($mime, $ext)) {
            throw new Exception("Type interdit ($mime / .$ext)");
        }

        if ($size > $maxSize) {
            throw new Exception('Fichier trop volumineux');
        }

        $scanReason = null;
        if (!scanFileForMalware($tmp, sys_get_temp_dir(), $scanReason)) {
            throw new Exception('Fichier malveillant : ' . $scanReason);
        }

        $newName = 'justif_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $dest    = $uploadDir . $newName;

        if (!move_uploaded_file($tmp, $dest)) {
            throw new Exception('Erreur déplacement fichier');
        }

        $scanReason = null;
        if (!scanFileForMalware($dest, $uploadsRoot, $scanReason)) {
            @unlink($dest);
            throw new Exception('Fichier supprimé après scan : ' . $scanReason);
        }

        $realMime = detectMimeType($dest);
        if (!in_array($realMime, $allowedTypes, true)) {
            @unlink($dest);
            throw new Exception('MIME final invalide');
        }

        $movedFiles[] = $dest;

        $fileEntries[] = [
            'original_name' => $name,
            'stored_name'   => $newName,
            'relative_path' => 'uploads/user_' . $safeUser . '/' . $newName,
            'size'          => $size,
            'mime'          => $realMime,
            'extension'     => $ext,
        ];
    }

    if (!empty($files) && empty($fileEntries)) {
        throw new Exception('Tous les fichiers ont été rejetés');
    }

    $data     = new JustificatifData($pdo);
    $absences = new AbsencesData($pdo);

    $pdo->beginTransaction();

    $insertedId = $data->insertJustificatif(
        null,
        $startTimestamp,
        $endTimestamp,
        $motif,
        $commentaire,
        $fileEntries
    );

    if (!$insertedId) {
        throw new Exception('Erreur insertion BDD');
    }

    $idsBetween = $absences->getAbsenceIdsByStudentBetweenDates(
        $userId,
        $startTimestamp,
        $endTimestamp
    );

    $absences->linkJustificatifToMultipleAbsences($insertedId, $idsBetween);

    $pdo->commit();

    notifyAndRedirect('Justificatif envoyé avec succès', 'success');

} catch (Exception $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    foreach ($movedFiles as $f) {
        if (file_exists($f)) {
            @unlink($f);
        }
    }

    notifyAndRedirect('Erreur : ' . $e->getMessage(), 'error');
}