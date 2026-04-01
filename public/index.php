<?php
declare(strict_types=1);

chdir(dirname(__DIR__));
require __DIR__ . '/../vendor/autoload.php';

// ─────────────────────────────────────────────
// Session sécurisée
// ─────────────────────────────────────────────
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

// ─────────────────────────────────────────────
// Helpers
// ─────────────────────────────────────────────
function respond(int $code, string $message = ''): never
{
    http_response_code($code);
    echo $message !== '' ? $message : (string) $code;
    exit;
}

// ─────────────────────────────────────────────
// Rôles
// ─────────────────────────────────────────────
const ROLE_ETUDIANT               = 'ETUDIANT';
const ROLE_ENSEIGNANT             = 'ENSEIGNANT';
const ROLE_ENSEIGNANT_RESPONSABLE = 'ENSEIGNANT_RESPONSABLE';
const ROLE_SECRETAIRE             = 'SECRETAIRE';
const ROLE_ALL                    = [
    ROLE_ETUDIANT,
    ROLE_ENSEIGNANT,
    ROLE_ENSEIGNANT_RESPONSABLE,
    ROLE_SECRETAIRE,
];

// ─────────────────────────────────────────────
// Table de routage
// ─────────────────────────────────────────────
$routes = [
    // ── Publiques ────────────────────────────
    '/connexion' => [
        'file'    => 'View/php/connexion.php',
        'methods' => ['GET'],
        'roles'   => null,
    ],
    '/login' => [
        'file'    => 'Representation/login.php',
        'methods' => ['POST'],
        'roles'   => null,
    ],

    // ── Tous rôles connectés ─────────────────
    '/accueil' => [
        'file'    => 'View/php/accueil.php',
        'methods' => ['GET'],
        'roles'   => ROLE_ALL,
    ],
    '/accueil_en' => [
        'file'    => 'View/php/accueil_en.php',
        'methods' => ['GET'],
        'roles'   => ROLE_ALL,
    ],
    '/logout' => [
        'file'    => 'Representation/logOut.php',
        'methods' => ['POST'],
        'roles'   => ROLE_ALL,
    ],

    // ── Étudiant ─────────────────────────────
    '/depot' => [
        'file'    => 'View/php/depot.php',
        'methods' => ['GET'],
        'roles'   => [ROLE_ETUDIANT],
    ],
    '/upload-justificatif' => [
        'file'    => 'Representation/upload_justificatif.php',
        'methods' => ['POST'],
        'roles'   => [ROLE_ETUDIANT],
    ],
    '/historique' => [
        'file'    => 'Representation/HistoAbsence.php',
        'methods' => ['GET'],
        'roles'   => [ROLE_ETUDIANT],
    ],

    // ── Enseignant ───────────────────────────
    '/historique-decisions' => [
        'file'    => 'Representation/HistoRP.php',
        'methods' => ['GET'],
        'roles'   => [ROLE_ENSEIGNANT, ROLE_ENSEIGNANT_RESPONSABLE],
    ],

    // ── Enseignant responsable ───────────────
    '/traiter-justificatifs' => [
        'file'    => 'Representation/TraiterJustif.php',
        'methods' => ['GET', 'POST'],
        'roles'   => [ROLE_ENSEIGNANT_RESPONSABLE],
    ],
    '/rattrapages' => [
        'file'    => 'Representation/EvalStats.php',
        'methods' => ['GET'],
        'roles'   => [ROLE_ENSEIGNANT_RESPONSABLE],
    ],
    '/details-justificatif' => [
        'file'    => 'Representation/Details.php',
        'methods' => ['GET', 'POST'],
        'roles'   => ROLE_ALL,
    ],
    '/valider-absence' => [
        'file'    => 'Representation/valider_absence.php',
        'methods' => ['POST'],
        'roles'   => [ROLE_ENSEIGNANT_RESPONSABLE],
    ],
    '/refuser-absence' => [
        'file'    => 'Representation/refuser_absence.php',
        'methods' => ['POST'],
        'roles'   => [ROLE_ENSEIGNANT_RESPONSABLE],
    ],
    '/demander-infos' => [
        'file'    => 'Representation/demander_infos.php',
        'methods' => ['POST'],
        'roles'   => [ROLE_ENSEIGNANT_RESPONSABLE],
    ],
    '/telecharger-justificatif' => [
        'file'    => 'Representation/download_justificatif.php',
        'methods' => ['GET'],
        'roles'   => [ROLE_ETUDIANT, ROLE_ENSEIGNANT_RESPONSABLE, ROLE_SECRETAIRE],
    ],

    // ── Secrétaire ───────────────────────────
    '/depot-absences' => [
        'file'    => 'View/php/depotSec.php',
        'methods' => ['GET'],
        'roles'   => [ROLE_SECRETAIRE],
    ],
    '/upload-absences' => [
        'file'    => 'Representation/upload_vt.php',
        'methods' => ['POST'],
        'roles'   => [ROLE_SECRETAIRE],
    ],
];

// ─────────────────────────────────────────────
// Assets statiques (?asset=...)
// ─────────────────────────────────────────────
if (!empty($_GET['asset'])) {
    $assetRaw  = (string) $_GET['asset'];
    $assetPath = ltrim(str_replace('\\', '/', $assetRaw), '/');

    if (str_contains($assetPath, '..')) {
        respond(400, '400 Bad Request');
    }

    $projectRoot = realpath(__DIR__ . '/..');
    $candidate   = realpath($projectRoot . DIRECTORY_SEPARATOR . $assetPath);

    if ($candidate === false
        || !str_starts_with($candidate, $projectRoot)
        || !is_file($candidate)
    ) {
        respond(404, '404 Not Found');
    }

    $mimeMap = [
        'css'   => 'text/css; charset=UTF-8',
        'js'    => 'application/javascript; charset=UTF-8',
        'png'   => 'image/png',
        'jpg'   => 'image/jpeg',
        'jpeg'  => 'image/jpeg',
        'gif'   => 'image/gif',
        'svg'   => 'image/svg+xml',
        'woff'  => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf'   => 'font/ttf',
        'pdf'   => 'application/pdf',
    ];

    $ext = strtolower(pathinfo($candidate, PATHINFO_EXTENSION));
    header('Content-Type: ' . ($mimeMap[$ext] ?? 'application/octet-stream'));
    header('Content-Length: ' . (string) filesize($candidate));
    header('Cache-Control: public, max-age=3600');
    readfile($candidate);
    exit;
}

// ─────────────────────────────────────────────
// Routing par path
// ─────────────────────────────────────────────
$path = '/' . ltrim(
        parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/',
        '/'
    );

// Racine → redirection
if ($path === '/') {
    $redirect = empty($_SESSION['user_id']) ? '/connexion' : '/accueil';
    header('Location: ' . $redirect);
    exit;
}

// Route inconnue
if (!isset($routes[$path])) {
    respond(404, '404 Not Found');
}

$route  = $routes[$path];
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Méthode non autorisée
if (!in_array($method, $route['methods'], true)) {
    http_response_code(405);
    header('Allow: ' . implode(', ', $route['methods']));
    respond(405, '405 Method Not Allowed');
}

// ─────────────────────────────────────────────
// Vérification des droits
// ─────────────────────────────────────────────
if ($route['roles'] !== null) {
    if (empty($_SESSION['user_id'])) {
        $_SESSION['flash']                = ['type' => 'error', 'text' => 'Veuillez vous connecter.'];
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? '';
        header('Location: /connexion');
        exit;
    }

    if (!in_array($_SESSION['role'] ?? '', $route['roles'], true)) {
        respond(403, '403 Forbidden');
    }
}

// ─────────────────────────────────────────────
// Inclusion du fichier
// ─────────────────────────────────────────────
$file = __DIR__ . '/../' . $route['file'];

if (!is_file($file)) {
    error_log("Route '{$path}' pointe vers un fichier introuvable : {$file}");
    respond(500, '500 Internal Server Error');
}

require $file;