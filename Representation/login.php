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

const HCAPTCHA_SECRET = 'ES_9aac839fdf654715b6b2387444eaeaab';

$loginUrl = '/connexion';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $loginUrl);
    exit;
}

try {
    $bdd = Bdd::getInstance();
    $pdo = $bdd->getConnection();

    // ─────────────────────────────────────────────
    // 1. Rate limiting par IP  ← premier filtre, peu coûteux
    // ─────────────────────────────────────────────
    $rateLimiter = new RateLimiter($pdo);
    $clientIp    = RateLimiter::clientIp();

    $ipCheck = $rateLimiter->checkLoginIp($clientIp);
    if ($ipCheck['blocked']) {
        $_SESSION['flash'] = [
            'type'    => 'error',
            'text'    => 'Trop de tentatives depuis votre adresse. Réessayez dans',
            'seconds' => $ipCheck['seconds'],
        ];
        header('Location: ' . $loginUrl);
        exit;
    }

    // ─────────────────────────────────────────────
    // 2. Vérification CSRF
    // ─────────────────────────────────────────────
    if (!csrf_validate(csrf_post_token(), 'login_form')) {
        $_SESSION['flash'] = ['type' => 'error', 'text' => 'Requête invalide, veuillez réessayer.'];
        header('Location: ' . $loginUrl);
        exit;
    }

    // ─────────────────────────────────────────────
    // 3. Sanitize + validation format
    // ─────────────────────────────────────────────
    $username = filter_input(INPUT_POST, 'username', FILTER_SANITIZE_SPECIAL_CHARS) ?? '';
    $password = filter_input(INPUT_POST, 'password', FILTER_DEFAULT)                ?? '';

    if (empty($username) || empty($password)) {
        $_SESSION['flash'] = ['type' => 'error', 'text' => 'Veuillez remplir tous les champs.'];
        header('Location: ' . $loginUrl);
        exit;
    }

    if (!preg_match('/^[a-zA-Z0-9_\-\.@]{1,50}$/', $username)) {
        $_SESSION['flash'] = ['type' => 'error', 'text' => 'Identifiant invalide.'];
        header('Location: ' . $loginUrl);
        exit;
    }

    // ─────────────────────────────────────────────
    // 4. Vérification hCaptcha
    // ─────────────────────────────────────────────
    $hcaptchaToken = $_POST['h-captcha-response'] ?? '';

    if (empty($hcaptchaToken)) {
        $_SESSION['flash'] = ['type' => 'error', 'text' => 'Veuillez compléter le captcha.'];
        header('Location: ' . $loginUrl);
        exit;
    }

    $verify = file_get_contents('https://hcaptcha.com/siteverify', false, stream_context_create([
        'http' => [
            'method'  => 'POST',
            'header'  => 'Content-Type: application/x-www-form-urlencoded',
            'content' => http_build_query([
                'secret'   => HCAPTCHA_SECRET,
                'response' => $hcaptchaToken,
            ]),
        ],
    ]));

    $result = json_decode($verify, true);

    if (!$result || !$result['success']) {
        $_SESSION['flash'] = ['type' => 'error', 'text' => 'Captcha invalide, veuillez réessayer.'];
        header('Location: ' . $loginUrl);
        exit;
    }

    // ─────────────────────────────────────────────
    // 5. Brute-force par username
    // ─────────────────────────────────────────────
    $window      = 15 * 60;
    $maxTries    = 5;
    $attemptRepo = new LoginAttempts($pdo);

    $attemptRepo->cleanExpired($window);
    $row = $attemptRepo->getByUsername($username);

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
    // 6. Vérification existence username en BDD
    // ─────────────────────────────────────────────
    $repo = new UserData($pdo);
    if (!$repo->usernameExists($username)) {
        // On incrémente l'IP même sur un username inexistant
        // pour éviter l'énumération de comptes par timing
        $rateLimiter->recordFailedLogin($clientIp);
        $_SESSION['flash'] = ['type' => 'error', 'text' => 'Identifiant ou mot de passe incorrect.'];
        header('Location: ' . $loginUrl);
        exit;
    }

    // ─────────────────────────────────────────────
    // 7. Authentification
    // ─────────────────────────────────────────────
    $user = $repo->loginUser($username, $password);

    if (!$user) {
        $attemptRepo->upsert($username);
        $rateLimiter->recordFailedLogin($clientIp); // ← incrément IP
        $_SESSION['flash'] = ['type' => 'error', 'text' => 'Identifiant ou mot de passe incorrect.'];
        header('Location: ' . $loginUrl);
        exit;
    }

    // ─────────────────────────────────────────────
    // 8. Connexion réussie
    // ─────────────────────────────────────────────
    $attemptRepo->reset($username);
    $rateLimiter->resetLoginIp($clientIp); // ← reset IP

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
        $redirect = '/accueil';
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