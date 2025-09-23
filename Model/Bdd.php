<?php
class Bdd {
    private $host = "localhost";
    private $dbname = "postgres";
    private $username = "postgres";
    private $password = "matt";
    private $conn;

    public function __construct() {
        try {
            $dsn = "pgsql:host={$this->host};dbname={$this->dbname}";
            $this->conn = new PDO($dsn, $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            // ✅ Vérification de la connexion
            if ($this->conn) {
                echo "Connexion réussie à la base de données.";
            }
        } catch (PDOException $e) {
            die("Erreur de connexion : " . $e->getMessage());
        }
    }

    public function getConnection() {
        return $this->conn;
    }
}
?>