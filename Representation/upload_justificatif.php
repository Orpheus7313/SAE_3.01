<?php
global $bdd;
global $pdo;
session_start();

require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/JustificatifData.php';
require_once __DIR__ . '/../Model/AbsencesData.php';
require_once __DIR__ . '/../Model/MailJustificatif.php';

$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

// Racine du dossier uploads
$uploadsRoot = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR;
if (!is_dir($uploadsRoot)) {
    if (!mkdir($uploadsRoot, 0775, true) && !is_dir($uploadsRoot)) {
        header('Content-Type: text/plain; charset=utf-8');
        echo 'error: Impossible de créer le dossier d\'upload: ' . $uploadsRoot;
        exit;
    }
}

$idAbsence = $_POST['idAbsence'] ?? null;
if ($idAbsence === null) {
    header('Location: ../View/php/depot.php');
    die();
}

// Créer un sous-dossier par idAbsence pour éviter les collisions et regrouper les fichiers
$safeId = preg_replace('/[^a-zA-Z0-9_\-]/', '_', (string)$idAbsence);
$uploadDir = $uploadsRoot . 'absence_' . $safeId . DIRECTORY_SEPARATOR;
if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
        header('Content-Type: text/plain; charset=utf-8');
        echo 'error: Impossible de créer le dossier d\'upload pour l\'absence: ' . $uploadDir;
        exit;
    }
}

$startTimestamp = isset($_POST['start-date']) ? date('Y-m-d H:i:s', strtotime($_POST['start-date'])) : null;
$endTimestamp = isset($_POST['end-date']) ? date('Y-m-d H:i:s', strtotime($_POST['end-date'])) : null;
$motif = isset($_POST['motif']) ? trim($_POST['motif']) : null;
$commentaire = isset($_POST['commentaire']) ? trim($_POST['commentaire']) : null;

$enableBrowserDebug = isset($_POST['debug']) && $_POST['debug'] == '1';
$enableServerDebug = isset($_POST['debug_server']) && $_POST['debug_server'] == '1';

// Normaliser $_FILES quand multiple (file-upload[])
function normalize_files_array($filePost) {
    $files = [];

    // Cas où le champ est une entrée unique (non-array)
    if (!isset($filePost['name'])) {
        return [];
    }

    if (!is_array($filePost['name'])) {
        // entrée unique: vérifier qu'un fichier a bien été fourni
        if (empty($filePost['name']) || (isset($filePost['error']) && $filePost['error'] === UPLOAD_ERR_NO_FILE)) {
            return [];
        }
        $files[] = $filePost;
        return $files;
    }

    // Cas multiple: parcourir et ajouter seulement les fichiers valides
    $count = count($filePost['name']);
    for ($i = 0; $i < $count; $i++) {
        $name = $filePost['name'][$i] ?? '';
        $error = $filePost['error'][$i] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_NO_FILE) {
            continue; // pas de fichier sélectionné pour cet index
        }
        if ($name === '' || $name === null) {
            continue;
        }
        $files[] = [
            'name' => $name,
            'type' => $filePost['type'][$i] ?? null,
            'tmp_name' => $filePost['tmp_name'][$i] ?? null,
            'error' => $error,
            'size' => $filePost['size'][$i] ?? 0,
        ];
    }

    return $files;
}

// Récupérer les fichiers si le champ existe (upload optionnel)
$files = [];
if (isset($_FILES['file-upload'])) {
    $files = normalize_files_array($_FILES['file-upload']);
}

// Limiter le nombre de fichiers (par exemple 5)
$maxFiles = 3;
if (count($files) > $maxFiles) {
    header('Content-Type: text/plain; charset=utf-8');
    echo 'error: Trop de fichiers envoyés (max ' . $maxFiles . ').';
    exit;
}

if ($enableBrowserDebug) {
    $debugPayload = json_encode([
        'post' => $_POST,
        'files' => array_map(function($f) {
            return [
                'name' => $f['name'] ?? null,
                'type' => $f['type'] ?? null,
                'size' => $f['size'] ?? null,
                'error' => $f['error'] ?? null
            ];
        }, $files)
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html><head><meta charset="utf-8"></head><body>';
    echo '<script>console.log(' . $debugPayload . ');</script>';
    echo '<pre>Les données ont été loggées dans la console du navigateur.</pre>';
    echo '</body></html>';
    exit;
}

// Paramètres autorisés
$allowedTypes = [
    'application/pdf',
    'image/jpeg',
    'image/png',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
];
$allowedExts = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];
$maxSize = 2 * 1024 * 1024; // 2 Mo

// Préparer arrays pour tracking
$movedFiles = []; // chemins complets déjà déplacés
$insertedIds = [];

// Connexion BDD et transaction
try {
    // Démarrer transaction
    if ($pdo->inTransaction() === false) {
        $pdo->beginTransaction();
    }

    $data = new JustificatifData($pdo);
    $absences = new AbsencesData($pdo);

    foreach ($files as $file) {
        // Ignorer les entrées où aucun fichier n'a été sélectionné (sécurité additionnelle)
        if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        // Vérifications fichier par fichier
        $fileError = $file['error'];
        if ($fileError === UPLOAD_ERR_NO_FILE) {
            // sécurité supplémentaire : ignorer plutôt que lancer une exception
            continue;
        }
        if ($fileError !== UPLOAD_ERR_OK) {
            $errors = [
                UPLOAD_ERR_INI_SIZE => 'Le fichier dépasse la taille maximale définie par le serveur (php.ini).',
                UPLOAD_ERR_FORM_SIZE => 'Le fichier dépasse la taille maximale définie dans le formulaire.',
                UPLOAD_ERR_PARTIAL => 'Le fichier n\'a été que partiellement téléchargé.',
                UPLOAD_ERR_NO_FILE => 'Aucun fichier envoyé.',
                UPLOAD_ERR_NO_TMP_DIR => 'Répertoire temporaire manquant.',
                UPLOAD_ERR_CANT_WRITE => 'Échec de l\'écriture du fichier sur le disque.',
                UPLOAD_ERR_EXTENSION => 'Téléchargement arrêté par une extension PHP.'
            ];
            throw new \Exception($errors[$fileError] ?? 'Erreur inconnue d\'upload (' . $fileError . ')');
        }

        $fileTmpPath = $file['tmp_name'];
        $fileName = basename($file['name']);
        $fileSize = $file['size'];
        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if (!is_uploaded_file($fileTmpPath)) {
            throw new \Exception('Le fichier temporaire n\'a pas été reçu via HTTP POST.');
        }

        // détection du mime
        $fileType = null;
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $detected = finfo_file($finfo, $fileTmpPath);
                if ($detected !== false) {
                    $fileType = $detected;
                }
                finfo_close($finfo);
            }
        }
        if ($fileType === null) {
            $fileType = $file['type'] ?? 'application/octet-stream';
        }

        if (!in_array($fileType, $allowedTypes) || !in_array($fileExt, $allowedExts)) {
            throw new \Exception('Type de fichier non autorisé. Détecté: ' . $fileType . ' extension: ' . $fileExt);
        }
        if ($fileSize > $maxSize) {
            throw new \Exception('Fichier trop volumineux (max 2 Mo).');
        }

        // Déplacer dans le dossier spécifique à l'absence
        // Génération d'un nom vraiment unique (évite collisions rapides)
        $attempts = 0;
        do {
            $newFileName = 'justif_' . bin2hex(random_bytes(8)) . '.' . $fileExt;
            $destPath = $uploadDir . $newFileName;
            $attempts++;
            if ($attempts > 5) {
                throw new \Exception('Impossible de générer un nom de fichier unique après plusieurs tentatives.');
            }
        } while (file_exists($destPath));

        if (!move_uploaded_file($fileTmpPath, $destPath)) {
            throw new \Exception('Erreur lors de l\'upload du fichier. Destination: ' . $destPath);
        }

        // stocker pour cleanup éventuel
        $movedFiles[] = $destPath;

        // Stocker chemin relatif en base (par ex. uploads/absence_<id>/file.pdf)
        $relativePath = 'uploads/absence_' . $safeId . '/' . $newFileName;

        // Insérer en base (un enregistrement par fichier). On suppose que insertJustificatif retourne l'id.
        $insertedId = $data->insertJustificatif($idAbsence, $startTimestamp, $endTimestamp, $motif, $commentaire, $newFileName, $relativePath);

        // Vérifier que l'insertion a retourné un id valide
        if (empty($insertedId) || !is_numeric($insertedId)) {
            throw new \Exception('Insertion du justificatif en base a échoué ou n\'a pas retourné d\'identifiant.');
        }

        $insertedIds[] = (int)$insertedId;

        // Lier le justificatif à l'absence fournie (pivot)
        $linkOk = $absences->linkJustificatifToAbsence((int)$idAbsence, (int)$insertedId);
        if ($linkOk !== true) {
            throw new \Exception('Impossible de lier le justificatif ' . $insertedId . ' à l\'absence ' . $idAbsence);
        }

        // Nouveauté : récupérer l'étudiant et lier ce justificatif à toutes ses absences entre les dates
        $studentId = $absences->getStudentIdByAbsenceId((int)$idAbsence);
        if ($studentId !== null) {
            $idsBetween = $absences->getAbsenceIdsByStudentBetweenDates($studentId, $startTimestamp, $endTimestamp);
            // Retirer l'absence courante si présente (déjà liée)
            $idsBetween = array_filter($idsBetween, function($v) use ($idAbsence) { return (int)$v !== (int)$idAbsence; });
            if (!empty($idsBetween)) {
                $absLinked = $absences->linkJustificatifToMultipleAbsences((int)$insertedId, $idsBetween);
                // on nève pas considérer un échec mineur comme critique : journaliser
                if ($absLinked <= 0) {
                    error_log('Aucune autre absence liée pour justificatif ' . $insertedId);
                }
            }
        }
    }

    // Si aucun fichier n'a été fourni, on crée tout de même un justificatif sans fichier et on le lie à l'absence
    if (empty($files)) {
        $insertedId = $data->insertJustificatif($idAbsence, $startTimestamp, $endTimestamp, $motif, $commentaire, '', '');
        if (empty($insertedId) || !is_numeric($insertedId)) {
            throw new \Exception('Insertion du justificatif en base a échoué ou n\'a pas retourné d\'identifiant.');
        }
        $insertedIds[] = (int)$insertedId;
        $linkOk = $absences->linkJustificatifToAbsence((int)$idAbsence, (int)$insertedId);
        if ($linkOk !== true) {
            throw new \Exception('Impossible de lier le justificatif ' . $insertedId . ' à l\'absence ' . $idAbsence);
        }

        // Lier aux autres absences de l'étudiant entre les dates
        $studentId = $absences->getStudentIdByAbsenceId((int)$idAbsence);
        if ($studentId !== null) {
            $idsBetween = $absences->getAbsenceIdsByStudentBetweenDates($studentId, $startTimestamp, $endTimestamp);
            $idsBetween = array_filter($idsBetween, function($v) use ($idAbsence) { return (int)$v !== (int)$idAbsence; });
            if (!empty($idsBetween)) {
                $absLinked = $absences->linkJustificatifToMultipleAbsences((int)$insertedId, $idsBetween);
                if ($absLinked <= 0) {
                    error_log('Aucune autre absence liée pour justificatif ' . $insertedId);
                }
            }
        }
    }

    // tout ok
    $pdo->commit();

    // Envoie du mail (sécurisé si PHPMailer manquant)
    try {
        $userId = $_SESSION['user_id'] ?? null;
        if ($userId !== null) {
            if (class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
                $mailer = new MailJustificatif ($pdo, (int)$userId);
                $mailer->send();
            } else {
                error_log('PHPMailer non installé ; email non envoyé.');
            }
        }
    } catch (Exception $mailError) {
        // Ne pas bloquer le processus principal en cas d'erreur mail
        error_log('Erreur envoi mail justificatif: ' . $mailError->getMessage());
    }

    if ($enableServerDebug) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([ 'status' => 'success', 'ids' => $insertedIds, 'paths' => $movedFiles ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        exit;
    }

    header('Content-Type: text/plain; charset=utf-8');
    echo "success\nids: " . implode(',', $insertedIds) . "\npaths: " . implode(',', $movedFiles);
    exit;
} catch (Exception $e) {
    // rollback DB
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // supprimer les fichiers déjà déplacés
    if (!empty($movedFiles)) {
        foreach ($movedFiles as $f) {
            if (file_exists($f)) {
                @unlink($f);
            }
        }
    }
    header('Content-Type: text/plain; charset=utf-8');
    echo 'error: ' . $e->getMessage();
    exit;
}
