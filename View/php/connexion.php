<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . ($_SERVER['SCRIPT_NAME'] ?? '/index.php') . '?route=accueil');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    try {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    } catch (\Random\RandomException $e) {

    }
}

// Lire et consommer le flash en une seule fois
$message = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UPHF — Connexion</title>
    <?php if (!function_exists('asset')) { require_once __DIR__ . '/components/header.php'; }
    ?>
    <link rel="stylesheet" href="<?= htmlspecialchars(asset('View/css/login.css')) ?>">
</head>
<body>

<div class="container">
    <div class="content">
        <div class="form-container">
            <div class="form-header">
                <h1>Bienvenue</h1>
                <p>Connectez-vous</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert--<?= htmlspecialchars($message['type']) ?>">
                    <?= htmlspecialchars($message['text']) ?>
                </div>
            <?php endif; ?>

            <form class="login-form" action="<?= htmlspecialchars(route_url('rep/login.php')) ?>" method="post">
                <input type="hidden"
                       name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                <div class="form-group">
                    <label for="username">Utilisateur</label>
                    <input type="text"
                           id="username"
                           name="username"
                           placeholder="Nom d'utilisateur*"
                           required
                           autocomplete="username">
                </div>

                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <input type="password"
                           id="password"
                           name="password"
                           placeholder="Mot de passe*"
                           required
                           autocomplete="current-password">
                </div>

                <button type="submit" class="btn-primary">Se connecter</button>
            </form>
        </div>

        <div class="logo-container">
            <img src="<?= htmlspecialchars(asset('images/UPHF_logo.png')) ?>" alt="Logo UPHF" class="logo">
        </div>
    </div>
</div>

<script src="<?= htmlspecialchars(asset('View/js/activePage.js')) ?>" defer></script>
</body>
</html>
