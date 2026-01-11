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
    private static int $previousErrorReporting;

    public static function setUpBeforeClass(): void
    {
        self::$previousErrorReporting = error_reporting();
        error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);
    }

    public static function tearDownAfterClass(): void
    {
        error_reporting(self::$previousErrorReporting);
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Forcer l'utilisation du singleton Bdd fourni par l'application.
        if (!class_exists('Bdd')) {
            $this->markTestSkipped('La classe Bdd n\'est pas disponible dans cet environnement de test.');
        }

        try {
            $bdd = Bdd::getInstance();
            $this->pdo = $bdd->getConnection();
        } catch (\Throwable $e) {
            $this->markTestSkipped('Impossible d\'obtenir une connexion depuis Bdd : ' . $e->getMessage());
        }

        if (!($this->pdo instanceof PDO)) {
            $this->markTestSkipped('La connexion fournie par Bdd n\'est pas une instance de PDO.');
        }

        // Initialiser le repository qu'on teste
        $this->repo = new UserData($this->pdo);
    }

    // Ajout d'un helper pour afficher les tests réussis (comme dans AbsencesDataTest)
    private function announceSuccess(string $testName): void
    {
        $time = date('H:i:s');
        echo "Test réussi — {$testName} ({$time})\n";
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

        $user = $this->repo->loginUser('matt', 'matt');

        $this->assertNotNull($user, 'loginUser doit retourner un User pour des identifiants valides');
        $this->assertSame('matt', $user->getIdentifiant());

        $this->announceSuccess(__FUNCTION__);
    }

    /**
     * Mot de passe incorrect => refus
     */
    public function testLoginFailWrongPassword(): void
    {
        $this->assertUserExists('matt');

        $user = $this->repo->loginUser('matt', 'pas_le_bon');

        $this->assertNull($user);

        $this->announceSuccess(__FUNCTION__);
    }

    /**
     * Utilisateur inconnu => refus
     */
    public function testLoginFailUnknownUser(): void
    {
        $user = $this->repo->loginUser('mysterio', 'matt');

        $this->assertNull($user);

        $this->announceSuccess(__FUNCTION__);
    }
}
