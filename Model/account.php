<?php
class account {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function verify($user, $password) {
        $stmt = $this->pdo->prepare("SELECT * FROM compte WHERE nom_utilisateur = :user");
        $stmt->execute(['user' => $user]); // ✅
        $userData = $stmt->fetch();

        if ($userData && password_verify($password, $userData['mot_de_passe_hash'])) {
            return $user;
        }
        return false;
    }
    public function getName($id) {
        $stmt = $this->pdo->prepare("SELECT nom_utilisateur FROM compte WHERE id_compte = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

}
