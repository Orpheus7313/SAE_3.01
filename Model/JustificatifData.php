<?php
// File: Model/JustificatifData.php

require_once __DIR__ . '/Justificatif.php';
require_once __DIR__ . '/JustificatifDetailed.php';

/**
 * Data access class for Justificatif entities and  regroup request.
 */
class JustificatifData
{
    private $conn;

    public function __construct($pdo)
    {
        $this->conn = $pdo;
    }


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

    public function insertJustificatif($idAbsence, $startTs, $endTs, $motif, $commentaire, $files)
    {
        // NOTE: Transaction MUST be managed by the caller. This method does not start/commit/rollback
        // to avoid nested transaction issues when callers already manage transactions.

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
            // Note: match constructor signature of Model\JustificatifDetailed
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
              $result['nom'] ?? null,        // nomFichier (optional)
              $result['chemin'] ?? null      // cheminFichier (optional)
            );
        }
        return $justifDetailed;
    }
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

    // Nouvelle méthode : récupère pour chaque justificatif lié aux absences fournies
    // le créneau min/max (start_dt / end_dt) et la liste d'ids d'absence associés.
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

        // On récupère pour chaque justificatif la liste d'absences associées et le créneau couvert.
        // IMPORTANT: sous PostgreSQL toutes les colonnes non-agrégées doivent apparaître dans le GROUP BY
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
     * Récupère la liste des absences (et infos de cours) liées à un justificatif donné.
     * Retourne un array de lignes associatives : id_absence, id_cours, date_debut, date_fin, nom_matiere, cours_type, est_controle, enseignant_nom, enseignant_prenom
     */
    public function getAbsencesForJustificatif(int $idJustificatif): array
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
