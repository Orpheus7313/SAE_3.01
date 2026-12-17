<?php
declare(strict_types=1);

require_once __DIR__ . '/../Model/AbsencesData.php';
require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/Mail.php';
require_once __DIR__ . '/utils/csrf.php';

$bdd          = Bdd::getInstance();
$pdo          = $bdd->getConnection();
$absencesData = new AbsencesData($pdo);
$absences     = $absencesData->getAbsencesByStudentId($_SESSION['user_id']);

$success = false;

// ─────────────────────────────────────────────
// Envoi du récapitulatif — vérification CSRF
// ─────────────────────────────────────────────
if (isset($_GET['send_recap']) && (string)$_GET['send_recap'] === '1') {
    $token = isset($_GET['csrf_token']) && is_string($_GET['csrf_token']) ? trim($_GET['csrf_token']) : null;
    if (!csrf_validate($token, 'send_recap_form')) {
        http_response_code(403);
        $_SESSION['flash'] = ['type' => 'error', 'text' => 'Requête invalide.'];
        header('Location: /depot');
        exit;
    }
    $mailRecap = new Mail($pdo);
    try {
        $success = $mailRecap->envoyerRecapitulatif($_SESSION['user_id']);
    } catch (\PHPMailer\PHPMailer\Exception $e) {

    }
}

require __DIR__ . '/../View/php/depot.php';