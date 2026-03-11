<?php
declare(strict_types=1);

// On se place dans le répertoire racine du projet (un niveau au-dessus de /public)
chdir(dirname(__DIR__));

// Autoload Composer si présent
$autoload = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoload)) {
    require $autoload;
}

// Petite fonction utilitaire pour renvoyer une 400/404 et quitter proprement
function respond(int $code, string $message = ''): void {
    http_response_code($code);
    if ($message !== '') echo $message; else echo "$code";
    exit;
}

// Valide un nom de fichier provenant de l'extérieur (route param / path)
function is_valid_filename(string $name): bool {
    // Autorise lettres, chiffres, underscore, tiret, point
    return (bool) preg_match('/^[A-Za-z0-9_.-]+$/', $name);
}

// Tente de charger un fichier dans le dossier Representation
function try_require_rep(string $file): bool {
    $base = __DIR__ . '/../Representation/' . $file;
    if (is_file($base)) { require $base; return true; }
    if (is_file($base . '.php')) { require $base . '.php'; return true; }
    return false;
}

// Tente de charger une vue dans /View
function try_require_view(string $file): bool {
    $base = __DIR__ . '/../View/' . $file;
    if (is_file($base)) { require $base; return true; }
    if (is_file($base . '.php')) { require $base . '.php'; return true; }
    return false;
}

// ROUTAGE PAR PARAMETRE GET : ?route=rep/historiqueRP ou ?route=view/connexion
if (!empty($_GET['route'])) {
    $routeRaw = ltrim((string)$_GET['route'], "/\\");
    $parts = explode('/', $routeRaw);

    $prefix = $parts[0] ?? '';
    $file   = $parts[1] ?? ($parts[0] ?? '');

    if ($file === '') {
        respond(400, '400 Bad Request');
    }

    if (!is_valid_filename($file)) {
        respond(400, '400 Bad Request');
    }

    // Routes vers les representers (logique conservée)
    if ($prefix === 'rep') {
        if (try_require_rep($file)) exit;
    }

    // Routes vers les vues (nouvel emplacement)
    if ($prefix === 'view' || $prefix === 'page') {
        if (try_require_view($file)) exit;
    }

    // Routes simples : ?route=connexion -> View/connexion.php
    $simpleView = __DIR__ . '/../View/' . $file . '.php';
    if (is_file($simpleView)) {
        require $simpleView;
        exit;
    }

    respond(404, '404 Not Found');
}

// ROUTAGE PAR URL PROPRE (sans ?route=)
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// Page d'accueil (racine)
if ($path === '/' || $path === '') {
    require __DIR__ . '/../View/php/connexion.php';
    exit;
}

// Pages simples accessibles directement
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

// Routes vers les representers : /rep/xxx
if (str_starts_with($path, '/rep/')) {
    $file = basename($path);

    // retire l'extension .php si fournie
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

// Si aucune route correspondante
respond(404, '404 Not Found');

