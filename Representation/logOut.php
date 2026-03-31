<?php
declare(strict_types=1);

require_once __DIR__ . '/utils/verify_connexion.php';


if (($_POST['btn'] ?? '') === 'logout') {
    $_SESSION['flash'] = ['type' => 'warning', 'text' => 'Vous avez été déconnecté.'];
    _destroySession();
    header('Location: ' .'/connexion');
    exit;
}
