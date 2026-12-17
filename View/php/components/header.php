<?php
require_once __DIR__ . '/../../../Representation/utils/verify_connexion.php';
require_once __DIR__ . '/../../../Representation/utils/csrf.php';

$role   = $_SESSION['role']   ?? null;
$prenom = $_SESSION['prenom'] ?? null;
$displayName = $prenom ?: ($_SESSION['username'] ?? null);
$logoutCsrfToken = csrf_token('logout_form');

// Déterminer le chemin courant (normalisé sans slash final sauf pour la racine)
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$currentPath = $currentPath === '' ? '/' : rtrim($currentPath, '/');

if (!function_exists('nav_active_class')) {
    function nav_active_class(string $linkPath) : string {
        // Normaliser le lien fourni
        $link = $linkPath === '' ? '/' : rtrim($linkPath, '/');
        $cur = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $cur = $cur === '' ? '/' : rtrim($cur, '/');
        return $link === $cur ? ' active' : '';
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string {
        $base = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
        return $base . '?asset=' . urlencode(ltrim($path, '/'));
    }
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portail Étudiant</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(asset('View/css/global.css')) ?>">
    <meta name="csrf-token" content="<?= htmlspecialchars($logoutCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
</head>
<body>

<header class="header">
    <div class="header-wrapper">
        <a href="<?= htmlspecialchars('/accueil') ?>" class="logo-section">
            <img src="<?= htmlspecialchars(asset('images/UPHF_logo.png')) ?>" alt="logo UPHF">
        </a>

        <div class="nav-wrapper">
            <nav class="nav-tabs">
                <ul>
                    <?php if ($role === ROLE_ENSEIGNANT_RESPONSABLE): ?>
                        <li><a href="<?= htmlspecialchars('/accueil') ?>" class="nav-tab<?= nav_active_class('/accueil') ?>">Accueil</a></li>
                        <li><a href="<?= htmlspecialchars('/traiter-justificatifs') ?>" class="nav-tab<?= nav_active_class('/traiter-justificatifs') ?>">Traitements justificatifs</a></li>
                        <li><a href="<?= htmlspecialchars('/historique-decisions') ?>" class="nav-tab<?= nav_active_class('/historique-decisions') ?>">Historique de décisions</a></li>
                        <li><a href="<?= htmlspecialchars('/rattrapages') ?>" class="nav-tab<?= nav_active_class('/rattrapages') ?>">Rattrapages</a></li>
                    <?php endif; ?>
                    <?php if ($role === ROLE_ETUDIANT): ?>
                        <li><a href="<?= htmlspecialchars('/accueil') ?>" class="nav-tab<?= nav_active_class('/accueil') ?>">Accueil</a></li>
                        <li><a href="<?= htmlspecialchars('/depot') ?>" class="nav-tab<?= nav_active_class('/depot') ?>">Dépôt justificatif</a></li>
                        <li><a href="<?= htmlspecialchars('/historique') ?>" class="nav-tab<?= nav_active_class('/historique') ?>">Historique d'absences</a></li>
                    <?php endif; ?>
                    <?php if ($role === ROLE_ENSEIGNANT): ?>
                        <li><a href="<?= htmlspecialchars('/accueil') ?>" class="nav-tab<?= nav_active_class('/accueil') ?>">Accueil</a></li>
                        <li><a href="<?= htmlspecialchars('/historique-decisions') ?>" class="nav-tab<?= nav_active_class('/historique-decisions') ?>">Historique d'absence</a></li>
                    <?php endif; ?>
                    <?php if ($role === ROLE_SECRETAIRE): ?>
                        <li><a href="<?= htmlspecialchars('/accueil') ?>" class="nav-tab<?= nav_active_class('/accueil') ?>">Accueil</a></li>
                        <li><a href="<?= htmlspecialchars('/depot-absences') ?>" class="nav-tab<?= nav_active_class('/depot-absences') ?>">Dépôt des absences</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>

        <div class="user-info">
            <?php if ($displayName): ?>
                <span><?= htmlspecialchars((string)$displayName, ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
            <form action="<?= htmlspecialchars('/logout') ?>" method="POST" style="display:inline;">
                <input type="hidden"
                       name="csrf_token"
                       value="<?= htmlspecialchars($logoutCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit"
                        class="btn-secondary_log"
                        value="logout"
                        name="btn">
                    Déconnexion
                </button>
            </form>
        </div>
    </div>
</header>

<script>
    var FRONT_BASE = <?= json_encode($_SERVER['SCRIPT_NAME'] ?? '/index.php') ?>;
</script>