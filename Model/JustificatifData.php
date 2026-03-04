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
        $sql = "SELECT j.id_justificatif,
                       j.date_debut,
                       j.date_fin,
                       j.motif,
                       j.commentaire,
                       j.etat,
                       MIN(aj.id_absence) AS id_absence,
                       MIN(f.nom) AS nom,
                       MIN(f.chemin) AS chemin
                FROM justificatifs j
                LEFT JOIN abs_justif aj ON aj.id_justificatif = j.id_justificatif
                LEFT JOIN fichiers f ON f.id_justificatif = j.id_justificatif
                WHERE j.id_justificatif = :id
                GROUP BY j.id_justificatif, j.date_debut, j.date_fin, j.motif, j.commentaire, j.etat";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$result) {
            return null;
        }

        return new Justificatif(
            (int)$result['id_justificatif'],
            isset($result['id_absence']) ? (int)$result['id_absence'] : 0,
            $result['date_debut'] ?? '',
            $result['date_fin'] ?? '',
            $result['motif'] ?? '',
            $result['commentaire'] ?? '',
            $result['nom'] ?? null,
            $result['chemin'] ?? null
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
     * @param string $etat État recherché (ex: 'EN ATTENTE', 'VALIDEE', 'REFUSEE').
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
     * Récupère les justificatifs en détail (pour affichage côté étudiant) et en état EN ATTENTE.
     *
     * @param int $studentId Identifiant de l'étudiant.
     * @return JustificatifDetailed[] Tableau d'objets JustificatifDetailed (vide si aucun résultat).
     */
    public function getJustificatifsEN_ATTENTEByStudentIdDetailed(int $studentId): array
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
        JOIN utilisateurs AS u_etu ON (id_etudiant = u_etu.id_utilisateur)
        JOIN cours USING (id_cours)
        JOIN fichiers ON (fichiers.id_justificatif = justificatifs.id_justificatif)
        JOIN utilisateurs AS u_profs ON (id_enseignant = u_profs.id_utilisateur)
        JOIN matieres USING (id_matiere)
    WHERE id_etudiant = :id_etudiant AND justificatifs.etat = 'EN ATTENTE'";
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
                       u_etu.id_utilisateur AS id_etudiant, u_etu.nom AS nom, u_etu.prenom AS prenom
                FROM abs_justif aj
                JOIN absences a ON aj.id_absence = a.id_absence
                JOIN cours c ON a.id_cours = c.id_cours
                LEFT JOIN matieres m ON c.id_matiere = m.id_matiere
                LEFT JOIN utilisateurs u ON c.id_enseignant = u.id_utilisateur
                LEFT JOIN utilisateurs u_etu ON a.id_etudiant = u_etu.id_utilisateur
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
        $stmt = $this->conn->prepare('UPDATE justificatifs SET etat = :etat WHERE id_justificatif = :jid');
        return $stmt->execute([':etat' => $etat, ':jid' => $idJustificatif]);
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
        $sql = "SELECT DISTINCT u_etu.id_utilisateur AS id_etudiant, u_etu.prenom AS prenom, u_etu.nom AS nom
                FROM abs_justif aj
                JOIN absences a ON aj.id_absence = a.id_absence
                JOIN utilisateurs u_etu ON a.id_etudiant = u_etu.id_utilisateur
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
     * Récupère tous les fichiers liés à un justificatif.
     *
     * @param int $idJustificatif
     * @return array[] Chaque élément: ['id_fichier'=>int, 'nom'=>string|null, 'chemin'=>string|null]
     */
    public function getFichiersByJustificatifId(int $idJustificatif): array
    {
        $stmt = $this->conn->prepare('SELECT id, nom, chemin FROM fichiers WHERE id_justificatif = :jid ORDER BY id');
        $stmt->execute([':jid' => $idJustificatif]);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                // compat: on expose toujours id_fichier
                'id_fichier' => isset($r['id']) ? (int)$r['id'] : null,
                'nom' => $r['nom'] ?? null,
                'chemin' => $r['chemin'] ?? null,
            ];
        }
        return $out;
    }

    /**
     * Vérifie si un justificatif est lié à au moins une absence appartenant à l'étudiant.
     *
     * @param int $idJustificatif
     * @param int $studentId
     * @return bool
     */
    public function isJustificatifOwnedByStudent(int $idJustificatif, int $studentId): bool
    {
        $sql = "SELECT 1
                FROM abs_justif aj
                JOIN absences a ON aj.id_absence = a.id_absence
                WHERE aj.id_justificatif = :jid AND a.id_etudiant = :sid
                LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':jid' => $idJustificatif, ':sid' => $studentId]);
        return (bool)$stmt->fetchColumn();
    }

    /**
     * Liste les justificatifs par état (ou liste d'états) avec :
     *  - étudiant (si unique)
     *  - plage date (min/max des cours liés)
     *  - présence de fichiers (compteur)
     *
     * Objectif: éviter les doublons (1 ligne = 1 justificatif).
     *
     * @param string[] $etats
     * @return array[]
     */
    public function listJustificatifsForRPByEtats(array $etats): array
    {
        if (empty($etats)) return [];

        $driver = $this->conn->getAttribute(\PDO::ATTR_DRIVER_NAME);
        $placeholders = implode(',', array_fill(0, count($etats), '?'));

        // NB: On calcule la plage sur les cours (plus fiable que j.date_debut/date_fin si incohérents)
        $sql = "SELECT 
                    j.id_justificatif,
                    j.etat,
                    j.motif,
                    j.commentaire,
                    MIN(c.date_debut) AS date_debut,
                    MAX(c.date_fin) AS date_fin,
                    MIN(u_etu.prenom) AS prenom,
                    MIN(u_etu.nom) AS nom,
                    MIN(u_etu.id_utilisateur) AS id_etudiant,
                    COUNT(DISTINCT f.id) AS nb_fichiers
                FROM justificatifs j
                LEFT JOIN abs_justif aj ON aj.id_justificatif = j.id_justificatif
                LEFT JOIN absences a ON a.id_absence = aj.id_absence
                LEFT JOIN cours c ON c.id_cours = a.id_cours
                LEFT JOIN utilisateurs u_etu ON u_etu.id_utilisateur = a.id_etudiant
                LEFT JOIN fichiers f ON f.id_justificatif = j.id_justificatif
                WHERE j.etat IN ($placeholders)
                GROUP BY j.id_justificatif, j.etat, j.motif, j.commentaire
                ORDER BY date_debut DESC NULLS LAST, j.id_justificatif DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute(array_values($etats));
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'id_justificatif' => (int)($r['id_justificatif'] ?? 0),
                'etat' => $r['etat'] ?? null,
                'motif' => $r['motif'] ?? null,
                'commentaire' => $r['commentaire'] ?? null,
                'date_debut' => $r['date_debut'] ?? null,
                'date_fin' => $r['date_fin'] ?? null,
                'id_etudiant' => isset($r['id_etudiant']) ? (int)$r['id_etudiant'] : null,
                'prenom' => $r['prenom'] ?? null,
                'nom' => $r['nom'] ?? null,
                'nb_fichiers' => isset($r['nb_fichiers']) ? (int)$r['nb_fichiers'] : 0,
            ];
        }

        return $out;
    }

    /**
     * Regroupe des justificatifs (déjà listés) quand ils couvrent les mêmes absences.
     *
     * Cas projet: un justificatif est parfois créé par absence => on se retrouve avec plusieurs
     * justificatifs distincts qui pointent en fait sur le même ensemble d'absences.
     *
     * Règle de regroupement:
     * - On calcule la signature: liste des id_absence liés au justificatif, triée, join(',')
     * - Tous les justificatifs ayant la même signature sont regroupés en une seule ligne.
     *
     * Stratégie pour fusionner les champs:
     * - date_debut = min(date_debut)
     * - date_fin   = max(date_fin)
     * - nb_fichiers = somme
     * - etat: si plusieurs états, on prend le plus "bloquant" (EN ATTENTE > RETOURNEE > REFUSEE > VALIDEE)
     * - motif/commentaire: premier non vide
     * - ids regroupés exposés dans 'justificatif_ids'
     *
     * @param array[] $justifs Résultat typique de listJustificatifsForRPByEtats()
     * @return array[]
     */
    public function groupJustificatifsBySameAbsences(array $justifs): array
    {
        if (empty($justifs)) return [];

        // priorité d'état (0 = plus important)
        $rank = [
            'EN ATTENTE' => 0,
            'RETOURNEE' => 1,
            'REFUSEE' => 2,
            'VALIDEE' => 3,
        ];

        // 1) Récupérer tous les ids de justificatif
        $jids = [];
        foreach ($justifs as $j) {
            $jid = (int)($j['id_justificatif'] ?? 0);
            if ($jid > 0) $jids[] = $jid;
        }
        $jids = array_values(array_unique($jids));
        if (empty($jids)) return [];

        // 2) Charger toutes les liaisons abs_justif en UNE seule requête
        $placeholders = implode(',', array_fill(0, count($jids), '?'));
        $stmt = $this->conn->prepare("SELECT id_justificatif, id_absence FROM abs_justif WHERE id_justificatif IN ($placeholders)");
        $stmt->execute($jids);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        // Map: jid => [absenceIds]
        $jidToAbs = [];
        foreach ($rows as $r) {
            $jid = (int)($r['id_justificatif'] ?? 0);
            $aid = (int)($r['id_absence'] ?? 0);
            if ($jid <= 0 || $aid <= 0) continue;
            if (!isset($jidToAbs[$jid])) $jidToAbs[$jid] = [];
            $jidToAbs[$jid][] = $aid;
        }
        foreach ($jidToAbs as $jid => $aids) {
            $aids = array_values(array_unique(array_map('intval', $aids)));
            sort($aids);
            $jidToAbs[$jid] = $aids;
        }

        // 3) Construire les groupes
        $groups = [];

        foreach ($justifs as $j) {
            $jid = (int)($j['id_justificatif'] ?? 0);
            if ($jid <= 0) continue;

            $absenceIds = $jidToAbs[$jid] ?? [];
            $sig = implode(',', $absenceIds);
            if ($sig === '') {
                // edge case: aucun lien -> pas de fusion
                $sig = 'jid:' . $jid;
            }

            if (!isset($groups[$sig])) {
                $groups[$sig] = $j;
                $groups[$sig]['absence_ids'] = $absenceIds;
                $groups[$sig]['justificatif_ids'] = [$jid];
                $groups[$sig]['etat'] = strtoupper((string)($j['etat'] ?? ''));
                $groups[$sig]['nb_fichiers'] = (int)($j['nb_fichiers'] ?? 0);
                continue;
            }

            $g = $groups[$sig];

            // dates
            $gStart = $g['date_debut'] ?? null;
            $gEnd = $g['date_fin'] ?? null;
            $jStart = $j['date_debut'] ?? null;
            $jEnd = $j['date_fin'] ?? null;

            if ($jStart && (!$gStart || strtotime($jStart) < strtotime($gStart))) {
                $g['date_debut'] = $jStart;
            }
            if ($jEnd && (!$gEnd || strtotime($jEnd) > strtotime($gEnd))) {
                $g['date_fin'] = $jEnd;
            }

            // nb fichiers
            $g['nb_fichiers'] = (int)($g['nb_fichiers'] ?? 0) + (int)($j['nb_fichiers'] ?? 0);

            // motif/commentaire: garder le premier non vide
            if (empty($g['motif']) && !empty($j['motif'])) $g['motif'] = $j['motif'];
            if (empty($g['commentaire']) && !empty($j['commentaire'])) $g['commentaire'] = $j['commentaire'];

            // état (le plus important)
            $gEtat = strtoupper((string)($g['etat'] ?? ''));
            $jEtat = strtoupper((string)($j['etat'] ?? ''));
            $gRank = $rank[$gEtat] ?? 99;
            $jRank = $rank[$jEtat] ?? 99;
            if ($jRank < $gRank) {
                $g['etat'] = $jEtat;
            }

            // ids
            $g['justificatif_ids'][] = $jid;
            $g['justificatif_ids'] = array_values(array_unique(array_map('intval', $g['justificatif_ids'])));

            $groups[$sig] = $g;
        }

        // 4) tri final par date_debut desc
        $out = array_values($groups);
        usort($out, function($a, $b) {
            $ta = !empty($a['date_debut']) ? strtotime($a['date_debut']) : 0;
            $tb = !empty($b['date_debut']) ? strtotime($b['date_debut']) : 0;
            return $tb <=> $ta;
        });

        return $out;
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
