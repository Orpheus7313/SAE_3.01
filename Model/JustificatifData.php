<?php
// File: Model/JustificatifData.php

require_once __DIR__ . '/Justificatif.php';

class JustificatifData
{
    private $conn;

    public function __construct($pdo)
    {
        $this->conn = $pdo;
    }

    public function getJustificatifById(int $id): ?\Model\Justificatif
    {
        $stmt = $this->conn->prepare("SELECT * FROM justificatifs WHERE id_justificatif = :id");
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$result) {
            return null;
        }

        return new \Model\Justificatif(
            $result['id_justificatif'],
            $result['id_absence'],
            $result['date_debut'],
            $result['date_fin'],
            $result['motif'],
            $result['commentaire'],
            $result['nom_fichier'],
            $result['chemin_fichier']
        );
    }

    public function insertJustificatif($idAbsence, $startTs, $endTs, $motif, $commentaire, $pdfName, $pdfPath)
    {
        // First request: Insert into justificatifs without id_absence
        $sql = "INSERT INTO justificatifs (date_debut, date_fin, motif, commentaire, nom_fichier, chemin_fichier)
                VALUES (:start_ts, :end_ts, :motif, :commentaire, :pdf_name, :pdf_path)";
        $stmt = $this->conn->prepare($sql);

        $stmt->bindValue(':start_ts', $startTs !== null ? $startTs : null, \PDO::PARAM_STR);
        $stmt->bindValue(':end_ts', $endTs !== null ? $endTs : null, \PDO::PARAM_STR);
        $stmt->bindValue(':motif', $motif, \PDO::PARAM_STR);
        $stmt->bindValue(':commentaire', $commentaire, \PDO::PARAM_STR);
        $stmt->bindValue(':pdf_name', $pdfName, \PDO::PARAM_STR);
        $stmt->bindValue(':pdf_path', $pdfPath, \PDO::PARAM_STR);

        if (!$stmt->execute()) {
            $error = $stmt->errorInfo();
            throw new \Exception('Erreur insertion justificatif: ' . ($error[2] ?? 'inconnue'));
        }

        $idJustificatif = $this->conn->lastInsertId();

        // Second request: Insert into abs_justif associative table
        $sql2 = "INSERT INTO abs_justif (id_justificatif, id_absence)
                 VALUES (:id_justificatif, :id_absence)";
        $stmt2 = $this->conn->prepare($sql2);

        $stmt2->bindParam(':id_justificatif', $idJustificatif, \PDO::PARAM_INT);
        $stmt2->bindParam(':id_absence', $idAbsence, \PDO::PARAM_INT);

        if (!$stmt2->execute()) {
            $error = $stmt2->errorInfo();
            throw new \Exception('Erreur liaison justificatif-absence: ' . ($error[2] ?? 'inconnue'));
        }

        return $idJustificatif;
    }

    // Récupère tous les justificatifs liés à une absence
    public function getJustificatifsByAbsence(int $idAbsence): array
    {
        $stmt = $this->conn->prepare("SELECT * FROM justificatifs WHERE id_absence = :id_absence ORDER BY id_justificatif ASC");
        $stmt->execute([':id_absence' => $idAbsence]);
        $results = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $list = [];
        foreach ($results as $result) {
            $list[] = new \Model\Justificatif(
                $result['id_justificatif'],
                $result['id_absence'],
                $result['date_debut'],
                $result['date_fin'],
                $result['motif'],
                $result['commentaire'],
                $result['nom_fichier'],
                $result['chemin_fichier']
            );
        }

        return $list;
    }
}
