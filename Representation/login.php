<?php
global $bdd;
global $pdo;
// start session
session_start();
// include necessary files
require_once __DIR__.'/../Model/UserData.php';
require_once __DIR__.'/../Model/Bdd.php';
// check if the request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../View/php/connexion.php');
    exit;
}
// get database connection
$bdd=Bdd::getInstance();
$pdo=$bdd->getConnection();
// check if username and password are provided
if (!empty($_POST['username']) && !empty($_POST['password'])) {
    // create UserData repository instance
    $repo = new UserData($pdo);
    // call loginUser method to authenticate user
    $user = $repo->loginUser($_POST['username'], $_POST['password']);
    // if user is authenticated, set session variables and redirect to accueil.php
    if ($user) {
        $_SESSION['user_id'] = $user->getId();
        $_SESSION['username'] = $user->getIdentifiant();
        $_SESSION['prenom'] = $user->getPrenom();
        $_SESSION['role'] = $user->getRole();

        header('Location: ../View/php/accueil.php');
        exit;
    }
}

header('Location: ../View/php/connexion.php');
exit;
