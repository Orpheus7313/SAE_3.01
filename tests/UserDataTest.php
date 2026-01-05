<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../Model/userData.php';
require_once __DIR__ . '/../Model/User.php';

final class UserDataTest extends TestCase
{
    private PDO $pdo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pdo = $this->createPgPdoOrSkip();
    }

    private function createPgPdoOrSkip(): PDO
    {
        $dsn = getenv('TEST_PG_DSN');
        $user = getenv('TEST_PG_USER');
        $pass = getenv('TEST_PG_PASS');

        if (!$dsn || $user === false || $pass === false || $user === '' || $pass === '') {
            $this->markTestSkipped(
                "Variables manquantes: définis TEST_PG_DSN/TEST_PG_USER/TEST_PG_PASS pour exécuter les tests d'authentification."
            );
        }

        if (!extension_loaded('pdo_pgsql')) {
            $this->markTestSkipped("Extension pdo_pgsql non chargée dans le PHP CLI.");
        }

        return new PDO((string)$dsn, (string)$user, (string)$pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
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
