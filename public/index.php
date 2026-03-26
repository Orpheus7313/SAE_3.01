<?php
declare(strict_types=1);

// On se place dans le répertoire racine du projet (un niveau au-dessus de /public)
chdir(dirname(__DIR__));

// Autoload Composer si présent
$autoload = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoload)) {
    require $autoload;
}

// Debug en développement (APP_DEBUG=1)
$appDebug = (getenv('APP_DEBUG') ?: ($_SERVER['APP_DEBUG'] ?? '0')) === '1';
if ($appDebug) {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
}

// Handler global d'exceptions
set_exception_handler(function (Throwable $e) use ($appDebug) {
    error_log('Unhandled exception: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);

    if ($appDebug) {
        echo '<h1>Erreur interne (debug)</h1>';
        echo '<pre>' . htmlspecialchars(
                $e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine() . "\n" . $e->getTraceAsString(),
                ENT_QUOTES | ENT_SUBSTITUTE,
                'UTF-8'
            ) . '</pre>';
    } else {
        echo 'Erreur interne';
    }
    exit;
});

function respond(int $code, string $message = ''): void
{
    http_response_code($code);
    echo $message !== '' ? $message : (string)$code;
    exit;
}

function is_valid_filename(string $name): bool
{
    return (bool)preg_match('/^[A-Za-z0-9_.-]+$/', $name);
}

function try_require_rep(string $file): bool
{
    $base = __DIR__ . '/../Representation/' . $file;
    if (is_file($base)) {
        require $base;
        return true;
    }
    if (is_file($base . '.php')) {
        require $base . '.php';
        return true;
    }
    return false;
}

function try_require_view(string $file): bool
{
    $base = __DIR__ . '/../View/' . $file;
    if (is_file($base)) {
        require $base;
        return true;
    }
    if (is_file($base . '.php')) {
        require $base . '.php';
        return true;
    }
    return false;
}

// -------------------------
// ASSET ROUTING (?asset=...)
// -------------------------
if (!empty($_GET['asset'])) {
    $assetRaw = (string)$_GET['asset'];

    // Normalisation + protection traversal
    $assetPath = str_replace('\\', '/', $assetRaw);
    $assetPath = ltrim($assetPath, '/');
    if (str_contains($assetPath, '..')) {
        respond(400, '400 Bad Request');
    }

    $projectRoot = realpath(__DIR__ . '/..');
    if ($projectRoot === false) {
        respond(500, 'Erreur interne');
    }

    $candidate = realpath($projectRoot . DIRECTORY_SEPARATOR . $assetPath);
    if ($candidate === false || !str_starts_with($candidate, $projectRoot) || !is_file($candidate)) {
        respond(404, '404 Not Found');
    }

    $ext = strtolower(pathinfo($candidate, PATHINFO_EXTENSION));
    $mimeMap = [
        'css' => 'text/css; charset=UTF-8',
        'js' => 'application/javascript; charset=UTF-8',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'svg' => 'image/svg+xml',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf' => 'font/ttf',
        'eot' => 'application/vnd.ms-fontobject',
        'pdf' => 'application/pdf',
        'txt' => 'text/plain; charset=UTF-8',
    ];

    header('Content-Type: ' . ($mimeMap[$ext] ?? 'application/octet-stream'));
    header('Content-Length: ' . (string)filesize($candidate));
    header('Cache-Control: public, max-age=3600');
    readfile($candidate);
    exit;
}

// ------------------------------------
// ROUTAGE PAR PARAMETRE : ?route=...
// ------------------------------------
if (!empty($_GET['route'])) {
    $routeRaw = ltrim((string)$_GET['route'], "/\\");
    $parts = explode('/', $routeRaw);

    $prefix = $parts[0] ?? '';
    $fileRaw = $parts[1] ?? ($parts[0] ?? '');

    // Normalize filename: strip a trailing .php if present
    $file = preg_replace('/\.php$/i', '', $fileRaw);

    // Backward compatibility alias (Linux is case-sensitive)
    if ($prefix === 'rep' && $file === 'historiqueRP') {
        $file = 'HistoRP';
    }

    if ($file === '' || !is_valid_filename($file)) {
        respond(400, '400 Bad Request');
    }

    // Routes vers Representation
    if ($prefix === 'rep') {
        if (try_require_rep($file)) {
            exit;
        }
    }

    // Routes vers View
    if ($prefix === 'view' || $prefix === 'page') {
        if (try_require_view($file)) {
            exit;
        }
    }

    // Route simple: ?route=connexion => View/connexion.php
    $simpleView = __DIR__ . '/../View/' . $file . '.php';
    if (is_file($simpleView)) {
        require $simpleView;
        exit;
    }

    // Fallback: some views live under View/php/ (clean URL handlers use that)
    $simpleViewPhp = __DIR__ . '/../View/php/' . $file . '.php';
    if (is_file($simpleViewPhp)) {
        require $simpleViewPhp;
        exit;
    }

    respond(404, '404 Not Found');
}

// ------------------------------------
// ROUTAGE PAR URL PROPRE
// ------------------------------------
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// Accueil
if ($path === '/' || $path === '') {
    require __DIR__ . '/../View/php/connexion.php';
    exit;
}

// Pages simples
$directPages = ['accueil', 'accueil_en', 'depotSec'];
foreach ($directPages as $page) {
    if ($path === '/' . $page) {
        $file = __DIR__ . '/../View/php/' . $page . '.php';
        if (is_file($file)) {
            require $file;
            exit;
        }
    }
}

// /rep/...
if (str_starts_with($path, '/rep/')) {
    $file = basename($path);
    $file = preg_replace('/\.php$/', '', $file);

    if (!is_valid_filename($file)) {
        respond(400, '400 Bad Request');
    }

    $target = __DIR__ . '/../Representation/' . $file . '.php';
    if (is_file($target)) {
        require $target;
        exit;
    }
}

respond(404, '404 Not Found');
