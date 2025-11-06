<?php
session_start();

ini_set('display_errors', 1);
error_reporting(E_ALL);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'logout') {
    $_SESSION = [];
    session_destroy();
    header('Location: ../View/php/connexion.php');
    exit();
}

// Appel direct sans POST → redirection propre
header('Location: ../View/php/connexion.php');
exit();