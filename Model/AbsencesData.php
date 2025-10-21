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
            a.etat,
            m.nom as matiere,
            c.id_cours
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
                $result['etat'],
                $result['matiere'] ,
                $result['id_cours']
            );
        }

        return $absences;
    }

    public function  getAbsencesByStudentIdIfInPending(int $studentId): array
    {
        $stmt = $this->conn->prepare("SELECT a.id_absence, a.motif, a.commentaire, a.statut
                                       FROM absences a 
                                       JOIN cours c ON a.id_cours = c.id_cours 
                                       WHERE a.id_etudiant = :studentId AND a.statut = :statut");
        $stmt->execute([':studentId' => $studentId, ':statut' => 'PENDING']);
        $results = $stmt->fetchAll();

        $absences = [];
        foreach ($results as $result) {
            $absences[] = new Absences(
                $result['id_absence'],
                $studentId,
                0,
                $result['motif'],
                $result['commentaire'],
                $result['statut']
            );
        }

        return $absences;

    }

}