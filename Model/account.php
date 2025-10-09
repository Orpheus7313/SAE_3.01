<?php
class account {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function verify($user, $password) {
        $stmt = $this->pdo->prepare("SELECT * FROM compte WHERE nom_utilisateur = :user");
        $stmt->execute(['user' => $user]); // ✅
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['mot_de_passe_hash'])) {
            return $user;
        }
        return false;
    }
}
