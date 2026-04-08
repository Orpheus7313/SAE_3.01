<?php
declare(strict_types=1);

require_once __DIR__ . '/../../Representation/utils/csrf.php';

require_once __DIR__.'/../../Representation/utils/RateLimiter.php';
echo "Ton IP vue par le serveur est : " . RateLimiter::clientIp();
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
    header('Location: /accueil');
    exit;
}

$loginCsrfToken = csrf_token('login_form');

$message = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

define('HCAPTCHA_SITE_KEY', '658a9206-87a4-40fe-84bc-d7f45de840ee');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UPHF — Connexion</title>
    <link rel="stylesheet" href="/View/css/login.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://js.hcaptcha.com/1/api.js" async defer></script>
    <style>
        /* Styles rapides pour l'icône de visibilité */
        .password-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }
        .password-wrapper input {
            width: 100%;
            padding-right: 40px; /* Espace pour l'icône */
        }
        .toggle-password {
            position: absolute;
            right: 10px;
            cursor: pointer;
            color: #666;
            background: none;
            border: none;
            padding: 0;
            z-index: 10;
        }
        .toggle-password:hover {
            color: #333;
        }
    </style>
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

            <form class="login-form" action="/login" method="post">
                <input type="hidden"
                       name="csrf_token"
                       value="<?= htmlspecialchars($loginCsrfToken, ENT_QUOTES, 'UTF-8') ?>">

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
                    <div class="password-wrapper">
                        <input type="password"
                               id="password"
                               name="password"
                               placeholder="Mot de passe*"
                               required
                               autocomplete="current-password"
                                <?= !empty($message['seconds']) ? 'disabled' : '' ?>>
                        <button type="button" id="togglePassword" class="toggle-password">
                            <i class="fa-solid fa-eye" id="eyeIcon"></i>
                        </button>
                    </div>
                </div>

                <div class="h-captcha" data-sitekey="<?= htmlspecialchars(HCAPTCHA_SITE_KEY) ?>"></div>

                <button type="submit" class="btn-primary" <?= !empty($message['seconds']) ? 'disabled' : '' ?>>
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

<script>
    // Logique pour afficher/masquer le mot de passe
    const togglePassword = document.querySelector('#togglePassword');
    const passwordInput = document.querySelector('#password');
    const eyeIcon = document.querySelector('#eyeIcon');

    togglePassword.addEventListener('click', function (e) {
        // On bascule le type
        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordInput.setAttribute('type', type);

        // On bascule l'icône
        eyeIcon.classList.toggle('fa-eye');
        eyeIcon.classList.toggle('fa-eye-slash');
    });
</script>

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