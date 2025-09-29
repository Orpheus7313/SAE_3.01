<?php

class Bdd
{
    private $host = "node2.liruz.fr";

    private $port = 5436;
    private $dbname = "postgres";
    private $username = "sae";
    private $password = "p8BX6WniH2@@@n6U&!5";
    private $conn;

    public function __construct()
    {
        try {
            $dsn = "pgsql:host={$this->host};port={$this->port};dbname={$this->dbname}";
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

    public function getConnection()
    {
        return $this->conn;
    }
}

?>