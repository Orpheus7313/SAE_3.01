<?php
declare(strict_types=1);

require_once __DIR__ . '/utils/verify_connexion.php';

$scriptName = $_SERVER['SCRIPT_NAME'] ?? '/index.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $scriptName . '?route=accueil');
    exit;
}

// Vérification CSRF
if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
    header('Location: ' . $scriptName . '?route=accueil');
    exit;
}

if (($_POST['btn'] ?? '') === 'logout') {
    $_SESSION['flash'] = ['type' => 'warning', 'text' => 'Vous avez été déconnecté.'];
    _destroySession();
    header('Location: ' . $scriptName . '?route=connexion');
    exit;
}

header('Location: ' . $scriptName . '?route=accueil');
exit;