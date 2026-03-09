<?php
declare(strict_types=1);

chdir(dirname(__DIR__));

// Autoload Composer si présent
$autoload = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoload)) {
    require $autoload;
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

if ($path === '/depotSec') {
    require __DIR__ . '/../View/php/depotSec.php';
    exit;
}

// Permet d'appeler des pages de Representation via /rep/xxx
if (str_starts_with($path, '/rep/')) {
    $file = basename($path);
    $target = __DIR__ . '/../Representation/' . $file;
    if (is_file($target)) {
        require $target;
        exit;
    }
}

// Sinon 404 simple
http_response_code(404);
echo "404 Not Found";