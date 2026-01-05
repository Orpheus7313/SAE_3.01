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

// save of old input in session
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

    // if files were uploaded, save their names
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

// helper: show notification and redirect
function notifyAndRedirect($message, $type = 'error', $redirectUrl = '../View/php/depot.php', $delayMs = 8000, $isHtml = false)
{
    //for errors, save old input
    if ($type !== 'success') {
        saveOldInput();
    } else {
        // if success, clear old input
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        unset($_SESSION['old_input']);
    }

    $class = $type === 'success' ? 'notif-success' : 'notif-error';
    echo '<!doctype html><html lang="fr"><head><meta charset="utf-8"><title>Notification</title>';
    echo '<style>.notif{position:fixed;top:20px;right:20px;padding:15px;border-radius:6px;color:#fff;font-family:Arial,Helvetica,sans-serif;z-index:9999;max-width:520px;word-wrap:break-word} .notif-success{background:#4caf50} .notif-error{background:#f44336} .notif ul{margin:8px 0 0 18px;padding:0} .notif li{margin:6px 0;color:#fff}</style>';
    echo '</head><body>';

    if ($isHtml) {
        // message already contains safe HTML fragments (we assume caller escaped parts)
        echo '<div class="notif ' . $class . '">' . $message . '</div>';
    } else {
        // échappe d'abord le message pour éviter toute injection, puis convertit les sauts de ligne en <br>
        $safeMsg = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        echo '<div class="notif ' . $class . '">' . nl2br($safeMsg) . '</div>';
    }

    echo '<script>setTimeout(function(){window.location.href="' . addslashes($redirectUrl) . '";},' . (int)$delayMs . ')</script>';
    echo '</body></html>';
    exit;
}

// root upload directory
$uploadsRoot = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR;
if (!is_dir($uploadsRoot)) {
    if (!mkdir($uploadsRoot, 0775, true) && !is_dir($uploadsRoot)) {
        // replace text output with notification + redirect
        notifyAndRedirect('Impossible de créer le dossier d\'upload: ' . $uploadsRoot, 'error');
    }
}
//We dont use idAbsence from the form anymore. We upload based on dates and logged in user.
$userId = $_SESSION['user_id'] ?? null;
if ($userId === null) {
    header('Location: ../View/php/depot.php');
    die();
}

// Create a directory for each user to avoid name collisions
$safeUser = preg_replace('/[^a-zA-Z0-9_\-]/', '_', (string)$userId);
$uploadDir = $uploadsRoot . 'user_' . $safeUser . DIRECTORY_SEPARATOR;
if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
        // Remplacer la sortie textuelle par une notification + redirection
        notifyAndRedirect('Impossible de créer le dossier d\'upload pour l\'utilisateur: ' . $uploadDir, 'error');
    }
}
//retrieve and sanitize inputs to avoid malicious data.
$startTimestamp = filter_input(INPUT_POST, 'start-date', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$endTimestamp = filter_input(INPUT_POST, 'end-date', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$motif = filter_input(INPUT_POST, 'motif', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$commentaire = filter_input(INPUT_POST, 'commentaire', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

// Normalize datetime-local inputs (browser sends e.g. 2024-02-21T10:49)
function normalize_datetime_local_input(?string $raw): ?string
{
    if ($raw === null || trim($raw) === '') return null;
    // replace T with space
    $s = str_replace('T', ' ', trim($raw));

    // Try parsing with and without seconds
    $formats = ['Y-m-d H:i', 'Y-m-d H:i:s'];
    foreach ($formats as $fmt) {
        $dt = DateTime::createFromFormat($fmt, $s);
        if ($dt !== false) {
            return $dt->format('Y-m-d H:i:s');
        }
    }

    // Last resort: attempt generic strtotime
    $ts = strtotime($s);
    if ($ts !== false) {
        return date('Y-m-d H:i:s', $ts);
    }

    return null;
}

$startTimestamp = normalize_datetime_local_input($startTimestamp);
$endTimestamp = normalize_datetime_local_input($endTimestamp);

// If date parsing failed, notify user and keep old inputs
if ($startTimestamp === null || $endTimestamp === null) {
    notifyAndRedirect('Format de date invalide ou incomplet. Veuillez vérifier les dates et heures.', 'error');
}

$enableBrowserDebug = filter_input(INPUT_POST, 'enable-browser-debug', FILTER_SANITIZE_NUMBER_INT) == 1;
$enableServerDebug = filter_input(INPUT_POST, 'enable-server-debug', FILTER_SANITIZE_NUMBER_INT) == 1;

// normalize the $_FILES array to a consistent format
function normalize_files_array($filePost)
{
    $files = [];
    //case where field is a single entry (non-array)
    if (!isset($filePost['name'])) {
        return [];
    }

    if (!is_array($filePost['name'])) {
        //unique input : check that a file was actually provided
        if (empty($filePost['name']) || (isset($filePost['error']) && $filePost['error'] === UPLOAD_ERR_NO_FILE)) {
            return [];
        }
        $files[] = $filePost;
        return $files;
    }
    // case where field is multiple : check each entry and add only valid files
    $count = count($filePost['name']);
    for ($i = 0; $i < $count; $i++) {
        $name = $filePost['name'][$i] ?? '';
        $error = $filePost['error'][$i] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_NO_FILE) {
            continue; // no file selected for this entry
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

//fetch uploaded files if set
$files = [];
if (isset($_FILES['file-upload'])) {
    $files = normalize_files_array($_FILES['file-upload']);
    // Deduplicate server-side by name+size to protect against duplicate inputs
    $seen = [];
    $unique = [];
    foreach ($files as $f) {
        $key = ($f['name'] ?? '') . '|' . ($f['size'] ?? 0);
        if (isset($seen[$key])) continue;
        $seen[$key] = true;
        $unique[] = $f;
    }
    $files = $unique;
}

// Optional server-side debug logging to inspect received files
if (isset($enableServerDebug) && $enableServerDebug) {
    $names = array_map(function($f){ return $f['name'] ?? ''; }, $files);
    error_log('DEBUG upload_justificatif received files count=' . count($files) . ' names=' . json_encode($names));
}

// limit number of files allowed (max 3)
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
    // Produce a safely escaped JS string that will be parsed in the browser
    $safeJsString = json_encode($debugPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    echo '<script>try{console.log(JSON.parse(' . $safeJsString . '));}catch(e){console.error("debug parse error", e); console.log(' . $safeJsString . ');} </script>';
    echo '<pre>Les données ont été loggées dans la console du navigateur.</pre>';
    echo '</body></html>';
    exit;
}

// authorized parameters
$allowedTypes = [
    'application/pdf',
    'image/jpeg',
    'image/png',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
];
$allowedExts = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];
$maxSize = 2 * 1024 * 1024; // 2 Mo

// Prepare array for tracking moved files and inserted IDs
$movedFiles = [];
$insertedIds = [];

// DDB operations
try {
    $data = new JustificatifData($pdo);
    $absences = new AbsencesData($pdo);

    // fetch absence IDs between the provided dates for the user
    $idsBetween = $absences->getAbsenceIdsByStudentBetweenDates((int)$userId, $startTimestamp, $endTimestamp);
    error_log('upload_justificatif: userId=' . $userId . ' start=' . $startTimestamp . ' end=' . $endTimestamp . ' idsBetween_count=' . count($idsBetween) . ' ids=' . json_encode($idsBetween));
    // if no absences found between those dates , we didn't  create justificative in database
    if (empty($idsBetween)) {
        notifyAndRedirect('Aucune absence trouvée entre ces dates; le justificatif n\'a pas été enregistré.', 'error');
    }

    // start operation only if none started
    $startedTx = false;
    if ($pdo->inTransaction() === false) {
        $pdo->beginTransaction();
        $startedTx = true;
    }
    // if files are provided, create one justificatif per file, else create an empty justificatif
    if (!empty($files)) {
        // collect file metadata for single insert
        $fileEntries = [];

        // validate & move each uploaded file, track moved files for cleanup on error
        foreach ($files as $file) {
            // ignore inputs where no file was selected (extra safety)
            if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            // check files per file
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

            $fileTmpPath = $file['tmp_name'] ?? null;
            $fileName = basename($file['name'] ?? '');
            $fileSize = $file['size'] ?? 0;
            $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            if (empty($fileTmpPath) || !is_uploaded_file($fileTmpPath)) {
                throw new \Exception('Le fichier temporaire n\'a pas été reçu via HTTP POST.');
            }

            $fileType = null;
            if (function_exists('finfo_open')) {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                if ($finfo) {
                    $detected = finfo_file($finfo, $fileTmpPath);
                    if ($detected !== false) {
                        $fileType = $detected;
                    }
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

            // place file with unique name in the matching user directory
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

            // track moved file for cleanup in case of error
            $movedFiles[] = $destPath;
            // track relative path for DB
            $relativePath = 'uploads/user_' . $safeUser . '/' . $newFileName;

            // add entry describing the file for a single DB insert
            $fileEntries[] = [
                'original_name' => $fileName,
                'stored_name' => $newFileName,
                'relative_path' => $relativePath,
                'size' => $fileSize,
                'mime' => $fileType,
                'extension' => $fileExt,
            ];
        }

        if (empty($fileEntries)) {
            // no valid files after processing
            throw new \Exception('Aucun fichier valide trouvé après traitement.');
        }

        // insert a single justificatif with the array of files
        $insertedId = $data->insertJustificatif(null, $startTimestamp, $endTimestamp, $motif, $commentaire, $fileEntries);

        if (empty($insertedId) || !is_numeric($insertedId)) {
            throw new \Exception('Insertion du justificatif en base a échoué ou n\'a pas retourné d\'identifiant.');
        }

        $insertedIds[] = (int)$insertedId;

        // link to absences found between those dates (if any)
        if (!empty($idsBetween)) {
            $linked = $absences->linkJustificatifToMultipleAbsences((int)$insertedId, $idsBetween);
            if ($linked <= 0) {
                error_log('Aucun lien créé pour justificatif ' . $insertedId);
            }

            // fetch evaluations for these absences to notify the student
            $evalsByAbs = $absences->getEvaluationsForAbsenceIds($idsBetween);
            error_log('upload_justificatif: evaluations via absences result=' . json_encode($evalsByAbs));

            // Fallback: if none found via absences, try to find evaluations occurring in the provided date range
            if (empty($evalsByAbs)) {
                error_log('Aucun contrôle trouvé lié aux absences (ids: ' . implode(',', $idsBetween) . '). Tentative par plage de dates.');
                $fb = $absences->getEvaluationsInDateRange($startTimestamp, $endTimestamp);
                error_log('upload_justificatif: fallback evaluations by date range=' . json_encode($fb));
                if (!empty($fb)) {
                    $evalsByAbs = ['_fallback' => ['absence_ids' => [], 'evaluations' => $fb]];
                }
            }
        } else {
            $evalsByAbs = [];
        }
    } else {
        // no files provided, create an empty justificatif (same as before)
        $insertedId = $data->insertJustificatif(null, $startTimestamp, $endTimestamp, $motif, $commentaire, []);
        if (empty($insertedId) || !is_numeric($insertedId)) {
            throw new \Exception('Insertion du justificatif en base a échoué ou n\'a pas retourné d\'identifiant.');
        }
        $insertedIds[] = (int)$insertedId;

        if (!empty($idsBetween)) {
            $linked = $absences->linkJustificatifToMultipleAbsences((int)$insertedId, $idsBetween);
            if ($linked <= 0) {
                error_log('Aucun lien créé pour justificatif ' . $insertedId);
            }
        }
        // also attempt to fetch evaluations (fallback) when no files branch
        if (!empty($idsBetween)) {
            $evalsByAbs = $absences->getEvaluationsForAbsenceIds($idsBetween);
            error_log('upload_justificatif: evaluations via absences (no-files branch) result=' . json_encode($evalsByAbs));
            if (empty($evalsByAbs)) {
                error_log('Aucun contrôle trouvé lié aux absences (ids: ' . implode(',', $idsBetween) . ') après insertion sans fichier. Tentative par plage de dates.');
                $fb = $absences->getEvaluationsInDateRange($startTimestamp, $endTimestamp);
                error_log('upload_justificatif: fallback evaluations by date range (no-files)=' . json_encode($fb));
                if (!empty($fb)) {
                    $evalsByAbs = ['_fallback' => ['absence_ids' => [], 'evaluations' => $fb]];
                }
            }
        } else {
            $evalsByAbs = [];
        }
    }

    // commit only if we started the transaction
    if ($startedTx && $pdo->inTransaction()) {
        $pdo->commit();
    }

    // Merge evaluations found by date-range fallback as an extra source so we don't miss any contrôles
    if (!isset($evalsByAbs) || !is_array($evalsByAbs)) {
        $evalsByAbs = [];
    }
    $rangeEvals = $absences->getEvaluationsInDateRange($startTimestamp, $endTimestamp);
    error_log('upload_justificatif: merged rangeEvals=' . json_encode($rangeEvals));
    if (!empty($rangeEvals)) {
        // add under a special key if not already present
        $evalsByAbs['_range'] = ['absence_ids' => [], 'evaluations' => $rangeEvals];
    }

    // send confirmation mail to user(with PHPMailer)
    try {
        // fetch user info from base (name, firstname, email)
        $stmt = $pdo->prepare('SELECT nom, prenom, email FROM users WHERE id_user = :id');
        $stmt->execute(['id' => $userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            $nom = $user['nom'] ?? '';
            $prenom = $user['prenom'] ?? '';
            $email = $user['email'] ?? null;
            //prepare email HTML content avoiding $this-> (procedural context)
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
            //path to logo (from Representation, images is at root)
            $logoPath = realpath(__DIR__ . '/../images/UPHF_logo.png');
            //prepare Mail object and send only if we have an email
            if ($email !== null && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $mailObj = new Mail($pdo);
                $mailObj->to($email)->subject("Enregistrement de l'absence confirmée")->body($html);
                if ($logoPath && file_exists($logoPath)) {
                    $mailObj->attachImage($logoPath, 'uphf_logo');
                }
                //error_log("Envoi du mail à $email");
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
        echo json_encode(['status' => 'success', 'ids' => $insertedIds, 'paths' => $movedFiles, 'evaluations' => $evalsByAbs], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        exit;
    }
    //Replace text output with notification + redirect to depot.php

    // build notification message including evaluations found
    $notifMsg = 'Le justificatif a été enregistré avec succès.';
    if (!empty($evalsByAbs)) {
        $notifMsg .= ' Attention : des évaluations ont lieu pendant vos absences : ';
        $flatten = [];
        $seen = [];
        foreach ($evalsByAbs as $aid => $entry) {
            if (!isset($entry['evaluations']) || !is_array($entry['evaluations'])) continue;
            foreach ($entry['evaluations'] as $ev) {
                $matiere = trim((string)($ev['matiere'] ?? 'Cours'));
                $date = isset($ev['date_debut']) && $ev['date_debut'] ? date('d/m/Y', strtotime($ev['date_debut'])) : 'Date inconnue';
                $label = $matiere . ' — ' . $date; // matière — date
                if (!isset($seen[$label])) {
                    $seen[$label] = true;
                    $flatten[] = $label;
                }
            }
        }
        if (!empty($flatten)) {
            // build an escaped HTML list so each évaluation apparaisse sur sa propre ligne
            $items = array_map(function($label){ return '<li>' . htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</li>'; }, $flatten);
            $notifHtml = 'Le justificatif a été enregistré avec succès.' . '<br><strong>Attention : des évaluations ont lieu pendant vos absences :</strong><br><ul>' . implode('', $items) . '</ul>';
            // use the HTML-mode notify which will not escape the already-escaped fragments
            notifyAndRedirect($notifHtml, 'success', '../View/php/depot.php', 8000, true);
            exit;
        } else {
            // fallback small message if format unexpected
            $notifMsg .= ' (détails disponibles dans votre historique).';
        }
    }

    // if we reach here, send a regular escaped notification (no evaluations list was available)
    notifyAndRedirect($notifMsg, 'success', '../View/php/depot.php', 8000, false);
    exit;
} catch (Exception $e) {
    //rollback DB only if we started the transaction

    if (isset($pdo) && isset($startedTx) && $startedTx && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    //delete any moved files to avoid orphan files
    if (!empty($movedFiles)) {
        foreach ($movedFiles as $f) {
            if (file_exists($f)) {
                @unlink($f);
            }
        }
    }
    //replace error text ouput with notification + redirect
    notifyAndRedirect('Erreur: ' . $e->getMessage(), 'error');
    exit;
}
