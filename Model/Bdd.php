<?php

class Bdd
{
    private string $host = "node2.liruz.fr";

    private int $port = 5436;
    private string $dbname = "sae";
    private string $username = "sae";
    private string $password = "p8BX6WniH2@@@n6U&!5";
    private PDO $conn;

    public function __construct()
    {
        try {
            $dsn = "pgsql:host={$this->host};port={$this->port};dbname={$this->dbname}";
            $this->conn = new PDO($dsn, $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e) {
            die("Erreur de connexion : " . $e->getMessage());
        }
    }

    public function getConnection(): PDO
    {
        return $this->conn;
    }
}

?>