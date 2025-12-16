<?php
// File: Model/JustificatifData.php

require_once __DIR__ . '/Justificatif.php';
require_once __DIR__ . '/JustificatifDetailed.php';

/**
 * Classe d'accès aux données pour les justificatifs.
 *
 * Fournit des méthodes pour récupérer, insérer et lier des fichiers aux justificatifs,
 * ainsi que pour obtenir des informations concernant les justificatifs liés
 * à des absences. Cette classe attend une instance de PDO configurée et la réutilise
 * pour exécuter les requêtes.
 * @package Model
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
     * @return \Model\Justificatif|null L'objet Justificatif ou null s'il n'existe pas.
     */
    public function getJustificatifById(int $id): ?\Model\Justificatif
    {
        $stmt = $this->conn->prepare("SELECT * FROM justificatifs as j
          JOIN abs_justif using (id_justificatif)
        JOIN fichiers as f on f.id_justificatif = j.id_justificatif
         WHERE j.id_justificatif = :id");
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
            $result['nom'],
            $result['chemin']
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
     * @return \Model\Justificatif[] Tableau d'objets Justificatif (vide si aucun résultat).
     */
    public function getJustificatifsByAbsence(int $idAbsence): array
    {
        $stmt = $this->conn->prepare("SELECT * FROM justificatifs join abs_justif using(id_justificatif) JOIN fichiers USING (id_justificatif) WHERE id_absence = :id_absence ORDER BY id_justificatif");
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
                $result['nom'],
                $result['chemin']
            );
        }

        return $list;
    }

    /**
     * Récupère les justificatifs dont l'état correspond à la valeur fournie.
     *
     * @param string $etat État recherché (ex: 'PENDING', 'ACCEPTED', 'REFUSED').
     * @return \Model\Justificatif[] Tableau d'objets Justificatif.
     */
    public function getJustificatifsByEtat(String $etat): array {
        $sql = "SELECT * FROM justificatifs 
         JOIN fichiers ON (fichiers.id_justificatif = justificatifs.id_justificatif)
         WHERE etat = :etat";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':etat' => $etat]);
        $results = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $justificatifs = [];
        foreach ($results as $result) {
            $justificatifs[] = new \Model\Justificatif(
                (int)($result['id_justificatif'] ?? 0),
                (int)($result['id_absence'] ?? 0),
                $result['date_debut'] ?? '',
                $result['date_fin'] ?? '',
                $result['motif'] ?? '',
                $result['commentaire'] ?? '',
                $result['nom'] ?? '',
                $result['chemin'] ?? ''
            );
        }

        return $justificatifs;
    }

    /**
     * Récupère les justificatifs en détail (pour affichage côté étudiant) et en état PENDING.
     *
     * @param int $studentId Identifiant de l'étudiant.
     * @return \Model\JustificatifDetailed[] Tableau d'objets JustificatifDetailed (vide si aucun résultat).
     */
    public function getJustificatifsPENDINGByStudentIdDetailed(int $studentId): array
    {
        $results = [];
        $sql = "SELECT id_justificatif,
                id_absence,
                cours.date_debut as db,
                cours.date_fin as df,
                motif,
                commentaire,
                u_etu.identifiant as ine,
                u_etu.nom as nom,
                u_etu.prenom as prenom,
                matieres.nom as nom_matiere,
                cours.cours_type as type,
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
            $justifDetailed[] = new \Model\JustificatifDetailed(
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
              $result['chemin'] ?? null      // cheminFichier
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
        $sql = "SELECT a.id_absence, c.id_cours, c.date_debut, c.date_fin, m.nom AS nom_matiere, c.cours_type, c.est_controle,
                       u.nom AS enseignant_nom, u.prenom AS enseignant_prenom
                FROM abs_justif aj
                JOIN absences a ON aj.id_absence = a.id_absence
                JOIN cours c ON a.id_cours = c.id_cours
                LEFT JOIN matieres m ON c.id_matiere = m.id_matiere
                LEFT JOIN users u ON c.id_enseignant = u.id_user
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
                'cours_type' => $r['cours_type'] ?? null,
                'est_controle' => isset($r['est_controle']) ? (bool)$r['est_controle'] : false,
                'enseignant_nom' => $r['enseignant_nom'] ?? null,
                'enseignant_prenom' => $r['enseignant_prenom'] ?? null,
            ];
        }

        return $result;
    }

    /**
     * Lie un ensemble de fichiers à un justificatif (insertion en base dans la table `fichiers`).
     *
     * @param array|null $files Tableau de fichiers.
     * @param int $lastId Identifiant du justificatif auquel lier les fichiers.
     * @return void
     * @throws \Exception Si une insertion de fichier échoue.
     */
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
