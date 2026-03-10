<?php
declare(strict_types=1);

chdir(dirname(__DIR__));

// Autoload Composer si présent
$autoload = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoload)) {
    require $autoload;
}

// Si un paramètre `route` est fourni via GET, l'utiliser comme source de routage
if (!empty($_GET['route'])) {
    $route = (string)$_GET['route'];
    // Normaliser
    $route = ltrim($route, "/\\");

    // Sécuriser la partie fichier
    $parts = explode('/', $route);
    $prefix = $parts[0] ?? '';
    $file = $parts[1] ?? ($parts[0] ?? '');
    // autoriser seulement noms simples
    if (!preg_match('/^[A-Za-z0-9_.-]+$/', $file)) {
        http_response_code(400);
        echo "400 Bad Request";
        exit;
    }

    if ($prefix === 'rep') {
        $targetBase = __DIR__ . '/../Representation/' . $file;
        // Supporter les routes fournies avec ou sans extension .php
        if (is_file($targetBase)) {
            require $targetBase;
            exit;
        }
        if (is_file($targetBase . '.php')) {
            require $targetBase . '.php';
            exit;
        }
    }

    // Supporter quelques vues situées dans View/php
    if ($prefix === 'view' || $prefix === 'page') {
        $targetBase = __DIR__ . '/../View/php/' . $file;
        if (is_file($targetBase)) {
            require $targetBase;
            exit;
        }
        if (is_file($targetBase . '.php')) {
            require $targetBase . '.php';
            exit;
        }
    }

    // Cas où la route est directement le nom d'une vue principale
    if (in_array($file, ['connexion', 'accueil', 'depotSec'], true)) {
        $target = __DIR__ . '/../View/php/' . $file . '.php';
        if (is_file($target)) {
            require $target;
            exit;
        }
    }

    // Si on n'a pas trouvé la route demandée
    http_response_code(404);
    echo "404 Not Found";
    exit;
}

// Petite route par défaut : / -> login
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if ($path === '/' || $path === '') {
    require __DIR__ . '/../View/php/connexion.php';
    exit;
}

if ($path === '/accueil') {
    require __DIR__ . '/../View/php/accueil.php';
    exit;
}

if ($path === '/accueil_en') {
    require __DIR__ . '/../View/php/accueil_en.php';
    exit;
}

if ($path === '/depotSec') {
    require __DIR__ . '/../View/php/depotSec.php';
    exit;
}

// Permet d'appeler des pages de Representation via /rep/xxx
if (str_starts_with($path, '/rep/')) {
    $file = basename($path);
    $targetBase = __DIR__ . '/../Representation/' . $file;
    if (is_file($targetBase)) {
        require $targetBase;
        exit;
    }
    if (is_file($targetBase . '.php')) {
        require $targetBase . '.php';
        exit;
    }
}

// Sinon 404 simple
http_response_code(404);
echo "404 Not Found";