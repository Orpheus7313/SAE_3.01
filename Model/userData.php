<?php
require_once 'User.php';
global $pdo;

/**
 * This class handles user data operations such as authentification of users in the database .
 */
class UserData
{
    private $conn;

    public function __construct($pdo)
    {
        $this->conn = $pdo;
    }

    public function getUserById(int $id): ?User
    {
        $stmt = $this->conn->prepare("SELECT * FROM users WHERE id_user = :id");
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch();

        if (!$result) {
            return null;
        }

        return new User(
            $result['id_user'],
            $result['identifiant'],
            $result['nom'],
            $result['prenom'],
            $result['role']
        );
    }

    public function loginUser(string $identifiant, string $password): ?User
    {
        $stmt = $this->conn->prepare("SELECT * FROM users WHERE identifiant = :identifiant");
        $stmt->execute([':identifiant' => $identifiant]);
        $result = $stmt->fetch();
        if ($result && password_verify($password, $result['mot_de_passe'])) {
            return new User(
                $result['id_user'],
                $result['identifiant'],
                $result['nom'],
                $result['prenom'],
                $result['role']
            );
        }

        return null;
    }

    public function getAllStudents(): array
    {
        $query = $this->conn->prepare("
            SELECT id_user AS id, nom, prenom 
            FROM users 
            WHERE role = 'ETUDIANT'");
        $query->execute();

        return $query->fetchAll(PDO::FETCH_OBJ);
    }

}