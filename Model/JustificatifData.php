<?php


require_once __DIR__ . '/Justificatif.php';
require_once __DIR__ . '/JustificatifDetailed.php';

/**
 * Classe d'accès aux données pour les justificatifs.
 *
 * Fournit des méthodes pour récupérer, insérer et lier des fichiers aux justificatifs,
 * ainsi que pour obtenir des informations concernant les justificatifs liés
 * à des absences. Cette classe attend une instance de PDO configurée et la réutilise
 * pour exécuter les requêtes.
 */
class JustificatifData
{
    /**
     * Instance PDO connectée à la base de données.
     * @var \PDO
     */
    private $conn;

    /**
     * Constructeur.
     *
     * @param \PDO $pdo Instance PDO déjà configurée et connectée.
     */
    public function __construct($pdo)
    {
        $this->conn = $pdo;
    }


    /**
     * Récupère un justificatif par son identifiant.
     *
     * @param int $id Identifiant du justificatif.
     * @return Justificatif|null L'objet Justificatif ou null s'il n'existe pas.
     */
    public function getJustificatifById(int $id): ?Justificatif
    {
        // Utiliser LEFT JOIN pour récupérer le justificatif même si aucun fichier n'est lié
        $stmt = $this->conn->prepare("SELECT j.*, aj.id_absence AS id_absence, f.nom AS nom_fichier, f.chemin AS chemin_fichier
          FROM justificatifs as j
          LEFT JOIN abs_justif aj USING (id_justificatif)
          LEFT JOIN fichiers f ON f.id_justificatif = j.id_justificatif
         WHERE j.id_justificatif = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$result) {
            return null;
        }

        // Normaliser les valeurs pour correspondre aux types attendus par le constructeur
        $idJustif = isset($result['id_justificatif']) ? (int)$result['id_justificatif'] : 0;
        $idAbsence = isset($result['id_absence']) ? (int)$result['id_absence'] : 0;
        $dateDebut = $result['date_debut'] ?? '';
        $dateFin = $result['date_fin'] ?? '';
        $motif = $result['motif'] ?? '';
        $commentaire = $result['commentaire'] ?? '';
        $nomFichier = $result['nom_fichier'] ?? $result['nom'] ?? null;
        $cheminFichier = $result['chemin_fichier'] ?? $result['chemin'] ?? null;
        $etat = $result['etat'] ?? null;

        return new Justificatif(
            $idJustif,
            $idAbsence,
            $dateDebut,
            $dateFin,
            $motif,
            $commentaire,
            $nomFichier,
            $cheminFichier,
            $etat
        );
    }

    /**
     * Insère un nouveau justificatif et lie les fichiers fournis.
     *
     * @param int|null $idAbsence Identifiant de l'absence associée
     * @param string|null $startTs Date/heure de début (format compatible DB) ou null.
     * @param string|null $endTs Date/heure de fin (format compatible DB) ou null.
     * @param string $motif Motif du justificatif.
     * @param string $commentaire Commentaire additionnel.
     * @param array|null $files Tableau décrivant les fichiers à lier
     * @return int Identifiant du justificatif inséré.
     * @throws \Exception En cas d'erreur d'insertion ou d'impossibilité de récupérer l'identifiant.
     */
    public function insertJustificatif($idAbsence, $startTs, $endTs, $motif, $commentaire, $files)
    {
        $driver = $this->conn->getAttribute(\PDO::ATTR_DRIVER_NAME);

        if ($driver === 'pgsql') {
            $sql = "INSERT INTO justificatifs (date_debut, date_fin, motif, commentaire)
                    VALUES (:start_ts, :end_ts, :motif, :commentaire)
                    RETURNING id_justificatif";
            $stmt = $this->conn->prepare($sql);

            $stmt->bindValue(':start_ts', $startTs !== null ? $startTs : null, \PDO::PARAM_STR);
            $stmt->bindValue(':end_ts', $endTs !== null ? $endTs : null, \PDO::PARAM_STR);
            $stmt->bindValue(':motif', $motif, \PDO::PARAM_STR);
            $stmt->bindValue(':commentaire', $commentaire, \PDO::PARAM_STR);

            if (!$stmt->execute()) {
                $error = $stmt->errorInfo();
                throw new \Exception('Erreur insertion justificatif: ' . ($error[2] ?? 'inconnue'));
            }

            $id = $stmt->fetchColumn();
            if (!$id) {
                throw new \Exception('Impossible de récupérer l\'identifiant du justificatif inséré.');
            }
            $this->linkFichiersToJustificatif($files, (int)$id);

            return (int)$id;
        } else {
            // MySQL / SQLite branch - no RETURNING, use lastInsertId()
            $sql = "INSERT INTO justificatifs (date_debut, date_fin, motif, commentaire)
                    VALUES (:start_ts, :end_ts, :motif, :commentaire)";
            $stmt = $this->conn->prepare($sql);

            $stmt->bindValue(':start_ts', $startTs !== null ? $startTs : null, \PDO::PARAM_STR);
            $stmt->bindValue(':end_ts', $endTs !== null ? $endTs : null, \PDO::PARAM_STR);
            $stmt->bindValue(':motif', $motif, \PDO::PARAM_STR);
            $stmt->bindValue(':commentaire', $commentaire, \PDO::PARAM_STR);

            if (!$stmt->execute()) {
                $error = $stmt->errorInfo();
                throw new \Exception('Erreur insertion justificatif: ' . ($error[2] ?? 'inconnue'));
            }

            // Récupérer l'id via lastInsertId
            $lastId = $this->conn->lastInsertId();
            if (empty($lastId)) {
                throw new \Exception('Impossible de récupérer l\'identifiant du justificatif inséré (lastInsertId vide).');
            }
            $this->linkFichiersToJustificatif($files, (int)$lastId);

            return (int)$lastId;
        }
    }
    // Récupère tous les justificatifs liés à une absence

    /**
     * Récupère tous les justificatifs liés à une absence donnée.
     *
     * @param int $idAbsence Identifiant de l'absence.
     * @return Justificatif[] Tableau d'objets Justificatif (vide si aucun résultat).
     */
    public function getJustificatifsByAbsence(int $idAbsence): array
    {
        $stmt = $this->conn->prepare("SELECT * FROM justificatifs j
            JOIN abs_justif aj USING(id_justificatif)
            LEFT JOIN fichiers f USING (id_justificatif)
            WHERE aj.id_absence = :id_absence
            ORDER BY j.id_justificatif");
        $stmt->execute([':id_absence' => $idAbsence]);
        $results = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $map = [];
        foreach ($results as $result) {
            $jid = (int)($result['id_justificatif'] ?? 0);
            if ($jid <= 0) continue;
            if (!isset($map[$jid])) {
                // Build Justificatif using available fields; if fichier absent, pass nulls
                $map[$jid] = new Justificatif(
                    $jid,
                    (int)($result['id_absence'] ?? 0),
                    $result['date_debut'] ?? '',
                    $result['date_fin'] ?? '',
                    $result['motif'] ?? '',
                    $result['commentaire'] ?? '',
                    $result['nom'] ?? null,
                    $result['chemin'] ?? null
                );
            } else {
                // already have an instance for this justificatif; skip additional file rows
                continue;
            }
        }

        // Return the values (Justificatif objects) reindexed as array
        return array_values($map);
    }

    /**
     * Récupère les justificatifs dont l'état correspond à la valeur fournie.
     *
     * @param string $etat État recherché (ex: 'PENDING', 'VALIDATE', 'DECLINED').
     * @return Justificatif[] Tableau d'objets Justificatif.
     */
    public function getJustificatifsByEtat(String $etat): array {
        // On joint abs_justif et fichiers mais on peut avoir plusieurs lignes par justificatif.
        // Nous allons dédupliquer en PHP pour ne renvoyer qu'une instance par id_justificatif.
        $sql = "SELECT j.*, aj.id_absence AS id_absence, f.nom AS nom_fichier, f.chemin AS chemin_fichier
                FROM justificatifs j
                LEFT JOIN abs_justif aj USING (id_justificatif)
                LEFT JOIN fichiers f USING (id_justificatif)
                WHERE j.etat = :etat
                ORDER BY j.id_justificatif";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':etat' => $etat]);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $map = [];
        foreach ($rows as $row) {
            $jid = (int)($row['id_justificatif'] ?? 0);
            if ($jid <= 0) continue;
            if (!isset($map[$jid])) {
                $map[$jid] = new Justificatif(
                    $jid,
                    (int)($row['id_absence'] ?? 0),
                    $row['date_debut'] ?? '',
                    $row['date_fin'] ?? '',
                    $row['motif'] ?? '',
                    $row['commentaire'] ?? '',
                    $row['nom_fichier'] ?? $row['nom'] ?? '',
                    $row['chemin_fichier'] ?? $row['chemin'] ?? ''
                );
            }
            // sinon on a déjà l'instance, on ignore les lignes supplémentaires (autres fichiers/absences)
        }

        return array_values($map);
    }

    /**
     * Récupère les justificatifs en détail (pour affichage côté étudiant) et en état PENDING.
     *
     * @param int $studentId Identifiant de l'étudiant.
     * @return JustificatifDetailed[] Tableau d'objets JustificatifDetailed (vide si aucun résultat).
     */
    public function getJustificatifsPENDINGByStudentIdDetailed(int $studentId): array
    {
        $results = [];
        $sql = "SELECT justificatifs.id_justificatif,
                id_absence,
                cours.date_debut as db,
                cours.date_fin as df,
                motif,
                commentaire,
                u_etu.identifiant as ine,
                u_etu.nom as nom,
                u_etu.prenom as prenom,
                matieres.nom as nom_matiere,
                cours.type as type,
                est_controle,
                u_profs.nom as prof
        FROM justificatifs
        JOIN abs_justif USING (id_justificatif)
        JOIN absences USING (id_absence)
        JOIN users AS u_etu ON (id_etudiant = u_etu.id_user)
        JOIN cours USING (id_cours)
        JOIN fichiers ON (fichiers.id_justificatif = justificatifs.id_justificatif)
        JOIN users AS u_profs ON (id_enseignant = u_profs.id_user)
        JOIN matieres USING (id_matiere)
    WHERE id_etudiant = :id_etudiant AND justificatifs.etat = 'PENDING'";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':id_etudiant', $studentId);
        $stmt->execute();
        $results = $stmt->fetchAll();

        $justifDetailed = [];
        foreach ($results as $result) {
            $justifDetailed[] = new JustificatifDetailed(
              $result['id_justificatif'],            // idJustificatif
              $result['id_absence'],                 // idAbsence
              $result['db'],                         // dateDebut
              $result['df'],                         // dateFin
              $result['motif'],                      // motif
              $result['commentaire'],                // commentaire
              (int)($result['ine'] ?? 0),            // etuINE
              $result['nom_etu'] ?? '',              // nomEtu
              $result['prenom_etu'] ?? '',           // prenomEtu
              $result['nom_matiere'] ?? '',          // nomCours
              $result['type'] ?? '',                 // coursType
              (bool)($result['est_controle'] ?? false), // controle
              $result['prof'] ?? '',                 // nomEnseignant
              $result['nom'] ?? null,        // nomFichier
              $result['chemin'] ?? null,     // cheminFichier
              $result['etat'] ?? null        // etat
            );
        }
        return $justifDetailed;
    }

    /**
     * Indique, pour une liste d'ids d'absence, si chaque absence possède au moins
     * un justificatif enregistré.
     *
     * Retourne un tableau associatif id_absence => bool.
     * @param int[] $ids Liste d'identifiants d'absence.
     * @return array Tableau associatif (int => bool).
     */
    public function hasJustificatifsForAbsences(array $ids): array
    {
        $result = [];
        if (empty($ids)) return $result;

        // normaliser en entiers uniques
        $ids = array_values(array_unique(array_map('intval', $ids)));

        // construire placeholders
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = "SELECT DISTINCT id_absence FROM abs_justif WHERE id_absence IN ($placeholders)";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($ids);

        $found = $stmt->fetchAll(\PDO::FETCH_COLUMN, 0);
        $foundMap = [];
        foreach ($found as $f) {
            $foundMap[(int)$f] = true;
        }

        // remplir le résultat pour chaque id demandé
        foreach ($ids as $id) {
            $result[(int)$id] = isset($foundMap[(int)$id]);
        }

        return $result;
    }
    /**
     * Pour un ensemble d'absences, récupère les justificatifs associés avec la plage
     * date_debut->date_fin ainsi que la liste d'ids des absences couvertes pour chaque justificatif.
     *
     * Cette méthode regroupe visuellement plusieurs absences sous un
     * même justificatif (une seule entité justificatif contenant plusieurs fichiers).
     *
     * @param int[] $absenceIds Liste d'identifiants d'absence.
     * @return array Tableau d'objets associatifs contenant :
     *               - id_justificatif (int)
     *               - absence_ids (int[])
     *               - start_dt (string|null)
     *               - end_dt (string|null)
     *               - nom_fichier (string|null)
     *               - chemin_fichier (string|null)
     */
    public function getJustificatifsRangesForAbsences(array $absenceIds): array
    {
        $result = [];
        if (empty($absenceIds)) return $result;

        // normaliser
        $absenceIds = array_values(array_unique(array_map('intval', $absenceIds)));

        $placeholders = implode(',', array_fill(0, count($absenceIds), '?'));

        // Choisir la fonction d'agrégation selon le driver
        $driver = $this->conn->getAttribute(\PDO::ATTR_DRIVER_NAME);
        if ($driver === 'pgsql') {
            $agg = "string_agg(aj.id_absence::text, ',')"; // Postgres
        } else {
            $agg = "GROUP_CONCAT(aj.id_absence)"; // MySQL / SQLite
        }

        $sql = "SELECT aj.id_justificatif AS id_justificatif, $agg AS absence_ids, MIN(j.date_debut) AS start_dt, MAX(j.date_fin) AS end_dt, f.nom, f.chemin
                FROM abs_justif aj
                JOIN justificatifs j USING (id_justificatif)
                JOIN fichiers f ON (f.id_justificatif = j.id_justificatif)
                WHERE aj.id_absence IN ($placeholders)
                GROUP BY aj.id_justificatif, f.nom, f.chemin";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($absenceIds);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        foreach ($rows as $r) {
            $ids = [];
            if (!empty($r['absence_ids'])) {
                $ids = array_map('intval', explode(',', $r['absence_ids']));
            }

            $result[] = [
                'id_justificatif' => (int)($r['id_justificatif'] ?? 0),
                'absence_ids'     => $ids,
                'start_dt'        => $r['start_dt'] ?? null,
                'end_dt'          => $r['end_dt'] ?? null,
                'nom_fichier'     => $r['nom'] ?? null,
                'chemin_fichier'  => $r['chemin'] ?? null,
            ];
        }

        return $result;
    }

    /**
     * Récupère la liste des absences et informations de cours liées à un justificatif.
     *
     * @param int $idJustificatif Identifiant du justificatif.
     * @return array[] Tableau de lignes associatives :
     *                 - id_absence (int)
     *                 - id_cours (int|null)
     *                 - date_debut (string|null)
     *                 - date_fin (string|null)
     *                 - nom_matiere (string|null)
     *                 - cours_type (string|null)
     *                 - est_controle (bool)
     *                 - enseignant_nom (string|null)
     *                 - enseignant_prenom (string|null)
     */
    public function getAbsencesdataForJustificatif(int $idJustificatif): array
    {
        $sql = "SELECT a.id_absence, c.id_cours, c.date_debut, c.date_fin, m.nom AS nom_matiere, c.type, c.est_controle,
                       u.nom AS enseignant_nom, u.prenom AS enseignant_prenom,
                       u_etu.id_user AS id_etudiant, u_etu.nom AS nom, u_etu.prenom AS prenom
                FROM abs_justif aj
                JOIN absences a ON aj.id_absence = a.id_absence
                JOIN cours c ON a.id_cours = c.id_cours
                LEFT JOIN matieres m ON c.id_matiere = m.id_matiere
                LEFT JOIN users u ON c.id_enseignant = u.id_user
                LEFT JOIN users u_etu ON a.id_etudiant = u_etu.id_user
                WHERE aj.id_justificatif = :jid
                ORDER BY c.date_debut ASC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':jid' => $idJustificatif]);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $result = [];
        foreach ($rows as $r) {
            $result[] = [
                'id_absence' => (int)($r['id_absence'] ?? 0),
                'id_cours' => isset($r['id_cours']) ? (int)$r['id_cours'] : null,
                'date_debut' => $r['date_debut'] ?? null,
                'date_fin' => $r['date_fin'] ?? null,
                'nom_matiere' => $r['nom_matiere'] ?? null,
                'type' => $r['type'] ?? null,
                'est_controle' => isset($r['est_controle']) ? (bool)$r['est_controle'] : false,
                'enseignant_nom' => $r['enseignant_nom'] ?? null,
                'enseignant_prenom' => $r['enseignant_prenom'] ?? null,
                // student info (now provided)
                'id_etudiant' => isset($r['id_etudiant']) ? (int)$r['id_etudiant'] : null,
                'prenom' => $r['prenom'] ?? null,
                'nom' => $r['nom'] ?? null,
            ];
        }

        return $result;
    }

    /**
     * Met à jour l'état d'un justificatif.
     * @param int $idJustificatif
     * @param string $etat
     * @return bool
     */
    public function setEtatJustificatif(int $idJustificatif, string $etat): bool
    {
        // First, check current state to avoid overriding final states
        $stmt = $this->conn->prepare('SELECT etat FROM justificatifs WHERE id_justificatif = :jid');
        $stmt->execute([':jid' => $idJustificatif]);
        $current = $stmt->fetch(\PDO::FETCH_ASSOC);
        $currentEtat = $current['etat'] ?? null;
        if ($currentEtat !== null) {
            $c = strtoupper((string)$currentEtat);
            if (in_array($c, ['VALIDATE', 'DECLINED'], true)) {
                // Do not change final states
                return false;
            }
        }

        $stmt2 = $this->conn->prepare('UPDATE justificatifs SET etat = :etat WHERE id_justificatif = :jid');
        return $stmt2->execute([':etat' => $etat, ':jid' => $idJustificatif]);
    }

    /**
     * Met à jour l'état de toutes les absences liées à un justificatif.
     * Retourne le nombre d'absences mises à jour.
     * @param int $idJustificatif
     * @param string $etat
     * @return int
     */
    public function setEtatAbsencesForJustificatif(int $idJustificatif, string $etat): int
    {
        // Récupérer les absences liées
        $stmt = $this->conn->prepare('SELECT id_absence FROM abs_justif WHERE id_justificatif = :jid');
        $stmt->execute([':jid' => $idJustificatif]);
        $rows = $stmt->fetchAll(\PDO::FETCH_COLUMN, 0);

        if (empty($rows)) return 0;

        $update = $this->conn->prepare('UPDATE absences SET etat = :etat WHERE id_absence = :aid');
        $count = 0;
        foreach ($rows as $aid) {
            if ($update->execute([':etat' => $etat, ':aid' => (int)$aid])) $count++;
        }
        return $count;
    }

    /**
     * Récupère les étudiants liés à un justificatif.
     *
     * @param int $idJustificatif Identifiant du justificatif.
     * @return array Tableau d'étudiants (id, prenom, nom).
     */
    public function getStudentsForJustificatif(int $idJustificatif): array
    {
        $sql = "SELECT DISTINCT u_etu.id_user AS id_etudiant, u_etu.prenom AS prenom, u_etu.nom AS nom
                FROM abs_justif aj
                JOIN absences a ON aj.id_absence = a.id_absence
                JOIN users u_etu ON a.id_etudiant = u_etu.id_user
                WHERE aj.id_justificatif = :jid";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':jid' => $idJustificatif]);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $students = [];
        foreach ($rows as $r) {
            $students[] = [
                'id' => isset($r['id_etudiant']) ? (int)$r['id_etudiant'] : null,
                'prenom' => $r['prenom'] ?? null,
                'nom' => $r['nom'] ?? null,
            ];
        }
        return $students;
    }

    /**
     * Récupère les justificatifs filtrés pour l'affichage du responsable pédagogique
     * avec pagination. Les filtres sont appliqués sur les champs du justificatif
     * (date_debut, etat) et sur les étudiants liés via les absences.
     *
     * @param string|null $filterDate Date au format YYYY-MM-DD appliquée sur j.date_debut
     * @param string|null $filterStatut Etat du justificatif (ex: 'VALIDATE')
     * @param int|null $filterStudent Id de l'étudiant
     * @param int|null $limit
     * @param int|null $offset
     * @return array Tableau associatif décrivant chaque justificatif (une ligne par justificatif)
     */
    public function getJustificatifsForResponsableFiltered(?string $filterDate = null, ?string $filterStatut = null, ?int $filterStudent = null, ?int $limit = null, ?int $offset = null, bool $requireFile = false): array
    {
        $sql = "SELECT DISTINCT j.id_justificatif, j.date_debut, j.date_fin, j.motif, j.commentaire, j.etat AS status, f.nom AS nom_fichier, f.chemin AS chemin_fichier, aj.id_absence, u_etu.id_user AS id_etudiant, u_etu.prenom AS prenom, u_etu.nom AS nom_etudiant
                FROM justificatifs j
                LEFT JOIN fichiers f ON f.id_justificatif = j.id_justificatif
                LEFT JOIN abs_justif aj ON aj.id_justificatif = j.id_justificatif
                LEFT JOIN absences a ON a.id_absence = aj.id_absence
                LEFT JOIN users u_etu ON a.id_etudiant = u_etu.id_user
                WHERE 1=1";

        $params = [];
        if ($filterDate !== null && $filterDate !== '') {
            $sql .= " AND DATE(j.date_debut) = :filterDate";
            $params[':filterDate'] = $filterDate;
        }
        // Support 'NO_PENDING' special value to exclude pending justificatifs
        if ($filterStatut === 'NO_PENDING') {
            $sql .= " AND (j.etat IS NULL OR j.etat != 'PENDING')";
        } elseif ($filterStatut !== null && $filterStatut !== '') {
            $sql .= " AND j.etat = :filterStatut";
            $params[':filterStatut'] = $filterStatut;
        }
        if ($filterStudent !== null && $filterStudent > 0) {
            $sql .= " AND a.id_etudiant = :filterStudent";
            $params[':filterStudent'] = $filterStudent;
        }

        // If caller requests only justificatifs with files, add condition on fichiers
        if ($requireFile) {
            $sql .= " AND (f.chemin IS NOT NULL OR f.nom IS NOT NULL)";
        }

        $sql .= " ORDER BY j.date_debut DESC";

        if ($limit !== null && $offset !== null) {
            $sql .= " LIMIT :limit OFFSET :offset";
        }

        $stmt = $this->conn->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        if ($limit !== null && $offset !== null) {
            $stmt->bindValue(':limit', (int)$limit, \PDO::PARAM_INT);
            $stmt->bindValue(':offset', (int)$offset, \PDO::PARAM_INT);
        }

        $stmt->execute();
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        // dédupliquer par id_justificatif (nous voulons une entrée par justificatif)
        $map = [];
        foreach ($rows as $r) {
            $jid = (int)($r['id_justificatif'] ?? 0);
            if ($jid <= 0) continue;
            if (!isset($map[$jid])) {
                $map[$jid] = [
                    'id_justificatif' => $jid,
                    'date_debut' => $r['date_debut'] ?? null,
                    'date_fin' => $r['date_fin'] ?? null,
                    'motif' => $r['motif'] ?? null,
                    'commentaire' => $r['commentaire'] ?? null,
                    'nom_fichier' => $r['nom_fichier'] ?? $r['nom'] ?? null,
                    'chemin_fichier' => $r['chemin_fichier'] ?? $r['chemin'] ?? null,
                    'status' => $r['status'] ?? null,
                    'id_etudiant' => isset($r['id_etudiant']) ? (int)$r['id_etudiant'] : null,
                    'prenom' => $r['prenom'] ?? '',
                    'nom' => $r['nom_etudiant'] ?? ''
                ];
            }
        }

        return array_values($map);
    }

    /**
     * Compte le nombre distinct de justificatifs pour le responsable avec filtres.
     *
     * @param string|null $filterDate
     * @param string|null $filterStatut
     * @param int|null $filterStudent
     * @return int
     */
    public function countJustificatifsForResponsableFiltered(?string $filterDate = null, ?string $filterStatut = null, ?int $filterStudent = null, bool $requireFile = false): int
    {
        $sql = "SELECT COUNT(DISTINCT j.id_justificatif) AS cnt
                FROM justificatifs j
                LEFT JOIN abs_justif aj ON aj.id_justificatif = j.id_justificatif
                LEFT JOIN absences a ON a.id_absence = aj.id_absence
                LEFT JOIN fichiers f ON f.id_justificatif = j.id_justificatif
                WHERE 1=1";

        $params = [];
        if ($filterDate !== null && $filterDate !== '') {
            $sql .= " AND DATE(j.date_debut) = :filterDate";
            $params[':filterDate'] = $filterDate;
        }
        // Support for special marker 'NO_PENDING' which means: exclude PENDING
        if ($filterStatut === 'NO_PENDING') {
            $sql .= " AND (j.etat IS NULL OR j.etat != 'PENDING')";
        } elseif ($filterStatut !== null && $filterStatut !== '') {
            $sql .= " AND j.etat = :filterStatut";
            $params[':filterStatut'] = $filterStatut;
        }
        if ($filterStudent !== null && $filterStudent > 0) {
            $sql .= " AND a.id_etudiant = :filterStudent";
            $params[':filterStudent'] = $filterStudent;
        }

        if ($requireFile) {
            $sql .= " AND (f.chemin IS NOT NULL OR f.nom IS NOT NULL)";
        }

        $stmt = $this->conn->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->execute();
        $res = $stmt->fetch(\PDO::FETCH_ASSOC);
        return isset($res['cnt']) ? (int)$res['cnt'] : 0;
    }

    /**
     * Récupère uniquement les ids distincts des justificatifs correspondant aux filtres
     * (optionnellement uniquement ceux ayant un fichier), en supportant LIMIT/OFFSET
     * — utile pour une pagination efficace sans récupérer toutes les colonnes.
     *
     * @param string|null $filterDate Date au format YYYY-MM-DD appliquée sur j.date_debut
     * @param string|null $filterStatut Etat du justificatif (ex: 'VALIDATE')
     * @param int|null $filterStudent Id de l'étudiant
     * @param int|null $limit
     * @param int|null $offset
     * @param bool $requireFile Si vrai, ne récupérer que les justificatifs ayant un fichier lié
     * @return int[] Tableau d'identifiants de justificatifs
     */
    public function getJustificatifIdsForResponsableFiltered(?string $filterDate = null, ?string $filterStatut = null, ?int $filterStudent = null, ?int $limit = null, ?int $offset = null, bool $requireFile = false): array
    {
        $sql = "SELECT DISTINCT j.id_justificatif AS id_justificatif
                FROM justificatifs j
                LEFT JOIN fichiers f ON f.id_justificatif = j.id_justificatif
                LEFT JOIN abs_justif aj ON aj.id_justificatif = j.id_justificatif
                LEFT JOIN absences a ON a.id_absence = aj.id_absence
                WHERE 1=1";

        $params = [];
        if ($filterDate !== null && $filterDate !== '') {
            $sql .= " AND DATE(j.date_debut) = :filterDate";
            $params[':filterDate'] = $filterDate;
        }
        if ($filterStatut === 'NO_PENDING') {
            $sql .= " AND (j.etat IS NULL OR j.etat != 'PENDING')";
        } elseif ($filterStatut !== null && $filterStatut !== '') {
            $sql .= " AND j.etat = :filterStatut";
            $params[':filterStatut'] = $filterStatut;
        }
        if ($filterStudent !== null && $filterStudent > 0) {
            $sql .= " AND a.id_etudiant = :filterStudent";
            $params[':filterStudent'] = $filterStudent;
        }
        if ($requireFile) {
            $sql .= " AND (f.chemin IS NOT NULL OR f.nom IS NOT NULL)";
        }

        $sql .= " ORDER BY j.date_debut DESC";
        if ($limit !== null && $offset !== null) {
            $sql .= " LIMIT :limit OFFSET :offset";
        }

        $stmt = $this->conn->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        if ($limit !== null && $offset !== null) {
            $stmt->bindValue(':limit', (int)$limit, \PDO::PARAM_INT);
            $stmt->bindValue(':offset', (int)$offset, \PDO::PARAM_INT);
        }
        $stmt->execute();
        $rows = $stmt->fetchAll(\PDO::FETCH_COLUMN, 0);
        return array_map('intval', $rows ?: []);
    }

    private function linkFichiersToJustificatif($files, $lastId)
    {
        // If no files provided or not an array, nothing to do
        if (empty($files) || !is_array($files)) {
            return;
        }
        // Normalize file entries
        $normalized = [];
        foreach ($files as $file) {
            $name = $file['stored_name'] ?? ($file['original_name'] ?? null);
            $path = $file['relative_path'] ?? ($file['path'] ?? null);
            if ($name === null || $path === null) {
                // skip malformed entries but log
                error_log('linkFichiersToJustificatif: skipping malformed file entry: ' . json_encode($file));
                continue;
            }
            $normalized[] = ['name' => $name, 'path' => $path];
        }

        if (empty($normalized)) {
            return;
        }
        $sql = "INSERT INTO fichiers (nom, chemin, id_justificatif) VALUES (:pdf_name, :pdf_path, :id_justificatif)";
        $stmt = $this->conn->prepare($sql);

        foreach ($normalized as $f) {
            $stmt->bindValue(':pdf_name', $f['name'], \PDO::PARAM_STR);
            $stmt->bindValue(':pdf_path', $f['path'], \PDO::PARAM_STR);
            $stmt->bindValue(':id_justificatif', $lastId, \PDO::PARAM_INT);

            if (!$stmt->execute()) {
                $err = $stmt->errorInfo();
                throw new \Exception('Erreur liaison fichier justificatif (insert with fk): ' . ($err[2] ?? 'inconnue'));
            }
        }
    }
}
