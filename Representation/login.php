<?php
declare(strict_types=1);

require_once __DIR__ . '/../Model/userData.php';
require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Representation/utils/verify_connexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /');
    exit;
}

// Vérification CSRF
if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
    $_SESSION['flash'] = ['type' => 'error', 'text' => 'Requête invalide, veuillez réessayer.'];
    header('Location: ' . LOGIN_URL);
    exit;
}
unset($_SESSION['csrf_token']);

// Protection brute-force
$_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
if ($_SESSION['login_attempts'] > 5) {
    $_SESSION['flash'] = ['type' => 'error', 'text' => 'Trop de tentatives. Veuillez patienter.'];
    header('Location: ' . LOGIN_URL);
    exit;
}

if (empty($_POST['username']) || empty($_POST['password'])) {
    $_SESSION['flash'] = ['type' => 'error', 'text' => 'Veuillez remplir tous les champs.'];
    header('Location: ' . LOGIN_URL);
    exit;
}

// Authentification
$bdd  = Bdd::getInstance();
$pdo  = $bdd->getConnection();
$repo = new UserData($pdo);
$user = $repo->loginUser($_POST['username'], $_POST['password']);

if (!$user) {
    $_SESSION['flash'] = ['type' => 'error', 'text' => 'Identifiant ou mot de passe incorrect.'];
    header('Location: ' . LOGIN_URL);
    exit;
}

// Connexion réussie
session_regenerate_id(true);
$_SESSION['login_attempts'] = 0;
$_SESSION['CREATED']        = time();
$_SESSION['LAST_ACTIVITY']  = time();
$_SESSION['user_id']        = $user->getId();
$_SESSION['username']       = $user->getIdentifiant();
$_SESSION['prenom']         = $user->getPrenom();
$_SESSION['role']           = $user->getRole();

$redirect = $_SESSION['redirect_after_login'] ?? '/SAE_3.01/View/php/accueil.php';
unset($_SESSION['redirect_after_login']);
header('Location: ' . $redirect);
exit;
