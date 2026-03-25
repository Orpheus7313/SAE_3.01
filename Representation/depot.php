<?php
declare(strict_types=1);

require_once __DIR__ . '/../Model/AbsencesData.php';
require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/Mail.php';
require_once __DIR__ . '/utils/verify_connexion.php';

$bdd          = Bdd::getInstance();
$pdo          = $bdd->getConnection();
$absencesData = new AbsencesData($pdo);
$absences     = $absencesData->getAbsencesByStudentId($_SESSION['user_id']);

$success = false;

// ─────────────────────────────────────────────
// Envoi du récapitulatif — vérification CSRF
// ─────────────────────────────────────────────
if (isset($_GET['send_recap']) && (string)$_GET['send_recap'] === '1') {
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_GET['csrf_token'] ?? '')) {
        http_response_code(403);
        $_SESSION['flash'] = ['type' => 'error', 'text' => 'Requête invalide.'];
        header('Location: ' . ($_SERVER['SCRIPT_NAME'] ?? '/index.php') . '?route=rep/depot');
        exit;
    }
    $mailRecap = new Mail($pdo);
    try {
        $success = $mailRecap->envoyerRecapitulatif($_SESSION['user_id']);
    } catch (\PHPMailer\PHPMailer\Exception $e) {

    }
}

require __DIR__ . '/../View/php/depot.php';