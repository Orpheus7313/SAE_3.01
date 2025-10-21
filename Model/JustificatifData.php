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

        $sql = "INSERT INTO abs_justif(id_absence, id_justificatif) VALUES (:id_absence, :id_justificatif)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':id_absence', $idAbsence);
        $stmt->bindValue(':id_justificatif', $this->conn->lastInsertId(), \PDO::PARAM_INT);


        return $this->conn->lastInsertId();
    }

    // Récupère tous les justificatifs liés à une absence
    public function getJustificatifsByAbsence(int $idAbsence): array
    {
        $stmt = $this->conn->prepare("SELECT * FROM justificatifs join abs_justif using(id_justificatif) WHERE id_absence = :id_absence ORDER BY id_justificatif ASC");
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
