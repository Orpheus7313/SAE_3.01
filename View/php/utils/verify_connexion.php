<?php
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_only_cookies', 1);
    session_start();
}

// Timeout inactif
$inactiveTimeout = 15*60;
if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > $inactiveTimeout)) {

    $_SESSION = [];
    session_destroy();
    // Redirection vers la page de connexion en signalant un timeout pour affichage d'un popup
    header('Location: /SAE_3.01/View/php/connexion.php?timeout=1');
    exit;
}
$_SESSION['LAST_ACTIVITY'] = time();

// Régénération périodique de l'ID
$regenerateInterval = 5 * 60;
if (!isset($_SESSION['CREATED'])) {
    $_SESSION['CREATED'] = time();
} elseif (time() - $_SESSION['CREATED'] > $regenerateInterval) {
    session_regenerate_id(true);
    $_SESSION['CREATED'] = time();
}

// Pages publiques
$publicPages = ['connexion.php'];
$currentScript = basename($_SERVER['SCRIPT_NAME'] ?? ($_SERVER['PHP_SELF'] ?? ''));
if (in_array($currentScript, $publicPages, true)) {
    return;
}

// Vérification principale
if (empty($_SESSION['user_id'])) {
    if (!empty($_SERVER['REQUEST_URI'])) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    }
    header('Location: /SAE_3.01/View/php/connexion.php');
    exit;
}
