<?php
declare(strict_types=1);

require_once __DIR__ . '/../Model/userData.php';
require_once __DIR__ . '/../Model/Bdd.php';

// login.php is the authentication endpoint and must NOT require verify_connexion (public endpoint)
// Start session for CSRF and flash handling
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Build front-controller login URL for redirects
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$loginUrl = $scriptName . '?route=connexion';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $loginUrl);
    exit;
}

// Vérification CSRF
if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
    $_SESSION['flash'] = ['type' => 'error', 'text' => 'Requête invalide, veuillez réessayer.'];
    header('Location: ' . $loginUrl);
    exit;
}
unset($_SESSION['csrf_token']);

// ─────────────────────────────────────────────
// Brute-force : fenêtre glissante de 15 minutes
// ─────────────────────────────────────────────
$now          = time();
$attempts     = $_SESSION['login_attempts']      ?? 0;
$firstAttempt = $_SESSION['login_first_attempt'] ?? $now;

// Réinitialiser si la fenêtre de 15 min est expirée
if (($now - $firstAttempt) > 15 * 60) {
    $attempts     = 0;
    $firstAttempt = $now;
}

$attempts++;
$_SESSION['login_attempts']      = $attempts;
$_SESSION['login_first_attempt'] = $firstAttempt;

if ($attempts > 5) {
    $waitMinutes = (int) ceil((15 * 60 - ($now - $firstAttempt)) / 60);
    $_SESSION['flash'] = [
        'type' => 'error',
        'text' => "Trop de tentatives. Réessayez dans {$waitMinutes} minute(s).",
    ];
    header('Location: ' . $loginUrl);
    exit;
}

if (empty($_POST['username']) || empty($_POST['password'])) {
    $_SESSION['flash'] = ['type' => 'error', 'text' => 'Veuillez remplir tous les champs.'];
    header('Location: ' . $loginUrl);
    exit;
}

// Authentification
$bdd  = Bdd::getInstance();
$pdo  = $bdd->getConnection();
$repo = new UserData($pdo);
$user = $repo->loginUser($_POST['username'], $_POST['password']);

if (!$user) {
    $_SESSION['flash'] = ['type' => 'error', 'text' => 'Identifiant ou mot de passe incorrect.'];
    header('Location: ' . $loginUrl);
    exit;
}

// Connexion réussie
session_regenerate_id(true);
$_SESSION['login_attempts'] = 0;
$_SESSION['CREATED']        = time();
$_SESSION['LAST_ACTIVITY']  = time();
$_SESSION['user_id']        = $user->getId();
$_SESSION['username']       = $user->getIdentifiant();
$_SESSION['prenom']         = $user->getPrenom();
$_SESSION['role']           = $user->getRole();

// Determine redirect after login: prefer stored path (from verify_connexion), otherwise use front controller accueil
$redirect = $_SESSION['redirect_after_login'] ?? null;
unset($_SESSION['redirect_after_login']);
if (empty($redirect)) {
    $redirect = $scriptName . '?route=accueil';
}

header('Location: ' . $redirect);
exit;
