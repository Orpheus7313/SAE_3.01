<?php
global $account;
session_start();
$username = $_POST['username'] ;
$password = $_POST['password'] ;

$user = $account->verify($username, $password);

if ($user) {
    $_SESSION['user'] = $user['id_compte'];
    header('Location: ../View/php/accueil.php');
} else {
    header('Location: ../View/php/accueil.php');
}