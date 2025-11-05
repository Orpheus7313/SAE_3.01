<?php
global $pdo;
session_start();

require '../Model/UserData.php';
require_once '../Model/Bdd.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../View/php/connexion.php');
    exit;
}

$bdd=Bdd::getInstance();
$pdo=$bdd->getConnection();

if (!empty($_POST['username']) && !empty($_POST['password'])) {
    $repo = new UserData($pdo);

    $user = $repo->loginUser($_POST['username'], $_POST['password']);
    if ($user) {
        $_SESSION['user_id'] = $user->getId();
        $_SESSION['username'] = $user->getIdentifiant();
        $_SESSION['prenom'] = $user->getPrenom();
        $_SESSION['role'] = $user->getRole();
        setcookie("Session"," ", time() + (400  * 24 * 60 * 60), "/");
        header('Location: ../View/php/accueil.php');
        exit;
    }
}

header('Location: ../View/php/connexion.php');
exit;
