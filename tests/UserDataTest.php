<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../Model/userData.php';
require_once __DIR__ . '/../Model/User.php';
require_once __DIR__ . '/../Model/Bdd.php';

final class UserDataTest extends TestCase
{
    private PDO $pdo;
    private $repo;

    protected function setUp(): void
    {
        parent::setUp();

        // On préfère utiliser la classe Bdd si elle est disponible
        if (class_exists('Bdd')) {
            try {
                $bdd = Bdd::getInstance();
                $this->pdo = $bdd->getConnection();
            } catch (\Throwable $e) {
                // si Bdd existe mais ne fonctionne pas, on tente les variables d'environnement
                $this->tryEnvFallbackOrSkip();
            }
        } else {
            // Pas de Bdd : on tente d'utiliser les variables d'environnement définies par phpunit.xml
            $this->tryEnvFallbackOrSkip();
        }

        if (!($this->pdo instanceof PDO)) {
            $this->markTestSkipped('Impossible d\'obtenir une connexion PDO pour les tests.');
        }

        // Initialiser le repository qu'on teste
        $this->repo = new UserData($this->pdo);
    }

    private function tryEnvFallbackOrSkip(): void
    {
        $dsn = getenv('TEST_PG_DSN');
        $user = getenv('TEST_PG_USER');
        $pass = getenv('TEST_PG_PASS');

        // phpunit.xml peut définir des valeurs; si elles semblent présentes, on tente la connexion
        if ($dsn && $user !== false && $pass !== false) {
            // Si TEST_PG_DSN contient juste l'hôte/port par erreur, essayer de construire un DSN raisonnable
            if (strpos($dsn, 'pgsql:') === false) {
                // si phpunit.xml a mis host dans TEST_PG_DSN et port dans TEST_PG_USER
                $host = $dsn;
                $port = is_numeric($user) ? $user : 5432;
                // nom de la base par défaut 'sae' (comme dans Bdd.php)
                $dbname = getenv('TEST_PG_DB') ?: 'sae';
                $dsn = "pgsql:host={$host};port={$port};dbname={$dbname}";
            }

            if (!extension_loaded('pdo_pgsql')) {
                $this->markTestSkipped('Extension pdo_pgsql non chargée dans le PHP CLI.');
            }

            try {
                $this->pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
                return;
            } catch (\Throwable $e) {
                $this->markTestSkipped('Échec de la connexion via les variables d\'environnement : ' . $e->getMessage());
            }
        }

        $this->markTestSkipped('Ni la classe Bdd ni des variables d\'environnement valides n\'ont permis d\'établir une connexion.');
    }


    private function assertUserExists(string $identifiant): void
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM users WHERE identifiant = :identifiant');
        $stmt->execute([':identifiant' => $identifiant]);
        $exists = (bool)$stmt->fetchColumn();

        $this->assertTrue(
            $exists,
            "Précondition de test non satisfaite: l'utilisateur '{$identifiant}' n'existe pas dans la table users de la base de test."
        );
    }

    /**
     * Test principal: authentification OK (user matt / mdp matt)
     * (utilise le user déjà présent en base)
     */
    public function testLoginSuccessMattMatt(): void
    {
        $this->assertUserExists('matt');

        $repo = new UserData($this->pdo);
        $user = $repo->loginUser('matt', 'matt');

        $this->assertNotNull($user, 'loginUser doit retourner un User pour des identifiants valides');
        $this->assertSame('matt', $user->getIdentifiant());
    }

    /**
     * Mot de passe incorrect => refus
     */
    public function testLoginFailWrongPassword(): void
    {
        $this->assertUserExists('matt');

        $repo = new UserData($this->pdo);
        $user = $repo->loginUser('matt', 'pas_le_bon');

        $this->assertNull($user);
    }

    /**
     * Utilisateur inconnu => refus
     */
    public function testLoginFailUnknownUser(): void
    {
        $repo = new UserData($this->pdo);
        $user = $repo->loginUser('__utilisateur_inexistant__', 'matt');

        $this->assertNull($user);
    }
}
