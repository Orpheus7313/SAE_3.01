<?php
declare(strict_types=1);

require_once __DIR__ . '/utils/SecurityHeaders.php';
SecurityHeaders::configureSecureSession();
SecurityHeaders::applySecurityHeaders();

require_once __DIR__ . '/utils/csrf.php';
require_once __DIR__ . '/../Model/userData.php';
require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/loginAttempts.php';
require_once __DIR__ . '/utils/RateLimiter.php';

const HCAPTCHA_SECRET = 'votre_secret_hcaptcha';
$loginUrl = '/connexion';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $loginUrl);
    exit;
}

try {
    $bdd = Bdd::getInstance();
    $pdo = $bdd->getConnection();

    // ── 1. RATE LIMITING PAR IP (Protection immédiate) ──
    $rateLimiter = new RateLimiter($pdo);
    $clientIp    = RateLimiter::clientIp();

    $ipCheck = $rateLimiter->checkLoginIp($clientIp);
    if ($ipCheck['blocked']) {
        $_SESSION['flash'] = [
            'type'    => 'error',
            'text'    => 'Trop de tentatives depuis votre adresse. Réessayez dans ' . $ipCheck['seconds'] . ' secondes.',
        ];
        header('Location: ' . $loginUrl);
        exit;
    }

    // ── 2. VÉRIFICATION CSRF ──
    if (!csrf_validate(csrf_post_token(), 'login_form')) {
        $rateLimiter->recordFailedLogin($clientIp); // Enregistré !
        $_SESSION['flash'] = ['type' => 'error', 'text' => 'Requête invalide, veuillez réessayer.'];
        header('Location: ' . $loginUrl);
        exit;
    }

    // ── 3. SANITIZATION ──
    $username = filter_input(INPUT_POST, 'username', FILTER_SANITIZE_SPECIAL_CHARS) ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $rateLimiter->recordFailedLogin($clientIp);
        $_SESSION['flash'] = ['type' => 'error', 'text' => 'Veuillez remplir tous les champs.'];
        header('Location: ' . $loginUrl);
        exit;
    }

    // ── 4. VÉRIFICATION HCAPTCHA ──
    $hcaptchaToken = $_POST['h-captcha-response'] ?? '';
    if (empty($hcaptchaToken)) {
        $rateLimiter->recordFailedLogin($clientIp);
        $_SESSION['flash'] = ['type' => 'error', 'text' => 'Veuillez compléter le captcha.'];
        header('Location: ' . $loginUrl);
        exit;
    }

    $verify = file_get_contents('https://hcaptcha.com/siteverify', false, stream_context_create([
        'http' => [
            'method'  => 'POST',
            'header'  => 'Content-Type: application/x-www-form-urlencoded',
            'content' => http_build_query(['secret' => HCAPTCHA_SECRET, 'response' => $hcaptchaToken]),
        ],
    ]));
    $result = json_decode($verify, true);

    if (!$result || !$result['success']) {
        $rateLimiter->recordFailedLogin($clientIp);
        $_SESSION['flash'] = ['type' => 'error', 'text' => 'Captcha invalide.'];
        header('Location: ' . $loginUrl);
        exit;
    }

    // ── 5. AUTHENTIFICATION ──
    $repo = new UserData($pdo);
    $user = $repo->loginUser($username, $password);

    if (!$user) {
        // Optionnel : tu peux aussi utiliser LoginAttempts pour bloquer spécifiquement le compte utilisateur
        $rateLimiter->recordFailedLogin($clientIp);
        $_SESSION['flash'] = ['type' => 'error', 'text' => 'Identifiant ou mot de passe incorrect.'];
        header('Location: ' . $loginUrl);
        exit;
    }

    // ── 6. CONNEXION RÉUSSIE ──
    $rateLimiter->resetLoginIp($clientIp); // On nettoie la table rate_limit pour cette IP

    session_regenerate_id(true);
    $_SESSION['user_id']  = $user->getId();
    $_SESSION['username'] = $user->getIdentifiant();

    header('Location: /accueil');
    exit;

} catch (Throwable $e) {
    error_log($e->getMessage());
    $_SESSION['flash'] = ['type' => 'error', 'text' => 'Une erreur interne est survenue.'];
    header('Location: ' . $loginUrl);
    exit;
}