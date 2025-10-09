<?php

require_once   '../Model/Bdd.php';
require_once   '../Model/auth.php';

// 1. Vérifier la session
if (!isLogged()) {
    header('Location: ../View/connexion.php');
    exit;
}