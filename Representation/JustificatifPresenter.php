<?php
require_once '../Model/Bdd.php';
require_once '../Model/account.php';

$bdd = new Bdd();
$account = new account($bdd->getConnection());

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
   include '../Representation/login.php';
} else {
    header('Location: ../View/connexion.php');
    exit;
}
