<?php
global $bdd;
global $pdo;

require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/JustificatifData.php';
require_once __DIR__ . '/../Model/AbsencesData.php';
require_once __DIR__ . '/../Model/Mail.php';
// FIX #9 — inclusion manquante
require_once __DIR__ . '/utils/file_security_utils.php';

$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// FIX #4 — Vérification du rôle
$role   = $_SESSION['role']    ?? null;
$userId = (int)($_SESSION['user_id'] ?? 0);

if ($userId <= 0) {
    header('Location: /depot');
    exit;
}

if ($role !== 'ETUDIANT') {
    header('HTTP/1.1 403 Forbidden');
    exit('Réservé aux étudiants');
}

// FIX #8 — Debug désactivé en production
$enableBrowserDebug = false;
$enableServerDebug  = false;
// En dev uniquement, décommenter :
// $enableBrowserDebug = filter_input(INPUT_POST, 'enable-browser-debug', FILTER_SANITIZE_NUMBER_INT) == 1;
// $enableServerDebug  = filter_input(INPUT_POST, 'enable-server-debug',  FILTER_SANITIZE_NUMBER_INT) == 1;

// ───────────── Save old input ─────────────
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

// ───────────── notifyAndRedirect ─────────────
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

// ───────────── Répertoire d'upload ─────────────
$uploadsRoot = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR;
if (!is_dir($uploadsRoot)) {
    if (!mkdir($uploadsRoot, 0775, true) && !is_dir($uploadsRoot)) {
        notifyAndRedirect('Impossible de créer le dossier d\'upload.', 'error');
    }
}

// FIX #3 — CSRF
if (!hash_equals((string)($_SESSION['csrf_token'] ?? ''), (string)($_POST['csrf_token'] ?? ''))) {
    notifyAndRedirect('Requête invalide (CSRF). Merci de recharger la page puis réessayer.', 'error');
}

// ───────────── Répertoire utilisateur ─────────────
$safeUser  = preg_replace('/[^a-zA-Z0-9_\-]/', '_', (string)$userId);
$uploadDir = $uploadsRoot . 'user_' . $safeUser . DIRECTORY_SEPARATOR;
if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
        notifyAndRedirect('Impossible de créer le dossier d\'upload utilisateur.', 'error');
    }
}

// ───────────── Inputs ─────────────
$startTimestamp = trim((string)(filter_input(INPUT_POST, 'start-date',   FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''));
$endTimestamp   = trim((string)(filter_input(INPUT_POST, 'end-date',     FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''));
$motif          = trim((string)(filter_input(INPUT_POST, 'motif',        FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''));
$commentaire    = trim((string)(filter_input(INPUT_POST, 'commentaire',  FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''));

// FIX #10 — Whitelist motif
$allowedMotifs = ['raison-medical', 'probleme-transport', 'convocation-permis', 'probleme-personnel', 'autre'];
if (!in_array($motif, $allowedMotifs, true)) {
    notifyAndRedirect('Motif invalide.', 'error');
}

// FIX #11 — Longueur commentaire
if (mb_strlen($commentaire, 'UTF-8') > 2000) {
    notifyAndRedirect('Le commentaire est trop long (2000 caractères max).', 'error');
}

// ───────────── Normalisation des dates ─────────────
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
    notifyAndRedirect('Intervalle de dates invalide (la date de fin doit être après la date de début).', 'error');
}

// ───────────── Normalisation $_FILES ─────────────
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
    $seen   = [];
    $unique = [];
    foreach ($files as $f) {
        $key = ($f['name'] ?? '') . '|' . ($f['size'] ?? 0);
        if (isset($seen[$key])) continue;
        $seen[$key] = true;
        $unique[]   = $f;
    }
    $files = $unique;
}

// FIX #6 — UploadPolicy au lieu de constantes locales
$allowedTypes = array_keys(UploadPolicy::allowedMimeToExt());
$maxSize      = UploadPolicy::MAX_SIZE_BYTES;
$maxFiles     = UploadPolicy::MAX_FILES;

if (count($files) > $maxFiles) {
    notifyAndRedirect('Trop de fichiers envoyés (max ' . $maxFiles . ').', 'error');
}

if ($enableBrowserDebug) {
    $debugPayload = json_encode([
        'post'  => $_POST,
        'files' => array_map(fn($f) => [
            'name'  => $f['name']  ?? null,
            'type'  => $f['type']  ?? null,
            'size'  => $f['size']  ?? null,
            'error' => $f['error'] ?? null,
        ], $files),
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="fr"><head><meta charset="utf-8"></head><body>';
    $safeJsString = json_encode($debugPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    echo '<script>try{console.log(JSON.parse(' . $safeJsString . '));}catch(e){console.error("debug parse error",e);}</script>';
    echo '<pre>Les données ont été loggées dans la console du navigateur.</pre>';
    echo '</body></html>';
    exit;
}

// ───────────── Traitement principal ─────────────
$movedFiles  = [];
$insertedIds = [];

try {
    $data     = new JustificatifData($pdo);
    $absences = new AbsencesData($pdo);

    $idsBetween = $absences->getAbsenceIdsByStudentBetweenDates($userId, $startTimestamp, $endTimestamp);

    if (!empty($idsBetween)) {
        $placeholders = implode(',', array_fill(0, count($idsBetween), '?'));
        $stmt = $pdo->prepare("SELECT DISTINCT id_absence FROM abs_justif WHERE id_absence IN ($placeholders)");
        $stmt->execute(array_values($idsBetween));
        $alreadyLinked = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);

        $alreadyMap = [];
        foreach ($alreadyLinked as $aid) {
            $alreadyMap[(int)$aid] = true;
        }
        $idsBetween = array_values(array_filter($idsBetween, function ($aid) use ($alreadyMap) {
            return (int)$aid > 0 && !isset($alreadyMap[(int)$aid]);
        }));
    }

    if (defined('APP_DEBUG') && APP_DEBUG) {
        error_log('upload_justificatif: idsBetween_count=' . count($idsBetween) . ' ids=' . json_encode($idsBetween));
    }

    if (empty($idsBetween)) {
        notifyAndRedirect('Aucune absence éligible trouvée entre ces dates (absences déjà justifiées ou inexistantes).', 'error', '/depot', 5000, false);
    }

    $startedTx = false;
    if (!$pdo->inTransaction()) {
        $pdo->beginTransaction();
        $startedTx = true;
    }

    if (!empty($files)) {
        $fileEntries = [];

        foreach ($files as $file) {
            // FIX #7 — suppression du double check
            $fileError = $file['error'] ?? UPLOAD_ERR_NO_FILE;
            if ($fileError === UPLOAD_ERR_NO_FILE) continue;

            if ($fileError !== UPLOAD_ERR_OK) {
                $errors = [
                    UPLOAD_ERR_INI_SIZE   => 'Le fichier dépasse la taille maximale définie par le serveur (php.ini).',
                    UPLOAD_ERR_FORM_SIZE  => 'Le fichier dépasse la taille maximale définie dans le formulaire.',
                    UPLOAD_ERR_PARTIAL    => 'Le fichier n\'a été que partiellement téléchargé.',
                    UPLOAD_ERR_NO_TMP_DIR => 'Répertoire temporaire manquant.',
                    UPLOAD_ERR_CANT_WRITE => 'Échec de l\'écriture du fichier sur le disque.',
                    UPLOAD_ERR_EXTENSION  => 'Téléchargement arrêté par une extension PHP.',
                ];
                throw new \Exception($errors[$fileError] ?? 'Erreur inconnue d\'upload (' . $fileError . ')');
            }

            $fileTmpPath = $file['tmp_name'] ?? null;
            $fileName    = basename($file['name'] ?? '');
            $fileSize    = $file['size'] ?? 0;
            $fileExt     = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            if (empty($fileTmpPath) || !is_uploaded_file($fileTmpPath)) {
                throw new \Exception('Le fichier temporaire n\'a pas été reçu via HTTP POST.');
            }

            // FIX #6 — detectMimeType() au lieu du fallback client
            $fileType = detectMimeType($fileTmpPath);

            if (!in_array($fileType, $allowedTypes, true) || !isExtensionAllowedForMime($fileType, $fileExt)) {
                throw new \Exception('Type de fichier non autorisé. Détecté : ' . $fileType . ', extension : ' . $fileExt);
            }
            if ($fileSize > $maxSize) {
                throw new \Exception('Fichier trop volumineux (max 2 Mo).');
            }

            // FIX #5 — scan antivirus avant move_uploaded_file
            $scanReason = null;
            if (!scanFileForMalware($fileTmpPath, sys_get_temp_dir(), $scanReason)) {
                throw new \Exception('Fichier refusé par contrôle de sécurité : ' . ($scanReason ?? 'fichier suspect'));
            }

            $attempts = 0;
            do {
                $newFileName = 'justif_' . bin2hex(random_bytes(8)) . '.' . $fileExt;
                $destPath    = $uploadDir . $newFileName;
                if (++$attempts > 5) {
                    throw new \Exception('Impossible de générer un nom de fichier unique.');
                }
            } while (file_exists($destPath));

            if (!move_uploaded_file($fileTmpPath, $destPath)) {
                throw new \Exception('Erreur lors du déplacement du fichier uploadé.');
            }

            $movedFiles[]  = $destPath;
            $relativePath  = 'uploads/user_' . $safeUser . '/' . $newFileName;
            $fileEntries[] = [
                'original_name' => $fileName,
                'stored_name'   => $newFileName,
                'relative_path' => $relativePath,
                'size'          => $fileSize,
                'mime'          => $fileType,
                'extension'     => $fileExt,
            ];
        }

        if (empty($fileEntries)) {
            throw new \Exception('Aucun fichier valide trouvé après traitement.');
        }

        $insertedId = $data->insertJustificatif(null, $startTimestamp, $endTimestamp, $motif, $commentaire, $fileEntries);
        if (empty($insertedId) || !is_numeric($insertedId)) {
            throw new \Exception('Insertion du justificatif en base a échoué.');
        }
        $insertedIds[] = (int)$insertedId;

        $linked = $absences->linkJustificatifToMultipleAbsences((int)$insertedId, $idsBetween);
        if ($linked <= 0) error_log('Aucun lien créé pour justificatif ' . $insertedId);

        $evalsByAbs = $absences->getEvaluationsForAbsenceIds($idsBetween);
        if (empty($evalsByAbs)) {
            $fb = $absences->getEvaluationsInDateRange($startTimestamp, $endTimestamp);
            if (!empty($fb)) {
                $evalsByAbs = ['_fallback' => ['absence_ids' => [], 'evaluations' => $fb]];
            }
        }

    } else {
        $insertedId = $data->insertJustificatif(null, $startTimestamp, $endTimestamp, $motif, $commentaire, []);
        if (empty($insertedId) || !is_numeric($insertedId)) {
            throw new \Exception('Insertion du justificatif en base a échoué.');
        }
        $insertedIds[] = (int)$insertedId;

        $linked = $absences->linkJustificatifToMultipleAbsences((int)$insertedId, $idsBetween);
        if ($linked <= 0) error_log('Aucun lien créé pour justificatif ' . $insertedId);

        $evalsByAbs = $absences->getEvaluationsForAbsenceIds($idsBetween);
        if (empty($evalsByAbs)) {
            $fb = $absences->getEvaluationsInDateRange($startTimestamp, $endTimestamp);
            if (!empty($fb)) {
                $evalsByAbs = ['_fallback' => ['absence_ids' => [], 'evaluations' => $fb]];
            }
        }
    }

    if ($startedTx && $pdo->inTransaction()) {
        $pdo->commit();
    }

    $evalsByAbs = $evalsByAbs ?? [];
    $rangeEvals = $absences->getEvaluationsInDateRange($startTimestamp, $endTimestamp);
    if (!empty($rangeEvals)) {
        $evalsByAbs['_range'] = ['absence_ids' => [], 'evaluations' => $rangeEvals];
    }

    // Envoi mail
    try {
        $absenceIdForMail = !empty($idsBetween) ? (int)$idsBetween[0] : null;
        if ($absenceIdForMail !== null && $absenceIdForMail > 0) {
            $mail = new Mail($pdo);
            $sent = $mail->envoyerRecapitulatif($absenceIdForMail);
            if (!$sent) {
                error_log('upload_justificatif: échec envoi mail pour id_absence=' . $absenceIdForMail);
            }
        }
    } catch (Throwable $e) {
        error_log('upload_justificatif: erreur mail: ' . $e->getMessage());
    }

    if ($enableServerDebug) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'success', 'ids' => $insertedIds, 'evaluations' => $evalsByAbs], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        exit;
    }

    // ───────────── FIX #7 — $isHtml = true sur contenu HTML ─────────────
    if (!empty($evalsByAbs)) {
        $flatten = [];
        $seen    = [];
        foreach ($evalsByAbs as $entry) {
            if (!isset($entry['evaluations']) || !is_array($entry['evaluations'])) continue;
            foreach ($entry['evaluations'] as $ev) {
                $matiere = htmlspecialchars(trim((string)($ev['matiere'] ?? 'Cours')), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $date    = isset($ev['date_debut']) && $ev['date_debut']
                    ? htmlspecialchars(date('d/m/Y', strtotime($ev['date_debut'])), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                    : 'Date inconnue';
                $label   = $matiere . ' — ' . $date;
                if (!isset($seen[$label])) {
                    $seen[$label] = true;
                    $flatten[]    = $label;
                }
            }
        }

        if (!empty($flatten)) {
            $items     = array_map(fn($l) => '<li>' . $l . '</li>', $flatten);
            $notifHtml = 'Le justificatif a été enregistré avec succès.'
                . '<br><strong>Attention : des évaluations ont lieu pendant vos absences :</strong>'
                . '<br><ul>' . implode('', $items) . '</ul>';
            // FIX #7 — $isHtml = true
            notifyAndRedirect($notifHtml, 'success', '/depot', 5000, true);
        }
    }

    notifyAndRedirect('Le justificatif a été enregistré avec succès.', 'success', '/depot', 5000, false);

} catch (Exception $e) {
    if (isset($pdo, $startedTx) && $startedTx && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    foreach ($movedFiles as $f) {
        if (file_exists($f)) @unlink($f);
    }
    notifyAndRedirect('Erreur : ' . $e->getMessage(), 'error');
}