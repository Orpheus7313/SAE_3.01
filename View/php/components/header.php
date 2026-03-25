<?php
require_once __DIR__ . '/../../../Representation/utils/verify_connexion.php';

$role   = $_SESSION['role']   ?? null;
$prenom = $_SESSION['prenom'] ?? null;

if (!function_exists('asset')) {
    function asset(string $path): string {
        $base = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
        return $base . '?asset=' . urlencode(ltrim($path, '/'));
    }
}

if (!function_exists('route_url')) {
    function route_url(string $route): string {
        $base = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
        return $base . '?route=' . ltrim($route, '/');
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
    <meta name="csrf-token" content="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
</head>
<body>

<header class="header">
    <div class="header-wrapper">
        <a href="<?= htmlspecialchars(route_url('accueil')) ?>" class="logo-section">
            <img src="<?= htmlspecialchars(asset('images/UPHF_logo.png')) ?>" alt="logo UPHF">
        </a>

        <div class="nav-wrapper">
            <nav class="nav-tabs">
                <ul>
                    <?php if ($role === 'ENSEIGNANT_RESPONSABLE'): ?>
                        <li><a href="<?= htmlspecialchars(route_url('accueil')) ?>" class="nav-tab">Accueil</a></li>
                        <li><a href="<?= htmlspecialchars(route_url('rep/TraiterJustif')) ?>" class="nav-tab">Traitements justificatifs</a></li>
                        <li><a href="<?= htmlspecialchars(route_url('rep/HistoRP')) ?>" class="nav-tab">Historique de décisions</a></li>
                        <li><a href="<?= htmlspecialchars(route_url('rep/EvalStats')) ?>" class="nav-tab">Rattrapages</a></li>
                    <?php endif; ?>
                    <?php if ($role === 'ETUDIANT'): ?>
                        <li><a href="<?= htmlspecialchars(route_url('accueil')) ?>" class="nav-tab">Accueil</a></li>
                        <li><a href="<?= htmlspecialchars(route_url('rep/depot')) ?>" class="nav-tab">Dépôt justificatif</a></li>
                        <li><a href="<?= htmlspecialchars(route_url('rep/HistoAbsence')) ?>" class="nav-tab">Historique d'absences</a></li>
                    <?php endif; ?>
                    <?php if ($role === 'ENSEIGNANT'): ?>
                        <li><a href="<?= htmlspecialchars(route_url('accueil')) ?>" class="nav-tab">Accueil</a></li>
                        <li><a href="<?= htmlspecialchars(route_url('rep/HistoRP')) ?>" class="nav-tab">Historique d'absence</a></li>
                    <?php endif; ?>
                    <?php if ($role === 'SECRETAIRE'): ?>
                        <li><a href="<?= htmlspecialchars(route_url('accueil')) ?>" class="nav-tab">Accueil</a></li>
                        <li><a href="<?= htmlspecialchars(route_url('depotSec')) ?>" class="nav-tab">Dépôt des absences</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>

        <div class="user-info">
            <?php if ($prenom): ?>
                <span><?= htmlspecialchars($prenom) ?></span>
            <?php endif; ?>
            <form action="<?= htmlspecialchars(route_url('rep/logOut')) ?>" method="POST" style="display:inline;">
                <input type="hidden"
                       name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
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