<?php
global $account;
session_start();
$username = $_POST['username'] ;
$password = $_POST['password'] ;

$user = $account->verify($username, $password);
echo $user['nom_utilisateur'];
if ($user) {
    $_SESSION['user'] = $user['id_compte'];
    $_SESSION['username'] = $user['nom_utilisateur'];
    $username = $_SESSION['nom_utilisateur'];

    include '../View/php/accueil.php';
} else {
    header('Location: ../View/php/accueil.php');
}