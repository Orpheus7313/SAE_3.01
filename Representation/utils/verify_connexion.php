<?php
declare(strict_types=1);

// verify_connexion.php
// Vérifie la session utilisateur, gère le timeout et redirige vers la page de connexion
// en conservant un "redirect_after_login" compatible avec le front controller (index.php?route=...)

const INACTIVE_TIMEOUT    = 15 * 60;
const REGENERATE_INTERVAL = 5 * 60;
const PUBLIC_PAGES        = ['connexion.php'];

// Detect front controller base (ex: /index.php)
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$isFrontController = (basename($scriptName) === 'index.php');

// Build LOGIN_URL using the front controller when possible
if ($isFrontController) {
    define('LOGIN_URL', $scriptName . '?route=connexion');
} else {
    // fallback to the legacy direct path (development)
    define('LOGIN_URL', '/SAE_3.01/View/php/connexion.php');
}

// Setup secure session cookie params depending on whether the request is HTTPS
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

// If the current request is explicitly the connexion route, skip checks
$currentPage = basename($_SERVER['SCRIPT_NAME']);
$currentRoute = $_GET['route'] ?? null;
if (in_array($currentPage, PUBLIC_PAGES, true) || (is_string($currentRoute) && stripos($currentRoute, 'connexion') !== false)) {
    return;
}

// Helper: destroy the current session but keep any flash message passed
function _destroySession(): void
{
    $flash = $_SESSION['flash'] ?? null;
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'] ?? '/', $params['domain'] ?? '',
            $params['secure'] ?? false, $params['httponly'] ?? false
        );
    }

    session_destroy();

    // Restart a session so we can store a flash message
    session_start();
    if ($flash) {
        $_SESSION['flash'] = $flash;
    }
}

// Timeout for inactivity
if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY']) > INACTIVE_TIMEOUT) {
    $_SESSION['flash'] = ['type' => 'warning', 'text' => 'Vous avez été déconnecté pour inactivité.'];
    _destroySession();
    header('Location: ' . LOGIN_URL);
    exit;
}
$_SESSION['LAST_ACTIVITY'] = time();

// Regenerate session id periodically
if (!isset($_SESSION['CREATED'])) {
    $_SESSION['CREATED'] = time();
} elseif ((time() - $_SESSION['CREATED']) > REGENERATE_INTERVAL) {
    session_regenerate_id(true);
    $_SESSION['CREATED'] = time();
}

// If user not authenticated, prepare a normalized redirect_after_login then redirect to login
if (empty($_SESSION['user_id'])) {
    // Build a redirect URL compatible with the front controller when possible
    $redirect = null;

    // 1) If the current request already contains a route param, reuse it
    if (!empty($_GET['route']) && is_string($_GET['route'])) {
        $route = ltrim((string)$_GET['route'], "/\\");
        $redirect = $scriptName . '?route=' . $route;
    } else {
        // 2) Try to extract a route from the REQUEST_URI (clean URL like /rep/Details)
        $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        // If path starts with known front-controller friendly prefixes, use them
        if ($requestPath === '/' || $requestPath === '') {
            // default to accueil
            $redirect = $scriptName . '?route=accueil';
        } elseif (str_starts_with($requestPath, '/rep/') || preg_match('#^/(accueil|accueil_en|depotSec|depot|rep)(/.*)?$#', $requestPath)) {
            $routeParam = ltrim($requestPath, '/'); // e.g. 'rep/Details'
            $redirect = $scriptName . '?route=' . $routeParam;
        } else {
            // Fallback: store the path as-is; login handler will try to use it or fall back to accueil
            $redirect = $requestPath;
        }
    }

    // Persist the normalized redirect in session
    $_SESSION['flash'] = $_SESSION['flash'] ?? null; // keep existing flash if any
    $_SESSION['redirect_after_login'] = $redirect;

    // Finally redirect user to login
    header('Location: ' . LOGIN_URL);
    exit;
}

// Authenticated: nothing else to do
return;
