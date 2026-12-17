<?php
declare(strict_types=1);

// 1. Sécurité des sessions et inclusions
require_once __DIR__ . '/utils/SecurityHeaders.php';
SecurityHeaders::configureSecureSession();
SecurityHeaders::applySecurityHeaders();

require_once __DIR__ . '/utils/csrf.php';
require_once __DIR__ . '/../Model/userData.php';
require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/utils/RateLimiter.php';

// Configuration
const HCAPTCHA_SECRET = 'ES_9aac839fdf654715b6b2387444eaeaab';
$loginUrl = '/connexion';

// Protection : On n'accepte que le POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $loginUrl);
    exit;
}

try {
    $pdo = Bdd::getInstance()->getConnection();
    $rateLimiter = new RateLimiter($pdo);
    $clientIp = RateLimiter::clientIp();

    // --- ÉTAPE 1 : VÉRIFICATION DU BANNISSEMENT ---
    $ipCheck = $rateLimiter->checkLoginIp($clientIp);
    if ($ipCheck['blocked']) {
        $_SESSION['flash'] = [
            'type'    => 'error',
            'text'    => 'Trop de tentatives. Réessayez dans ',
            'seconds' => $ipCheck['seconds']
        ];
        header('Location: ' . $loginUrl);
        exit;
    }

    // --- ÉTAPE 2 : VÉRIFICATION CSRF ---
    // Si le token est absent ou faux, on considère ça comme une tentative suspecte
    if (!csrf_validate(csrf_post_token(), 'login_form')) {
        $rateLimiter->recordFailedLogin($clientIp);
        $_SESSION['flash'] = ['type' => 'error', 'text' => 'Session invalide.'];
        header('Location: ' . $loginUrl);
        exit;
    }

    // --- ÉTAPE 3 : VÉRIFICATION HCAPTCHA ---
    $hResponse = $_POST['h-captcha-response'] ?? '';
    if (empty($hResponse)) {
        $rateLimiter->recordFailedLogin($clientIp); // On punit l'absence de captcha
        $_SESSION['flash'] = ['type' => 'error', 'text' => 'Veuillez cocher le captcha.'];
        header('Location: ' . $loginUrl);
        exit;
    }

    // Validation du captcha auprès de hCaptcha
    $verify = file_get_contents('https://hcaptcha.com/siteverify', false, stream_context_create([
        'http' => [
            'method'  => 'POST',
            'header'  => 'Content-Type: application/x-www-form-urlencoded',
            'content' => http_build_query([
                'secret'   => HCAPTCHA_SECRET,
                'response' => $hResponse
            ]),
        ],
    ]));
    $result = json_decode($verify, true);

    if (!$result || !($result['success'] ?? false)) {
        $rateLimiter->recordFailedLogin($clientIp); // On punit un captcha raté
        $_SESSION['flash'] = ['type' => 'error', 'text' => 'Captcha invalide.'];
        header('Location: ' . $loginUrl);
        exit;
    }

    // --- ÉTAPE 4 : IDENTIFICATION ---
    $username = filter_input(INPUT_POST, 'username', FILTER_SANITIZE_SPECIAL_CHARS) ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $rateLimiter->recordFailedLogin($clientIp);
        $_SESSION['flash'] = ['type' => 'error', 'text' => 'Identifiants requis.'];
        header('Location: ' . $loginUrl);
        exit;
    }

    $repo = new UserData($pdo);
    $user = $repo->loginUser($username, $password);

    if (!$user) {
        // MAUVAIS MOT DE PASSE : On incrémente le compteur
        $rateLimiter->recordFailedLogin($clientIp);
        $_SESSION['flash'] = ['type' => 'error', 'text' => 'Identifiant ou mot de passe incorrect.'];
        header('Location: ' . $loginUrl);
        exit;
    }

    // --- ÉTAPE 5 : SUCCÈS ---
    // On réinitialise les tentatives si la connexion réussit
    $rateLimiter->resetLoginIp($clientIp);

    session_regenerate_id(true);
    $_SESSION['user_id']  = $user->getId();
    $_SESSION['username'] = $user->getIdentifiant();
    if (method_exists($user, 'getPrenom')) {
        $_SESSION['prenom'] = (string)$user->getPrenom();
    }
    if (method_exists($user, 'getNom')) {
        $_SESSION['nom'] = (string)$user->getNom();
    }
    $_SESSION['role']     = $user->getRole();

    header('Location: /accueil');
    exit;

} catch (Throwable $e) {
    // En cas de crash BDD ou autre, on ne bloque pas l'utilisateur mais on log l'erreur
    error_log($e->getMessage());
    $_SESSION['flash'] = ['type' => 'error', 'text' => 'Erreur technique.'];
    header('Location: ' . $loginUrl);
    exit;
}