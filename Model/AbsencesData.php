<?php
require_once 'Absences.php';
require_once 'AbsencesDetailed.php';

global $pdo;

class AbsencesData
{
    private $conn;

    public function __construct($pdo = null)
    {
        $conn = $pdo;
        // Check the global PDO connection if none is provided
        if ($conn === null) {
            if (isset($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof PDO) {
                $conn = $GLOBALS['pdo'];
            }
        }

        if ($conn === null && class_exists('Bdd')) {
            try {
                $bdd = Bdd::getInstance();
                $conn = $bdd->getConnection();
            } catch (\Exception $e) {
                // laisser $conn à null
            }
        }

        if ($conn === null) {
            throw new \InvalidArgumentException('AbsencesData requires a valid PDO connection; received null.');
        }

        $this->conn = $conn;
    }


    // Retrieve a student's absences by their ID
    public function getAbsencesByStudentId(int $studentId): array
    {
        $stmt = $this->conn->prepare("
        SELECT 
            a.id_absence,
            a.etat as status,
            m.nom as matiere,
            c.date_debut
        FROM absences a
        INNER JOIN cours c ON a.id_cours = c.id_cours
        INNER JOIN matieres m ON c.id_matiere = m.id_matiere
        WHERE a.id_etudiant = :studentId
    ");

        $stmt->execute([':studentId' => $studentId]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $absences = [];
        foreach ($results as $result) {
            $absences[] = new Absences(
                $result['id_absence'],
                $studentId,
                $result['status'],
                $result['matiere'],
                $result['date_debut']
            );
        }

        return $absences;
    }

    public function getAbsencesByStudentIdDetailed(int $studentId): array
    {
        $results = [];
        $sql = "SELECT id_absence, etat AS statut, matieres.nom as matiere, date_debut, date_fin, users.nom AS enseignant, est_controle AS controle, cours.cours_type
                FROM absences
                JOIN cours USING (id_cours)
                JOIN matieres USING (id_matiere)
                LEFT JOIN users ON (id_enseignant = id_user)
                WHERE id_etudiant = :id_etudiant;";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':id_etudiant', $studentId);
        $stmt->execute();
        $results = $stmt->fetchAll();

        $absenceDetailed = [];
        foreach ($results as $result) {
            $absenceDetailed[] = new AbsencesDetailed(
                $result['id_absence'],
                $studentId,
                $result['statut'],
                $result['matiere'],
                $result['date_debut'],
                $result['date_fin'],
                $result['enseignant'],
                $result['controle'],
                $result['cours_type']
            );
        }
        return $absenceDetailed;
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
            // Start a transaction only if none is active.
            $started = false;
            if (!$this->conn->inTransaction()) {
                $this->conn->beginTransaction();
                $started = true;
            }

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

            if ($started && $this->conn->inTransaction()) {
                $this->conn->commit();
            }
        } catch (\Exception $e) {
            if ($started && $this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }

        return $inserted;
    }

    public function getAbsencesByStudentIdAndStatus(int $studentId, string $status): array
    {
        $stmt = $this->conn->prepare("
        SELECT 
            a.id_absence,
            a.etat as status,
            m.nom as matiere,
            c.date_debut
        FROM absences a
        JOIN cours c ON a.id_cours = c.id_cours
        JOIN matieres m ON c.id_matiere = m.id_matiere
        WHERE a.id_etudiant = :studentId and a.etat = :status
    ");

        $stmt->execute([':studentId' => $studentId, ':status' => $status]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $absences = [];
        foreach ($results as $result) {
            $absences[] = new Absences(
                $result['id_absence'],
                $studentId,
                $result['status'],
                $result['matiere'],
                $result['date_debut']
            );
        }

        return $absences;
    }

    // New method: Retrieve the student ID from an absence
    public function getStudentIdByAbsenceId(int $idAbsence): ?int
    {
        $sql = "SELECT id_etudiant FROM absences WHERE id_absence = :id_absence LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id_absence' => $idAbsence]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($res && isset($res['id_etudiant'])) {
            return (int)$res['id_etudiant'];
        }
        return null;
    }

    // New method: Retrieve a student's absence IDs between two (inclusive) timestamps.
    // startTs ou endTs peuvent être null pour indiquer une borne ouverte (Erwann)
//    public function getAbsenceIdsByStudentBetweenDates(int $studentId, ?string $startTs, ?string $endTs): array
//    {
//        $sql = "SELECT a.id_absence, c.date_debut
//                FROM absences a
//                JOIN cours c ON a.id_cours = c.id_cours
//                WHERE a.id_etudiant = :studentId";
//
//        $params = [':studentId' => $studentId];
//
//        if ($startTs !== null && $endTs !== null) {
//            $sql .= " AND c.date_debut BETWEEN :start_ts AND :end_ts";
//            $params[':start_ts'] = $startTs;
//            $params[':end_ts'] = $endTs;
//        } elseif ($startTs !== null) {
//            $sql .= " AND c.date_debut >= :start_ts";
//            $params[':start_ts'] = $startTs;
//        } elseif ($endTs !== null) {
//            $sql .= " AND c.date_debut <= :end_ts";
//            $params[':end_ts'] = $endTs;
//        }
//
//        $sql .= " ORDER BY c.date_debut ASC";
//
//        $stmt = $this->conn->prepare($sql);
//        $stmt->execute($params);
//        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
//
//        $ids = [];
//        foreach ($results as $r) {
//            $ids[] = (int)$r['id_absence'];
//        }
//
//        return $ids;
//    }
    public function getAbsenceIdsByStudentBetweenDates(int $studentId, ?string $startTs, ?string $endTs): array
    {
        $sql = "SELECT a.id_absence, c.date_debut, c.date_fin
    FROM absences a
    JOIN cours c ON a.id_cours = c.id_cours
    WHERE a.id_etudiant = :studentId";

        $params = [':studentId' => $studentId];

        if ($startTs !== null && $endTs !== null) {
            $sql .= " AND c.date_debut >= :start_ts::timestamp AND c.date_debut <= (:end_ts::timestamp - INTERVAL '30 minutes')";
            $params[':start_ts'] = $startTs;
            $params[':end_ts'] = $endTs;
        }
//        elseif ($startTs !== null) {
//            $sql .= " AND c.date_debut >= :start_ts";
//            $params[':start_ts'] = $startTs;
//        } elseif ($endTs !== null) {
//            // compute 30-minute window start in PHP to ensure correct comparisons
//            $windowStart = (new \DateTime($endTs))->modify('-30 minutes')->format('Y-m-d H:i:s');
//            // require at least 30 minutes (1800 seconds) of overlap between the course and the 30-minute window
//            $sql .= " AND LEAST(UNIX_TIMESTAMP(c.date_fin), UNIX_TIMESTAMP(:end_ts)) - GREATEST(UNIX_TIMESTAMP(c.date_debut), UNIX_TIMESTAMP(:window_start)) >= 1800";
//            $params[':end_ts'] = $endTs;
//            $params[':window_start'] = $windowStart;
//        }

        $sql .= " ORDER BY c.date_debut";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $ids = [];
        foreach ($results as $r) {
            $ids[] = (int)$r['id_absence'];
        }

        return $ids;
    }

    // lier un justificatif à plusieurs absences (Erwann)
    public function linkJustificatifToMultipleAbsences(int $idJustificatif, array $idAbsences): int
    {
        if (empty($idAbsences)) {
            return 0;
        }

        $sqlInsert = "INSERT INTO abs_justif (id_absence, id_justificatif) VALUES (:id_absence, :id_justificatif)";
        $stmtInsert = $this->conn->prepare($sqlInsert);

        // Prepared statement to check existence and avoid duplicates
        $sqlCheck = "SELECT COUNT(1) as cnt FROM abs_justif WHERE id_absence = :id_absence AND id_justificatif = :id_justificatif";
        $stmtCheck = $this->conn->prepare($sqlCheck);

        $inserted = 0;

        try {
            // Start a transaction only if none is active.
            $started = false;
            if (!$this->conn->inTransaction()) {
                $this->conn->beginTransaction();
                $started = true;
            }

            foreach ($idAbsences as $aid) {
                $aid = (int)$aid;
                if ($aid <= 0) {
                    continue;
                }

                // check if the link already exists
                $stmtCheck->execute([':id_absence' => $aid, ':id_justificatif' => $idJustificatif]);
                $res = $stmtCheck->fetch(PDO::FETCH_ASSOC);
                if ($res && isset($res['cnt']) && (int)$res['cnt'] > 0) {
                    continue; // déjà lié
                }

                $stmtInsert->bindValue(':id_absence', $aid, PDO::PARAM_INT);
                $stmtInsert->bindValue(':id_justificatif', $idJustificatif, PDO::PARAM_INT);
                if ($stmtInsert->execute()) {
                    $inserted++;
                }
            }

            if ($started && $this->conn->inTransaction()) {
                $this->conn->commit();
            }
        } catch (\Exception $e) {
            if ($started && $this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }

        return $inserted;
    }

// Récupérer les absences par statut (Pending/Validate/Refused)
    public function getAbsencesByStatus(string $status): array
    {
        $stmt = $this->conn->prepare("
        SELECT 
            a.id_absence,
            a.id_etudiant,
            a.etat as status,
            c.id_matiere,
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
                $result['status'],
                $result['matiere'],
                $result['date_debut']
            );
        }
        return $absences;
    }

    // Retrieve all absences for the proper functioning of the academic manager's records.
    public function getAbsencesForResponsable(): array
    {
        $stmt = $this->conn->prepare("
              SELECT 
            a.id_absence,
            a.id_etudiant,
            u.nom as nom,
            u.prenom as prenom,
            a.etat as status,
            m.nom as matiere,
            c.date_debut,
            j.motif as motif
        FROM absences a
        INNER JOIN users u ON a.id_etudiant = u.id_user
        INNER JOIN cours c ON a.id_cours = c.id_cours
        INNER JOIN matieres m ON c.id_matiere = m.id_matiere
        INNER JOIN abs_justif ON abs_justif.id_absence = a.id_absence
        INNER JOIN justificatifs j ON abs_justif.id_justificatif = j.id_justificatif
        WHERE u.role='ETUDIANT' AND a.etat != 'PENDING'
        ORDER BY c.date_debut DESC
    ");
        $stmt->execute();
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $absences = [];
        foreach ($results as $r) {
            $absences[] = [
                'id_absence' => $r['id_absence'],
                'id_etudiant' => $r['id_etudiant'],
                'nom' => $r['nom'],
                'prenom' => $r['prenom'],
                'status' => $r['status'],
                'matiere' => $r['matiere'],
                'date_debut' => $r['date_debut'],
                'motif' => $r['motif'] ?? null
            ];
        }
        return $absences;
    }

    //  Retrieve absences for responsable with optional filters and pagination
    public function getAbsencesForResponsableFiltered(?string $filterDate = null, ?string $filterStatut = null, ?int $filterStudent = null, ?int $limit = null, ?int $offset = null): array
    {
        $sql = "SELECT DISTINCT a.id_absence, a.id_etudiant, u.nom as nom, u.prenom as prenom, a.etat as status, m.nom as matiere, c.date_debut, j.motif as motif
                FROM absences a
                 JOIN users u ON a.id_etudiant = u.id_user
                 JOIN cours c ON a.id_cours = c.id_cours
                 JOIN matieres m ON c.id_matiere = m.id_matiere
                LEFT JOIN abs_justif aj ON aj.id_absence = a.id_absence
                LEFT JOIN justificatifs j ON aj.id_justificatif = j.id_justificatif
                WHERE u.role = 'ETUDIANT' AND a.etat != 'PENDING'";

        $params = [];

        if ($filterDate !== null && $filterDate !== '') {
            $sql .= " AND DATE(c.date_debut) = :filterDate";
            $params[':filterDate'] = $filterDate;
        }
        if ($filterStatut !== null && $filterStatut !== '') {
            $sql .= " AND a.etat = :filterStatut";
            $params[':filterStatut'] = $filterStatut;
        }
        if ($filterStudent !== null && $filterStudent > 0) {
            $sql .= " AND a.id_etudiant = :filterStudent";
            $params[':filterStudent'] = $filterStudent;
        }

        $sql .= " ORDER BY c.date_debut DESC";

        if ($limit !== null && $offset !== null) {
            $sql .= " LIMIT :limit OFFSET :offset";
        }

        $stmt = $this->conn->prepare($sql);

        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }

        if ($limit !== null && $offset !== null) {
            $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        }

        $stmt->execute();
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $absences = [];
        foreach ($results as $r) {
            $absences[] = [
                'id_absence' => $r['id_absence'],
                'id_etudiant' => $r['id_etudiant'],
                'nom' => $r['nom'],
                'prenom' => $r['prenom'],
                'status' => $r['status'],
                'matiere' => $r['matiere'],
                'date_debut' => $r['date_debut'],
                'motif' => $r['motif'] ?? null
            ];
        }

        return $absences;
    }

    // New: count total absences matching optional filters for pagination
    public function countAbsencesForResponsableFiltered(?string $filterDate = null, ?string $filterStatut = null, ?int $filterStudent = null): int
    {
        $sql = "SELECT COUNT(DISTINCT a.id_absence) as cnt
                FROM absences a
                 JOIN users u ON a.id_etudiant = u.id_user
                 JOIN cours c ON a.id_cours = c.id_cours
                 JOIN matieres m ON c.id_matiere = m.id_matiere
                LEFT JOIN abs_justif aj ON aj.id_absence = a.id_absence
                LEFT JOIN justificatifs j ON aj.id_justificatif = j.id_justificatif
                WHERE u.role = 'ETUDIANT' AND a.etat != 'PENDING'";

        $params = [];

        if ($filterDate !== null && $filterDate !== '') {
            $sql .= " AND DATE(c.date_debut) = :filterDate";
            $params[':filterDate'] = $filterDate;
        }
        if ($filterStatut !== null && $filterStatut !== '') {
            $sql .= " AND a.etat = :filterStatut";
            $params[':filterStatut'] = $filterStatut;
        }
        if ($filterStudent !== null && $filterStudent > 0) {
            $sql .= " AND a.id_etudiant = :filterStudent";
            $params[':filterStudent'] = $filterStudent;
        }

        $stmt = $this->conn->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->execute();
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        return isset($res['cnt']) ? (int)$res['cnt'] : 0;
    }

    //Retrieve pending absences for the pending absence history
    public function getAbsencesPend(): array
    {
        $stmt = $this->conn->prepare("
        SELECT absences.id_absence, absences.id_etudiant, users.nom, users.prenom, absences.etat AS status, matieres.nom as matiere, cours.date_debut, justificatifs.motif
FROM absences
JOIN users ON(id_etudiant=users.id_user)
JOIN cours ON(absences.id_cours=cours.id_cours)
JOIN matieres ON(cours.id_matiere=matieres.id_matiere)
LEFT JOIN abs_justif ON(absences.id_absence=abs_justif.id_absence)
LEFT JOIN justificatifs ON(abs_justif.id_justificatif=justificatifs.id_justificatif)
WHERE users.role='ETUDIANT' AND absences.etat='PENDING';
    ");
        $stmt->execute();
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $absences = [];
        foreach ($results as $r) {
            $absences[] = [
                'id_absence' => $r['id_absence'],
                'id_etudiant' => $r['id_etudiant'],
                'nom' => $r['nom'],
                'prenom' => $r['prenom'],
                'status' => $r['status'],
                'matiere' => $r['matiere'],
                'date_debut' => $r['date_debut'],
                'motif' => $r['motif'] ?? null
            ];
        }
        return $absences;
    }

    // Obtain the data for an absence to view its details.
    public function getAbsenceDetailsById(int $idAbsence): ?array
    {
        $sql = "
        SELECT 
            abs.id_absence,
            abs.etat AS statut_absence,
            u.id_user AS id_etudiant,
            u.nom AS nom_etudiant,
            u.prenom AS prenom_etudiant,
            c.id_cours,
            c.date_debut,
            c.date_fin,
            c.cours_type AS type_cours,
            c.est_controle AS controle,
            m.nom AS nom_matiere
        FROM absences abs
        JOIN users u ON abs.id_etudiant = u.id_user
        JOIN cours c ON abs.id_cours = c.id_cours
        LEFT JOIN matieres m ON c.id_matiere = m.id_matiere
        WHERE abs.id_absence = :idAbsence
    ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':idAbsence' => $idAbsence]);

        $result = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    // Update the status of an absence
    public function setAbsenceStatus(int $idAbsence, string $status): bool
    {
        $sql = "UPDATE absences SET etat = :status WHERE id_absence = :idAbsence";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':status' => $status, ':idAbsence' => $idAbsence]);
    }

    // Récupérer les évaluations (contrôles) qui ont lieu le même jour que chaque absence d'un étudiant
    public function getEvaluationsOnAbsenceDays(int $studentId): array
    {
        $sql = "SELECT a.id_absence,
                       c_abs.date_debut AS absence_dt,
                       e.id_cours AS eval_id_cours,
                       e.date_debut AS eval_date_debut,
                       e.date_fin AS eval_date_fin,
                       m.nom AS matiere,
                       u.nom AS enseignant_nom,
                       u.prenom AS enseignant_prenom
                FROM absences a
                JOIN cours c_abs ON a.id_cours = c_abs.id_cours
                JOIN cours e ON DATE(c_abs.date_debut) = DATE(e.date_debut) AND e.est_controle = TRUE
                LEFT JOIN matieres m ON e.id_matiere = m.id_matiere
                LEFT JOIN users u ON e.id_enseignant = u.id_user
                WHERE a.id_etudiant = :studentId
                ORDER BY c_abs.date_debut, e.date_debut";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':studentId' => $studentId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $result = [];
        foreach ($rows as $r) {
            $aid = (int)$r['id_absence'];
            if (!isset($result[$aid])) {
                $result[$aid] = [
                    'id_absence' => $aid,
                    'absence_date' => $r['absence_dt'],
                    'evaluations' => []
                ];
            }

            $result[$aid]['evaluations'][] = [
                'id_cours' => isset($r['eval_id_cours']) ? (int)$r['eval_id_cours'] : null,
                'date_debut' => $r['eval_date_debut'] ?? null,
                'date_fin' => $r['eval_date_fin'] ?? null,
                'matiere' => $r['matiere'] ?? null,
                'enseignant' => trim((($r['enseignant_nom'] ?? '') . ' ' . ($r['enseignant_prenom'] ?? '')))
            ];
        }

        // Retourner les valeurs réindexées (liste d'absences)
        return array_values($result);
    }

}

