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

    public function getAbsencesByStudentId(int $studentId): array
    {
        $stmt = $this->conn->prepare("
        SELECT 
            a.id_absence,
            a.etat as statut,
            m.nom as matiere,
            c.date_debut
        FROM absences a
        JOIN cours c ON a.id_cours = c.id_cours
        JOIN matieres m ON c.id_matiere = m.id_matiere
        WHERE a.id_etudiant = :studentId
    ");

        $stmt->execute([':studentId' => $studentId]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $absences = [];
        foreach ($results as $result) {
            $absences[] = new Absences(
                $result['id_absence'],
                $studentId,
                $result['statut'],
                $result['matiere'],
                $result['date_debut']
            );
        }

        return $absences;
    }

//    public function  getAbsencesByStudentIdIfInPending(int $studentId): array
//    {
//        $stmt = $this->conn->prepare("SELECT a.id_absence,a.statut,
//                                       FROM absences a
//                                       JOIN cours c ON a.id_cours = c.id_cours
//                                       WHERE a.id_etudiant = :studentId AND a.statut = :statut");
//        $stmt->execute([':studentId' => $studentId, ':statut' => 'PENDING']);
//        $results = $stmt->fetchAll();
//
//        $absences = [];
//        foreach ($results as $result) {
//            $absences[] = new Absences(
//                $result['id_absence'],
//                $studentId,
//                0,
//                $result['motif'],
//                $result['commentaire'],
//                $result['statut']
//            );
//        }
//
//        return $absences;
//
//    }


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
                if ($jid <= 0) {
                    continue;
                }
                $stmt->bindValue(':id_absence', $idAbsence, PDO::PARAM_INT);
                $stmt->bindValue(':id_justificatif', $jid, PDO::PARAM_INT);
                if ($stmt->execute()) {
                    $inserted++;
                }
            }

            $this->conn->commit();
        } catch (\Exception $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }

        return $inserted;
    }

    public function getAbsencesByStudentIdAndStatus(int $studentId,String $status): array
    {
        $stmt = $this->conn->prepare("
        SELECT 
            a.id_absence,
            a.etat as statut,
            m.nom as matiere,
            c.date_debut
        FROM absences a
        JOIN cours c ON a.id_cours = c.id_cours
        JOIN matieres m ON c.id_matiere = m.id_matiere
        WHERE a.id_etudiant = :studentId and a.etat = :status
    ");

        $stmt->execute([':studentId' => $studentId ,':status' => $status]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $absences = [];
        foreach ($results as $result) {
            $absences[] = new Absences(
                $result['id_absence'],
                $studentId,
                $result['statut'],
                $result['matiere'] ,
                $result['date_debut']
            );
        }

        return $absences;
    }


    public function getAbsencesByStatus (string $status): array
    {
        $stmt = $this->conn->prepare("
        SELECT 
            a.id_absence,
            a.id_etudiant,
            a.etat as statut,
            c.date_debut
        FROM absences a
        LEFT JOIN cours c ON a.id_cours = c.id_cours
        WHERE a.etat = :status
        ORDER BY c.date_debut DESC
        ");
        $stmt->execute([':status' => $status]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $absences = [];
        foreach ($results as $result) {
            $absences[] = new Absences(
                $result['id_absence'],
                $result['id_etudiant'],
                $result['statut'],
                $result['date_debut']
            );
        }
        return $absences;
    }

    public function getAbsencesForResponsable(int $responsableId): array
    {
        $stmt = $this->conn->prepare("
        SELECT 
            a.id_absence,
            a.id_etudiant,
            a.etat as statut,
            m.nom as matiere,
            c.date_debut
        FROM absences a
        JOIN users u ON a.id_etudiant = u.id_user
        JOIN cours c ON a.id_cours = c.id_cours
        JOIN matieres m ON c.id_matiere = m.id_matiere
        WHERE u.role='ETUDIANT'
        ORDER BY c.date_debut DESC
    ");
        $stmt->execute();
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $absences = [];
        foreach ($results as $result) {
            $absences[] = new Absences(
                $result['id_absence'],
                $result['id_etudiant'],
                $result['statut'],
                $result['matiere'] ,
                $result['date_debut']
            );
        }
        return $absences;
    }

}