<?php
require_once 'User.php';
global $pdo;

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
            $result['date_naissance'],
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
                $result['date_naissance'],
                $result['role']
            );
        }

        return null;
    }
}