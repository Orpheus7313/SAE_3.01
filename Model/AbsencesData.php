<?php
require_once 'Absences.php';
require_once 'AbsencesDetailed.php';

global $pdo;
/**
 * Accès aux données des absences.
 *
 * Méthodes pour récupérer, lister et lier des absences,
 * en s'appuyant sur une instance PDO passée ou récupérée depuis le singleton Bdd.
 */
class AbsencesData
{
    /** @var \PDO Connexion PDO utilisée pour les opérations */
    private $conn;

    /**
     * Constructeur.
     *
     * @param \PDO|null $pdo Instance PDO optionnelle. Si non fournie, la classe utilise
     *                        le singleton Bdd::getInstance().
     * @throws \InvalidArgumentException Si aucune connexion PDO valide n'a pu être établie.
     */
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


    /**
     * Récupère la liste des absences pour un étudiant.
     *
     * @param int $studentId Identifiant de l'étudiant.
     * @return Absences[] Tableau d'objets Absences.
     */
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

    /**
     * Récupère les absences détaillées d'un étudiant (avec info matière, prof, dates).
     *
     * @param int $studentId Identifiant de l'étudiant.
     * @return AbsencesDetailed[] Tableau d'objets AbsencesDetailed.
     */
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

    /**
     * Lie un justificatif à une absence.
     *
     * @param int $idAbsence
     * @param int $idJustificatif
     * @return bool True si l'insertion a réussi.
     */
    public function linkJustificatifToAbsence(int $idAbsence, int $idJustificatif): bool
    {
        $sql = "INSERT INTO abs_justif (id_absence, id_justificatif) VALUES (:id_absence, :id_justificatif)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id_absence', $idAbsence, PDO::PARAM_INT);
        $stmt->bindValue(':id_justificatif', $idJustificatif, PDO::PARAM_INT);

        return $stmt->execute();
    }

    /**
     * Lie plusieurs justificatifs à une absence.
     *
     * @param int $idAbsence
     * @param int[] $idJustificatifs
     * @return int Nombre d'insertions réussies.
     */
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

    /**
     * Récupère les absences d'un étudiant filtrées par statut.
     *
     * @param int $studentId
     * @param string $status
     * @return Absences[]
     */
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

    /**
     * Récupère l'identifiant de l'étudiant à partir d'une absence.
     *
     * @param int $idAbsence
     * @return int|null Identifiant étudiant ou null si non trouvé.
     */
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

    /**
     * Récupèrent les id des absences d'un étudiant entre deux timestamps.
     *
     * @param int $studentId
     * @param string|null $startTs Timestamp de début (ou null pour borne ouverte)
     * @param string|null $endTs Timestamp de fin (ou null pour borne ouverte)
     * @return int[] Tableau d'identifiants d'absence.
     */
    public function getAbsenceIdsByStudentBetweenDates(int $studentId, ?string $startTs, ?string $endTs): array
    {
        $sql = "SELECT a.id_absence, c.date_debut, c.date_fin
    FROM absences a
    JOIN cours c ON a.id_cours = c.id_cours
    WHERE a.id_etudiant = :studentId";

        $params = [':studentId' => $studentId];

        // Use interval overlap: we consider an absence matches if its course interval [date_debut, date_fin]
        // overlaps with the provided interval [startTs, endTs]. This is more robust than checking only date_debut.
        if ($startTs !== null && $startTs !== '') {
            if ($endTs !== null && $endTs !== '') {
                $sql .= " AND NOT (c.date_fin < :start_ts OR c.date_debut > :end_ts)";
                $params[':start_ts'] = $startTs;
                $params[':end_ts'] = $endTs;
            } else {
                // Only start provided: match absences that end after or at start
                $sql .= " AND c.date_fin >= :start_ts";
                $params[':start_ts'] = $startTs;
            }
        } elseif ($endTs !== null && $endTs !== '') {
            // Only end provided: match absences that start before or at end
            $sql .= " AND c.date_debut <= :end_ts";
            $params[':end_ts'] = $endTs;
        }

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

    /**
     * Lie un justificatif à plusieurs absences (évite les doublons).
     *
     * @param int $idJustificatif
     * @param int[] $idAbsences
     * @return int Nombre d'insertions effectuées.
     */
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

    /**
     * Récupère les absences par statut (pour l'affichage du responsable pédagogique).
     *
     * @param string $status
     * @return array Tableau décrivant les absences.
     */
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

    /**
     * Récupère toutes les absences utiles au responsable pédagogique.
     *
     * @return array Tableau   contenant les informations nécessaires sur les absences.
     */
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


    /**
     * Récupère toutes les absences utiles au responsable pédagogique.
     * @param string|null $filterDate
     * @param string|null $filterStatut
     * @param int|null $filterStudent
     * @param int|null $limit
     * @param int|null $offset
     * @return array
     */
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



    /**
     * Compte le nombre d'absences des utilisateurs pour le responsable pédagogique avec des filtres optionnels.
     * @param string|null $filterDate
     * @param string|null $filterStatut
     * @param int|null $filterStudent
     * @return int
     */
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


    /**
     * Récupére les absences en attente pour l'historique des absences.
     * @return array
     */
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



    /**
     *Renvoie les détails d'une absence pour l'affichage dans details.php.
     * @param int $idAbsence
     * @return array|null
     */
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



    /**
     * Met à jour le statut d'une absence.
     * @param int $idAbsence
     * @param string $status
     * @return bool
     */
    public function setAbsenceStatus(int $idAbsence, string $status): bool
    {
        $sql = "UPDATE absences SET etat = :status WHERE id_absence = :idAbsence";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':status' => $status, ':idAbsence' => $idAbsence]);
    }

    // Récupérer les évaluations (contrôles) qui ont lieu le même jour que chaque absence d'un étudiant

    /**
     * Récupérer les évaluations (contrôles) qui ont lieu le même jour que chaque absence d'un étudiant
     * @param int $studentId
     * @return array
     */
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


        return array_values($result);
    }

    /**
     * Récupère les évaluations (contrôles) pour une liste d'IDs d'absence.
     * Retourne un tableau associatif indexé par id_absence avec les évaluations trouvées.
     *
     * @param int[] $absenceIds
     * @return array
     */
    public function getEvaluationsForAbsenceIds(array $absenceIds): array
    {
        if (empty($absenceIds)) {
            return [];
        }

        // build placeholders for the IN clause
        $placeholders = implode(',', array_fill(0, count($absenceIds), '?'));

        // We consider an evaluation relevant if:
        // - it is marked as controle (est_controle = TRUE)
        // AND
        // - it occurs the same calendar day as the absence course OR
        // - its time interval overlaps with the absence course interval.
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
                JOIN cours e ON e.est_controle = TRUE
                LEFT JOIN matieres m ON e.id_matiere = m.id_matiere
                LEFT JOIN users u ON e.id_enseignant = u.id_user
                WHERE a.id_absence IN (" . $placeholders . ")
                  AND (
                        DATE(c_abs.date_debut) = DATE(e.date_debut)
                        OR (e.date_debut <= c_abs.date_fin AND e.date_fin >= c_abs.date_debut)
                        OR (c_abs.date_debut BETWEEN e.date_debut AND e.date_fin)
                      )
                ORDER BY c_abs.date_debut, e.date_debut";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute(array_values($absenceIds));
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

        return $result;
    }

    /**
     * Récupère les évaluations qui ont lieu dans l'intervalle donné (inclus) — fallback lorsque
     * aucune évaluation n'est retrouvée via les absences liées.
     *
     * @param string|null $startTs
     * @param string|null $endTs
     * @return array Tableau d'évaluations: each => ['date_debut'=>..., 'date_fin'=>..., 'matiere'=>..., 'enseignant'=>...]
     */
    public function getEvaluationsInDateRange(?string $startTs, ?string $endTs): array
    {
        $sql = "SELECT e.id_cours, e.date_debut, e.date_fin, m.nom AS matiere, u.nom AS enseignant_nom, u.prenom AS enseignant_prenom
                FROM cours e
                LEFT JOIN matieres m ON e.id_matiere = m.id_matiere
                LEFT JOIN users u ON e.id_enseignant = u.id_user
                WHERE e.est_controle = TRUE";
        $params = [];

        // If both bounds provided: look for any evaluation that overlaps the interval [startTs, endTs]
        if ($startTs !== null && $startTs !== '' && $endTs !== null && $endTs !== '') {
            $sql .= " AND NOT (e.date_fin < :start OR e.date_debut > :end)";
            $params[':start'] = $startTs;
            $params[':end'] = $endTs;
        } elseif ($startTs !== null && $startTs !== '') {
            // only start provided: evaluations that end after start
            $sql .= " AND e.date_fin >= :start";
            $params[':start'] = $startTs;
        } elseif ($endTs !== null && $endTs !== '') {
            // only end provided: evaluations that start before end
            $sql .= " AND e.date_debut <= :end";
            $params[':end'] = $endTs;
        }

        $sql .= " ORDER BY e.date_debut";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'id_cours' => isset($r['id_cours']) ? (int)$r['id_cours'] : null,
                'date_debut' => $r['date_debut'] ?? null,
                'date_fin' => $r['date_fin'] ?? null,
                'matiere' => $r['matiere'] ?? null,
                'enseignant' => trim((($r['enseignant_nom'] ?? '') . ' ' . ($r['enseignant_prenom'] ?? '')))
            ];
        }

        return $out;
    }

}
