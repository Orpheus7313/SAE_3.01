<?php
require_once __DIR__ . '/User.php';
global $pdo;

/**
 * Gestion des opérations sur les utilisateurs (récupération, authentification, listes).
 *
 * @package Model
 */
class UserData
{
    /** @var \PDO Connexion PDO */
    private $conn;

    /**
     * Constructeur.
     * @param \PDO $pdo
     */
    public function __construct($pdo)
    {
        $this->conn = $pdo;
    }

    /**
     * Récupère un utilisateur par son identifiant.
     *
     * @param int $id
     * @return User|null
     */
    public function getUserById(int $id): ?User
    {
        $stmt = $this->conn->prepare("SELECT * FROM utilisateurs WHERE id_utilisateur = :id");
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch();

        if (!$result) {
            return null;
        }

        return new User(
            $result['id_utilisateur'],
            $result['identifiant'],
            $result['nom'],
            $result['prenom'],
            $result['role']
        );
    }

    /**
     * Tente d'authentifier un utilisateur par identifiant et mot de passe.
     *
     * @param string $identifiant
     * @param string $password
     * @return User|null L'objet User si authentifié, null sinon.
     */
    public function loginUser(string $identifiant, string $password): ?User
    {
        $stmt = $this->conn->prepare("SELECT * FROM utilisateurs WHERE identifiant = :identifiant");
        $stmt->execute([':identifiant' => $identifiant]);
        $result = $stmt->fetch();
        if ($result && password_verify($password, $result['mot_de_passe'])) {
            return new User(
                $result['id_utilisateur'],
                $result['identifiant'],
                $result['nom'],
                $result['prenom'],
                $result['role']
            );
        }

        return null;
    }
    public function usernameExists(string $identifiant): bool
    {
        $stmt = $this->conn->prepare(
            "SELECT 1 FROM utilisateurs WHERE identifiant = ? LIMIT 1"
        );
        $stmt->execute([$identifiant]);
        return $stmt->fetch() !== false;
    }

    /**
     * Récupère la liste de tous les étudiants.
     * @return array
     */
    public function getAllStudents(): array
    {
        $query = $this->conn->prepare("
            SELECT id_utilisateur AS id, nom, prenom 
            FROM utilisateurs 
            WHERE role = 'ETUDIANT'");
        $query->execute();

        return $query->fetchAll(PDO::FETCH_OBJ);
    }

}