<?php
declare(strict_types=1);

require_once __DIR__ . '/utils/verify_connexion.php';
require_once __DIR__ . '/utils/csrf.php';


if (($_POST['btn'] ?? '') === 'logout') {
    if (!csrf_validate(csrf_post_token(), 'logout_form')) {
        $_SESSION['flash'] = ['type' => 'error', 'text' => 'Requete invalide (CSRF).'];
        header('Location: /accueil');
        exit;
    }

    $_SESSION['flash'] = ['type' => 'warning', 'text' => 'Vous avez été déconnecté.'];
    _destroySession();
    header('Location: ' .'/connexion');
    exit;
}
