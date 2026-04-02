<?php
declare(strict_types=1);

require_once __DIR__ . '/../Model/userData.php';
require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/loginAttempts.php';

define('HCAPTCHA_SECRET', 'ES_9aac839fdf654715b6b2387444eaeaab');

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

$loginUrl = '/connexion';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $loginUrl);
    exit;
}

try {
    $bdd = Bdd::getInstance();
    $pdo = $bdd->getConnection();

    // ─────────────────────────────────────────────
    // Vérification CSRF
    // ─────────────────────────────────────────────
//    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
//        $_SESSION['flash'] = ['type' => 'error', 'text' => 'Requête invalide, veuillez réessayer.'];
//        header('Location: ' . $loginUrl);
//        exit;
//    }
//    unset($_SESSION['csrf_token']);
    if (
        !isset($_SESSION['csrf_token']) ||
        !isset($_POST['csrf_token']) ||
        !is_string($_POST['csrf_token']) ||
        $_POST['csrf_token'] === '' ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $_SESSION['flash'] = ['type' => 'error', 'text' => 'Requête invalide, veuillez réessayer.'];
        header('Location: ' . $loginUrl);
        exit;
    }
    unset($_SESSION['csrf_token']);

    // ─────────────────────────────────────────────
    // Sanitize + validation format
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
    // Vérification hCaptcha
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
    // Brute-force par username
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
    // Vérification existence username en BDD
    // ─────────────────────────────────────────────
    $repo = new UserData($pdo);
    if (!$repo->usernameExists($username)) {
        $_SESSION['flash'] = ['type' => 'error', 'text' => 'Identifiant ou mot de passe incorrect.'];
        header('Location: ' . $loginUrl);
        exit;
    }

    // ─────────────────────────────────────────────
    // Authentification
    // ─────────────────────────────────────────────
    $user = $repo->loginUser($username, $password);

    if (!$user) {
        $attemptRepo->upsert($username);
        $_SESSION['flash'] = ['type' => 'error', 'text' => 'Identifiant ou mot de passe incorrect.'];
        header('Location: ' . $loginUrl);
        exit;
    }

    // ─────────────────────────────────────────────
    // Connexion réussie
    // ─────────────────────────────────────────────
    $attemptRepo->reset($username);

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
//sanitize + format username
//2. hCaptcha ← bot éliminé ici
//3. Brute-force par username
//4. CSRF
//5. Username existe en BDD
//6. Mot de passe correct
//7. Connexion réussie