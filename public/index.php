<?php
declare(strict_types=1);

// On se place dans /app
chdir(dirname(__DIR__));

// Autoload Composer si présent
$autoload = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoload)) {
    require $autoload;
}

/**
 * ROUTAGE PAR PARAMÈTRE GET : ?route=rep/historiqueRP
 */
if (!empty($_GET['route'])) {
    $route = ltrim((string)$_GET['route'], "/\\");
    $parts = explode('/', $route);

    $prefix = $parts[0] ?? '';
    $file   = $parts[1] ?? ($parts[0] ?? '');

    // Sécurisation du nom de fichier
    if (!preg_match('/^[A-Za-z0-9_.-]+$/', $file)) {
        http_response_code(400);
        echo "400 Bad Request";
        exit;
    }

    /**
     * ROUTES VERS LES REPRESENTERS
     * Exemple : ?route=rep/historiqueRP
     */
    if ($prefix === 'rep') {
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

    /**
     * ROUTES VERS LES VUES (NOUVEL EMPLACEMENT)
     * Exemple : ?route=view/connexion
     */
    if ($prefix === 'view' || $prefix === 'page') {
        $targetBase = __DIR__ . '/../View/' . $file;

        if (is_file($targetBase)) {
            require $targetBase;
            exit;
        }
        if (is_file($targetBase . '.php')) {
            require $targetBase . '.php';
            exit;
        }
    }

    // Routes simples : ?route=connexion
    $simpleView = __DIR__ . '/../View/' . $file . '.php';
    if (is_file($simpleView)) {
        require $simpleView;
        exit;
    }

    http_response_code(404);
    echo "404 Not Found";
    exit;
}

/**
 * ROUTAGE PAR URL PROPRE (sans ?route=)
 * Exemple : /rep/historiqueRP
 */
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// Page d'accueil
if ($path === '/' || $path === '') {
    require __DIR__ . '/../View/php/connexion.php';
    exit;
}

// Pages simples
$directPages = ['accueil', 'accueil_en', 'depotSec'];
foreach ($directPages as $page) {
    if ($path === '/' . $page) {
        require __DIR__ . '/../View/php/' . $page . '.php';
        exit;
    }
}

// Routes vers les representers : /rep/xxx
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

// 404 si rien trouvé
http_response_code(404);
echo "404 Not Found";