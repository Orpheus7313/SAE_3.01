<?php
declare(strict_types=1);

const INACTIVE_TIMEOUT    = 15 * 60;
const REGENERATE_INTERVAL = 5 * 60;
const PUBLIC_PAGES        = ['connexion.php'];


$currentScript = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$isFrontController = (basename($currentScript) === 'index.php');


if ($isFrontController) {
    // Use the simple route accepted by public/index.php: ?route=connexion
    define('LOGIN_URL', $currentScript . '?route=connexion');
} else {
    // Fallback to the original direct path used in development
    define('LOGIN_URL', '/SAE_3.01/View/php/connexion.php');
}


$isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isSecure,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    ini_set('session.use_only_cookies', '1');
    session_start();
}


$currentPage = basename($_SERVER['SCRIPT_NAME']);
$route = $_GET['route'] ?? '';


if (in_array($currentPage, PUBLIC_PAGES, true) || (is_string($route) && stripos($route, 'connexion') !== false)) {
    return;
}

if (isset($_SESSION['LAST_ACTIVITY'])
    && (time() - $_SESSION['LAST_ACTIVITY']) > INACTIVE_TIMEOUT
) {
    $_SESSION['flash'] = ['type' => 'warning', 'text' => 'Vous avez été déconnecté pour inactivité.'];
    _destroySession();
    header('Location: ' . LOGIN_URL);
    exit;
}
$_SESSION['LAST_ACTIVITY'] = time();

if (!isset($_SESSION['CREATED'])) {
    $_SESSION['CREATED'] = time();
} elseif ((time() - $_SESSION['CREATED']) > REGENERATE_INTERVAL) {
    session_regenerate_id(true);
    $_SESSION['CREATED'] = time();
}

if (empty($_SESSION['user_id'])) {
    $_SESSION['flash']              = ['type' => 'error', 'text' => 'Veuillez vous connecter.'];
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? '';
    header('Location: ' . LOGIN_URL);
    exit;
}

function _destroySession(): void
{
    $flash = $_SESSION['flash'] ?? null;
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }

    session_destroy();

    // Redémarrer pour pouvoir écrire le flash
    session_start();
    if ($flash) {
        $_SESSION['flash'] = $flash;
    }
}