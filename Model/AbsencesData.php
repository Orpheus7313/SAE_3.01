<?php
require_once 'Absences.php';

global $pdo;

class AbsencesData
{
    private $conn;

    public function __construct($pdo)
    {
        $this->conn = $pdo;
    }

    public function getAbsencesByStudentId(int $studentId, string $order = 'DESC'): array
    {
        $order = strtoupper($order) === 'ASC' ? 'ASC' : 'DESC';

        $stmt = $this->conn->prepare("
            SELECT 
                a.id_absence,
                a.etat,
                m.nom as matiere,
                c.date_debut
            FROM absences a
            JOIN cours c ON a.id_cours = c.id_cours
            JOIN matieres m ON c.id_matiere = m.id_matiere
            WHERE a.id_etudiant = :studentId
            ORDER BY c.date_debut $order
        ");

        $stmt->execute([':studentId' => $studentId]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $absences = [];
        foreach ($results as $result) {
            $absences[] = new Absences(
                $result['id_absence'],
                $studentId,
                $result['etat'],
                $result['matiere'],
                $result['date_debut']
            );
        }

        return $absences;
    }

    public function getAbsencesByStudentIdAndStatus(int $studentId, string $status, string $order = 'DESC'): array
    {
        $order = strtoupper($order) === 'ASC' ? 'ASC' : 'DESC';

        $stmt = $this->conn->prepare("
            SELECT 
                a.id_absence,
                a.etat,
                m.nom as matiere,
                c.date_debut
            FROM absences a
            JOIN cours c ON a.id_cours = c.id_cours
            JOIN matieres m ON c.id_matiere = m.id_matiere
            WHERE a.id_etudiant = :studentId AND a.etat = :status
            ORDER BY c.date_debut $order
        ");

        $stmt->execute([':studentId' => $studentId, ':status' => $status]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $absences = [];
        foreach ($results as $result) {
            $absences[] = new Absences(
                $result['id_absence'],
                $studentId,
                $result['etat'],
                $result['matiere'],
                $result['date_debut']
            );
        }

        return $absences;
    }

    public function updateAbsenceStatus($idAbsence, $newStatut) {
        try {
            $query = "UPDATE absences SET statut = :statut WHERE id_absence = :id_absence";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':statut', $newStatut, PDO::PARAM_STR);
            $stmt->bindParam(':id_absence', $idAbsence, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Erreur lors de la mise à jour du statut: " . $e->getMessage());
            return false;
        }
    }

    public function getAbsenceById($idAbsence) {
        try {
            $query = "SELECT * FROM absences WHERE id_absence = :id_absence";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id_absence', $idAbsence, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_OBJ);
        } catch (PDOException $e) {
            error_log("Erreur de réception de l'absence: " . $e->getMessage());
            return false;
        }
    }

    public function linkJustificatifToAbsence(int $idAbsence, int $idJustificatif): bool
    {
        $sql = "INSERT INTO abs_justif (id_absence, id_justificatif) VALUES (:id_absence, :id_justificatif)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id_absence', $idAbsence, PDO::PARAM_INT);
        $stmt->bindValue(':id_justificatif', $idJustificatif, PDO::PARAM_INT);

        return $stmt->execute();
    }

    public function linkMultipleJustificatifsToAbsence(int $idAbsence, array $idJustificatifs): int
    {
        if (empty($idJustificatifs)) {
            return 0;
        }

        $sql = "INSERT INTO abs_justif (id_absence, id_justificatif) VALUES (:id_absence, :id_justificatif)";
        $stmt = $this->conn->prepare($sql);
        $inserted = 0;

        try {
            $this->conn->beginTransaction();

            foreach ($idJustificatifs as $jid) {
                $jid = (int)$jid;
                if ($jid <= 0) continue;

                $stmt->bindValue(':id_absence', $idAbsence, PDO::PARAM_INT);
                $stmt->bindValue(':id_justificatif', $jid, PDO::PARAM_INT);
                if ($stmt->execute()) $inserted++;
            }

            $this->conn->commit();
        } catch (\Exception $e) {
            if ($this->conn->inTransaction()) $this->conn->rollBack();
            throw $e;
        }

        return $inserted;
    }
}
