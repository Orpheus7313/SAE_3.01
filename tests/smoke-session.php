<?php
// Crée une session déjà connectée pour un rôle, et affiche son identifiant.
// La page de connexion exige un hCaptcha : la CI ne peut pas la remplir.
// Usage : php tests/smoke-session.php <id_utilisateur> <ROLE>
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

ini_set('session.use_cookies', '0');
ini_set('session.cache_limiter', '');
session_save_path(getenv('SMOKE_SESSIONS') ?: exit("SMOKE_SESSIONS n'est pas défini\n"));
session_id(bin2hex(random_bytes(16)));
session_start();

$_SESSION['user_id']            = (int) $argv[1];
$_SESSION['role']               = $argv[2];
$_SESSION['username']           = 'smoke';
$_SESSION['nom']                = 'Smoke';
$_SESSION['prenom']             = 'Test';
$_SESSION['current_absence_id'] = 1; // page /details-justificatif

echo session_id();
session_write_close();
