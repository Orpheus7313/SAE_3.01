<?php
session_start();
// Handle logout request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST["btn"] ?? '') === 'logout') {
    $_SESSION = [];
    session_destroy();
    require(__DIR__.'/../View/php/connexion.php');
    exit;
}