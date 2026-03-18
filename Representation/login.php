<?php
declare(strict_types=1);

require_once __DIR__ . '/../Model/userData.php';
require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/loginAttempts.php';
require_once __DIR__ . '/../utils/helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => true,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    ini_set('session.use_only_cookies', '1');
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
    // Sanitize des inputs
    // ─────────────────────────────────────────────
    $username    = filter_input(INPUT_POST, 'username',    FILTER_SANITIZE_SPECIAL_CHARS) ?? '';
    $fingerprint = filter_input(INPUT_POST, 'fingerprint', FILTER_SANITIZE_SPECIAL_CHARS) ?? '';
    $password    = filter_input(INPUT_POST, 'password',    FILTER_DEFAULT)                ?? '';
    $ip          = getClientIp();

    // ─────────────────────────────────────────────
    // Brute-force par username + fingerprint + IP
    // ─────────────────────────────────────────────
    $window      = 15 * 60;
    $maxTries    = 5;
    $attemptRepo = new LoginAttempts($pdo);

    $attemptRepo->cleanExpired($window);
    $row = $attemptRepo->getByAny($username, $fingerprint, $ip);

    if ($row && $row['attempts'] >= $maxTries) {
        $remaining = (int) ($window - (time() - $row['first']));
        $_SESSION['flash'] = [
            'type'    => 'error',
            'text'    => 'Trop de tentatives. Réessayez dans',
            'seconds' => max(0, $remaining),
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
    if (empty($username) || empty($password)) {
        $_SESSION['flash'] = ['type' => 'error', 'text' => 'Veuillez remplir tous les champs.'];
        header('Location: ' . $loginUrl);
        exit;
    }

    // ─────────────────────────────────────────────
    // Authentification
    // ─────────────────────────────────────────────
    $repo = new UserData($pdo);
    $user = $repo->loginUser($username, $password);

    if (!$user) {
        $attemptRepo->increment($username, $fingerprint, $ip, $row);
        $_SESSION['flash'] = ['type' => 'error', 'text' => 'Identifiant ou mot de passe incorrect.'];
        header('Location: ' . $loginUrl);
        exit;
    }

    // ─────────────────────────────────────────────
    // Connexion réussie
    // ─────────────────────────────────────────────
    $attemptRepo->reset($username, $fingerprint, $ip);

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