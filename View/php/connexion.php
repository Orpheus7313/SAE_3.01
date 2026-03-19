<?php
declare(strict_types=1);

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

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . ($_SERVER['SCRIPT_NAME'] ?? '/index.php') . '?route=accueil');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

define('HCAPTCHA_SITE_KEY', '658a9206-87a4-40fe-84bc-d7f45de840ee ');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UPHF — Connexion</title>
    <link rel="stylesheet" href="/View/css/login.css">
    <script src="https://js.hcaptcha.com/1/api.js" async defer></script>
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
                    <?php if (!empty($message['seconds'])): ?>
                        <strong><span id="countdown"></span></strong>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <form class="login-form" action="/rep/login" method="post">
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
                           autocomplete="username"
                            <?= !empty($message['seconds']) ? 'disabled' : '' ?>>
                </div>

                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <input type="password"
                           id="password"
                           name="password"
                           placeholder="Mot de passe*"
                           required
                           autocomplete="current-password"
                            <?= !empty($message['seconds']) ? 'disabled' : '' ?>>
                </div>

                <!-- Widget hCaptcha -->
                <div class="h-captcha"
                     data-sitekey="<?= htmlspecialchars(HCAPTCHA_SITE_KEY) ?>">
                </div>

                <button type="submit"
                        class="btn-primary"
                        <?= !empty($message['seconds']) ? 'disabled' : '' ?>>
                    Se connecter
                </button>
            </form>
        </div>

        <div class="logo-container">
            <img src="/images/UPHF_logo.png" alt="Logo UPHF" class="logo">
        </div>
    </div>
</div>

<script src="/View/js/activePage.js" defer></script>

<?php if (!empty($message['seconds'])): ?>
    <script>
        (function () {
            let remaining = <?= (int) $message['seconds'] ?>;
            const el      = document.getElementById('countdown');
            const fields  = document.querySelectorAll('input, button[type="submit"]');

            function format(s) {
                const m   = Math.floor(s / 60);
                const sec = String(s % 60).padStart(2, '0');
                return m > 0 ? `${m}m ${sec}s` : `${sec}s`;
            }

            function tick() {
                if (remaining <= 0) {
                    fields.forEach(f => f.disabled = false);
                    el.textContent = '';
                    window.location.reload();
                    return;
                }
                el.textContent = format(remaining);
                remaining--;
                setTimeout(tick, 1000);
            }

            tick();
        })();
    </script>
<?php endif; ?>

</body>
</html>