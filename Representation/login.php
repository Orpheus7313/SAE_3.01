<?php
declare(strict_types=1);

require_once __DIR__ . '/../Model/userData.php';
require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/loginAttempts.php';
require_once __DIR__ . '/../utils/helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$scriptName = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$loginUrl   = $scriptName . '?route=connexion';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $loginUrl);
    exit;
}

try {
    $bdd = Bdd::getInstance();
    $pdo = $bdd->getConnection();

    // ─────────────────────────────────────────────
    // Brute-force côté serveur par IP réelle
    // ─────────────────────────────────────────────
    $ip          = getClientIp();
    $window      = 15 * 60;
    $maxTries    = 5;
    $attemptRepo = new LoginAttempts($pdo);

    $attemptRepo->cleanExpired($window);
    $row = $attemptRepo->getByIp($ip);

    if ($row && $row['attempts'] >= $maxTries) {
        $remainingSeconds = (int) ($window - (time() - $row['first']));
        $_SESSION['flash'] = [
            'type'    => 'error',
            'text'    => 'Trop de tentatives. Réessayez dans',
            'seconds' => max(0, $remainingSeconds),
        ];
        header('Location: ' . $loginUrl);
        exit;
    }

    // ─────────────────────────────────────────────
    // Vérification CSRF
    // ─────────────────────────────────────────────
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        $_SESSION['flash'] = ['type' => 'error', 'text' => 'Requête invalide, veuillez réessayer.'];
        header('Location: ' . $loginUrl);
        exit;
    }
    unset($_SESSION['csrf_token']);

    // ─────────────────────────────────────────────
    // Champs manquants
    // ─────────────────────────────────────────────
    if (empty($_POST['username']) || empty($_POST['password'])) {
        $_SESSION['flash'] = ['type' => 'error', 'text' => 'Veuillez remplir tous les champs.'];
        header('Location: ' . $loginUrl);
        exit;
    }

    // ─────────────────────────────────────────────
    // Authentification
    // ─────────────────────────────────────────────
    $repo = new UserData($pdo);
    $user = $repo->loginUser($_POST['username'], $_POST['password']);

    if (!$user) {
        $attemptRepo->increment($ip, $row);
        $_SESSION['flash'] = ['type' => 'error', 'text' => 'Identifiant ou mot de passe incorrect.'];
        header('Location: ' . $loginUrl);
        exit;
    }

    // ─────────────────────────────────────────────
    // Connexion réussie
    // ─────────────────────────────────────────────
    $attemptRepo->resetByIp($ip);

    session_regenerate_id(true);
    $_SESSION['CREATED']       = time();
    $_SESSION['LAST_ACTIVITY'] = time();
    $_SESSION['user_id']       = $user->getId();
    $_SESSION['username']      = $user->getIdentifiant();
    $_SESSION['prenom']        = $user->getPrenom();
    $_SESSION['role']          = $user->getRole();

    $redirect = $_SESSION['redirect_after_login'] ?? null;
    unset($_SESSION['redirect_after_login']);

    if (empty($redirect)) {
        $redirect = $scriptName . '?route=accueil';
    }

    header('Location: ' . $redirect);
    exit;

} catch (Throwable $e) {
    $_SESSION['flash'] = [
        'type' => 'error',
        'text' => $e->getMessage() . ' dans ' . $e->getFile() . ' ligne ' . $e->getLine(),
    ];
    header('Location: ' . $loginUrl);
    exit;
}