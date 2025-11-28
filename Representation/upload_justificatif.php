<?php
global $bdd;
global $pdo;
session_start();

// Correction des chemins d'inclusion (chemins relatifs depuis Representation)
require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/JustificatifData.php';
require_once __DIR__ . '/../Model/AbsencesData.php';
require_once __DIR__ . '/../Model/Mail.php';
$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

// Sauvegarde des valeurs du formulaire dans la session pour préremplissage en cas d'erreur
function saveOldInput()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $old = [];
    $old['start-date'] = $_POST['start-date'] ?? '';
    $old['end-date'] = $_POST['end-date'] ?? '';
    $old['motif'] = $_POST['motif'] ?? '';
    $old['commentaire'] = $_POST['commentaire'] ?? '';

    // Si des fichiers ont été envoyés, conserver seulement leurs noms (ne pas conserver les binaires)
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
    $old['file_names'] = $fileNames;

    $_SESSION['old_input'] = $old;
}

// helper: affiche une petite notification puis redirige vers la page de dépôt
function notifyAndRedirect($message, $type = 'error', $redirectUrl = '../View/php/depot.php', $delayMs = 2500)
{
    // Pour les erreurs, sauvegarde l'ancien formulaire
    if ($type !== 'success') {
        saveOldInput();
    } else {
        // si succès, on efface le contenu sauvegardé
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        unset($_SESSION['old_input']);
    }

    $safeMsg = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $class = $type === 'success' ? 'notif-success' : 'notif-error';
    echo '<!doctype html><html lang="fr"><head><meta charset="utf-8"><title>Notification</title>';
    echo '<style>.notif{position:fixed;top:20px;right:20px;padding:15px;border-radius:6px;color:#fff;font-family:Arial,Helvetica,sans-serif;z-index:9999} .notif-success{background:#4caf50} .notif-error{background:#f44336}</style>';
    echo '</head><body>';
    echo '<div class="notif ' . $class . '">' . $safeMsg . '</div>';
    echo '<script>setTimeout(function(){window.location.href="' . addslashes($redirectUrl) . '";},' . (int)$delayMs . ')</script>';
    echo '</body></html>';
    exit;
}

// Racine du dossier uploads
$uploadsRoot = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR;
if (!is_dir($uploadsRoot)) {
    if (!mkdir($uploadsRoot, 0775, true) && !is_dir($uploadsRoot)) {
        // Remplacer la sortie textuelle par une notification + redirection
        notifyAndRedirect('Impossible de créer le dossier d\'upload: ' . $uploadsRoot, 'error');
    }
}

// On n'utilise plus idAbsence provenant du formulaire. On dépose à partir des dates et de l'utilisateur connecté.
$userId = $_SESSION['user_id'] ?? null;
if ($userId === null) {
    header('Location: ../View/php/depot.php');
    die();
}

// Créer un sous-dossier par utilisateur pour éviter collisions
$safeUser = preg_replace('/[^a-zA-Z0-9_\-]/', '_', (string)$userId);
$uploadDir = $uploadsRoot . 'user_' . $safeUser . DIRECTORY_SEPARATOR;
if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
        // Remplacer la sortie textuelle par une notification + redirection
        notifyAndRedirect('Impossible de créer le dossier d\'upload pour l\'utilisateur: ' . $uploadDir, 'error');
    }
}

$startTimestamp = filter_input(INPUT_POST, 'start-date', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$endTimestamp = filter_input(INPUT_POST, 'end-date', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$motif = filter_input(INPUT_POST, 'motif', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$commentaire = filter_input(INPUT_POST, 'commentaire', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

$enableBrowserDebug = filter_input(INPUT_POST, 'enable-browser-debug', FILTER_SANITIZE_NUMBER_INT) == 1;
$enableServerDebug = filter_input(INPUT_POST, 'enable-server-debug', FILTER_SANITIZE_NUMBER_INT) == 1;

// Normaliser $_FILES quand multiple (file-upload[])
function normalize_files_array($filePost)
{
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

// Limiter le nombre de fichiers (par exemple 3)
$maxFiles = 3;
if (count($files) > $maxFiles) {
    notifyAndRedirect('Trop de fichiers envoyés (max ' . $maxFiles . ').', 'error');
}

if ($enableBrowserDebug) {
    $debugPayload = json_encode([
        'post' => $_POST,
        'files' => array_map(function ($f) {
            return [
                'name' => $f['name'] ?? null,
                'type' => $f['type'] ?? null,
                'size' => $f['size'] ?? null,
                'error' => $f['error'] ?? null
            ];
        }, $files)
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="fr"><head><meta charset="utf-8"></head><body>';
    echo '<script>console.log(' . $debugPayload . ')</script>';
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
    $data = new JustificatifData($pdo);
    $absences = new AbsencesData($pdo);

    // Récupérer les absences entre dates pour l'utilisateur (peut être vide)
    $idsBetween = $absences->getAbsenceIdsByStudentBetweenDates((int)$userId, $startTimestamp, $endTimestamp);

    // Si aucune absence trouvée entre ces dates, on ne crée pas de justificatif en base
    if (empty($idsBetween)) {
        // Ne pas démarrer de transaction, ne pas déplacer de fichiers
        notifyAndRedirect('Aucune absence trouvée entre ces dates; le justificatif n\'a pas été enregistré.', 'error');
    }

    // Démarrer transaction seulement si aucune n'est active
    $startedTx = false;
    if ($pdo->inTransaction() === false) {
        $pdo->beginTransaction();
        $startedTx = true;
    }

    // Si des fichiers sont fournis, on crée un justificatif par fichier, sinon un justificatif vide
    if (!empty($files)) {
        foreach ($files as $file) {
            // Ignorer les entrées où aucun fichier n'a été sélectionné (sécurité additionnelle)
            if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            // Vérifications fichier par fichier
            $fileError = $file['error'];
            if ($fileError === UPLOAD_ERR_NO_FILE) {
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
                    // finfo_close($finfo);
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

            // Déplacer dans le dossier spécifique à l'utilisateur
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

            // Stocker chemin relatif en base (par ex. uploads/user_<id>/file.pdf)
            $relativePath = 'uploads/user_' . $safeUser . '/' . $newFileName;

            // Insérer en base (un enregistrement par fichier). On suppose que insertJustificatif retourne l'id.
            $insertedId = $data->insertJustificatif(null, $startTimestamp, $endTimestamp, $motif, $commentaire, $newFileName, $relativePath);

            if (empty($insertedId) || !is_numeric($insertedId)) {
                throw new \Exception('Insertion du justificatif en base a échoué ou n\'a pas retourné d\'identifiant.');
            }

            $insertedIds[] = (int)$insertedId;

            // Lier à toutes les absences trouvées entre les dates (si existantes)
            if (!empty($idsBetween)) {
                $linked = $absences->linkJustificatifToMultipleAbsences((int)$insertedId, $idsBetween);
                if ($linked <= 0) {
                    error_log('Aucun lien créé pour justificatif ' . $insertedId);
                }
            }
        }
    } else {
        // Aucun fichier fourni: créer un justificatif vide
        $insertedId = $data->insertJustificatif(null, $startTimestamp, $endTimestamp, $motif, $commentaire, '', '');
        if (empty($insertedId) || !is_numeric($insertedId)) {
            throw new \Exception('Insertion du justificatif en base a échoué ou n\'a pas retourné d\'identifiant.');
        }
        $insertedIds[] = (int)$insertedId;

        // Lier aux absences trouvées (si existantes)
        if (!empty($idsBetween)) {
            $linked = $absences->linkJustificatifToMultipleAbsences((int)$insertedId, $idsBetween);
            if ($linked <= 0) {
                error_log('Aucun lien créé pour justificatif ' . $insertedId);
            }
        }
    }

    // Commit si on a démarré la transaction
    if ($startedTx && $pdo->inTransaction()) {
        $pdo->commit();
    }

    // Envoi du mail (sécurisé si PHPMailer manquant)
    try {
        // Récupération des informations utilisateur depuis la base (nom, prenom, email)
        $stmt = $pdo->prepare('SELECT nom, prenom, email FROM users WHERE id_user = :id');
        $stmt->execute(['id' => $userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            $nom = $user['nom'] ?? '';
            $prenom = $user['prenom'] ?? '';
            $email = $user['email'] ?? null;

            // Préparer le HTML de mail en évitant l'utilisation de $this-> (contexte procédural)
            $html = '<html><meta charset="UTF-8"><head><title>Justificatif d\'absence</title></head><body>' .
                '<h3>Voici un récapitulatif de votre justificatif d\'absence :</h3>' .
                '<span> <strong> Nom : </strong> ' . htmlspecialchars($nom) . ' </span><br>' .
                '<span> <strong> Prénom : </strong> ' . htmlspecialchars($prenom) . ' </span><br>' .
                '<span> <strong> Date de début : </strong> ' . htmlspecialchars($startTimestamp) . ' </span><br>' .
                '<span> <strong> Date de fin : </strong> ' . htmlspecialchars($endTimestamp) . ' </span><br>' .
                '<span> <strong> Motif : </strong> ' . htmlspecialchars($motif) . ' </span><br>' .
                '<span> <strong> Commentaire : </strong> ' . htmlspecialchars($commentaire) . ' </span><br>' .
                '<hr><div style="text-align:center;color:#888;margin-top:20px;">' .
                '<span>Université Polytechnique Hauts-de-France</span><br>' .
                '<span>Cet e-mail a été généré automatiquement par l\'Université Polytechnique Hauts-de-France.</span>' .
                '</div></body></html>';

            // Chemin vers le logo (depuis Representation, images est à la racine)
            $logoPath = realpath(__DIR__ . '/../images/UPHF_logo.png');

            // Préparer l'objet Mail et envoyer seulement si on a une adresse
            if ($email !== null && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $mailObj = new Mail($pdo);
                $mailObj->to($email)->subject("Enregistrement de l'absence confirmée")->body($html);
                if ($logoPath && file_exists($logoPath)) {
                    $mailObj->attachImage($logoPath, 'uphf_logo');
                }
                $sent = $mailObj->send();
                if ($sent) {
                    error_log("Mail justificatif envoyé à $email");
                } else {
                    error_log("Erreur lors de l'envoi du mail au $email");
                }
            } else {
                error_log('Aucun email valide trouvé pour l\'utilisateur id=' . $userId);
            }
        } else {
            error_log('Utilisateur introuvable pour id=' . $userId . '. Pas d\'envoi de mail.');
        }
    } catch (Exception $e) {
        error_log("Erreur envoi mail justificatif: " . $e->getMessage());
    }

    if ($enableServerDebug) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'success', 'ids' => $insertedIds, 'paths' => $movedFiles], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        exit;
    }

    // Remplacer la sortie textuelle par une notification qui redirige vers la page de dépôt
    notifyAndRedirect('Le justificatif a été enregistré avec succès.', 'success');
    exit;
} catch (Exception $e) {
    // rollback DB seulement si on a démarré la transaction
    if (isset($pdo) && isset($startedTx) && $startedTx && $pdo->inTransaction()) {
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
    // Remplacer l'erreur text/plain par une notification + redirection
    notifyAndRedirect('Erreur: ' . $e->getMessage(), 'error');
    exit;
}
