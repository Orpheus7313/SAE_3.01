<?php
// Model/EvaluationData.php

require_once __DIR__ . '/Bdd.php';

class EvaluationData
{
    private $conn;

    public function __construct($pdo)
    {
        $this->conn = $pdo;
    }

    /**
     * Compte les évaluations (cours où est_controle = true) par matière entre deux dates (inclusives).
     * Retourne un tableau associatif: [id_matiere => ['matiere' => nom, 'count' => nb, 'cours' => [cours rows]]]
     */
    public function countEvaluationsByMatiere(?string $startDate = null, ?string $endDate = null): array
    {
        $sql = "SELECT m.id_matiere, m.nom AS matiere, COUNT(c.id_cours) AS nb_evals
                FROM cours c
                JOIN matieres m ON c.id_matiere = m.id_matiere
                WHERE c.est_controle = TRUE";

        $params = [];
        if ($startDate !== null) {
            $sql .= " AND c.date_debut >= :start";
            $params[':start'] = $startDate;
        }
        if ($endDate !== null) {
            $sql .= " AND c.date_debut <= :end";
            $params[':end'] = $endDate;
        }

        $sql .= " GROUP BY m.id_matiere, m.nom ORDER BY nb_evals DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $result = [];
        foreach ($rows as $r) {
            $mid = (int)$r['id_matiere'];
            $result[$mid] = [
                'matiere' => $r['matiere'],
                'count' => (int)$r['nb_evals']
            ];
        }

        return $result;
    }

    /**
     * Récupère les cours évalués (est_controle = true) pour une matière dans une plage de dates.
     */
    public function getEvaluationsForMatiere(int $idMatiere, ?string $startDate = null, ?string $endDate = null): array
    {
        $sql = "SELECT id_cours, date_debut, date_fin, id_enseignant FROM cours WHERE est_controle = TRUE AND id_matiere = :id_matiere";
        $params = [':id_matiere' => $idMatiere];
        if ($startDate !== null) {
            $sql .= " AND date_debut >= :start";
            $params[':start'] = $startDate;
        }
        if ($endDate !== null) {
            $sql .= " AND date_debut <= :end";
            $params[':end'] = $endDate;
        }

        $sql .= " ORDER BY date_debut";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Pour un cours évalué donné, récupère la liste des étudiants absents (id_utilisateur, nom, prenom, id_absence)
     */
    public function getAbsentStudentsForCours(int $idCours): array
    {
        $sql = "SELECT u.id_utilisateur AS id_utilisateur, u.nom, u.prenom, a.id_absence
                FROM absences a
                JOIN utilisateurs u ON a.id_etudiant = u.id_utilisateur
                WHERE a.id_cours = :id_cours";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id_cours' => $idCours]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Récupère le nombre total de rattrapages à organiser = nombre d'évaluations où >0 étudiants absents
     * Retourne ['total_eval' => X, 'eval_with_absents' => Y]
     */
    public function getRattrapageCounts(?string $startDate = null, ?string $endDate = null): array
    {
        // Récupérer tous les cours évalués dans la plage
        $sql = "SELECT id_cours FROM cours WHERE est_controle = TRUE";
        $params = [];
        if ($startDate !== null) {
            $sql .= " AND date_debut >= :start";
            $params[':start'] = $startDate;
        }
        if ($endDate !== null) {
            $sql .= " AND date_debut <= :end";
            $params[':end'] = $endDate;
        }

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $cours = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);

        $total = count($cours);
        $withAbs = 0;
        foreach ($cours as $c) {
            $sql2 = "SELECT COUNT(1) FROM absences WHERE id_cours = :id_cours";
            $s2 = $this->conn->prepare($sql2);
            $s2->execute([':id_cours' => $c]);
            $cnt = (int)$s2->fetchColumn();
            if ($cnt > 0) $withAbs++;
        }

        return ['total_eval' => $total, 'eval_with_absents' => $withAbs];
    }
}

