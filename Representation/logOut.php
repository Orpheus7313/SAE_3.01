<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST["btn"] ?? '') === 'logout') {
    $_SESSION = [];
    session_destroy();
    header('Location: ../View/php/connexion.php');
    exit;
}