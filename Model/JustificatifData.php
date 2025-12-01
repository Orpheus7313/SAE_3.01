<?php
// File: Model/JustificatifData.php

require_once __DIR__ . '/Justificatif.php';
require_once __DIR__ . '/JustificatifDetailed.php';

class JustificatifData
{
    private $conn;

    public function __construct($pdo)
    {
        $this->conn = $pdo;
    }

    public function getJustificatifById(int $id): ?\Model\Justificatif
    {
        $stmt = $this->conn->prepare("SELECT * FROM justificatifs WHERE id_justificatif = :id");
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
            $result['nom_fichier'],
            $result['chemin_fichier']
        );
    }

    public function insertJustificatif($idAbsence, $startTs, $endTs, $motif, $commentaire, $pdfName, $pdfPath)
    {
        // Support Postgres RETURNING et fallback pour MySQL/SQLite via lastInsertId()
        $driver = $this->conn->getAttribute(\PDO::ATTR_DRIVER_NAME);

        if ($driver === 'pgsql') {
            $sql = "INSERT INTO justificatifs (date_debut, date_fin, motif, commentaire, nom_fichier, chemin_fichier)"
                 . " VALUES (:start_ts, :end_ts, :motif, :commentaire, :pdf_name, :pdf_path) RETURNING id_justificatif";
            $stmt = $this->conn->prepare($sql);

            $stmt->bindValue(':start_ts', $startTs !== null ? $startTs : null, \PDO::PARAM_STR);
            $stmt->bindValue(':end_ts', $endTs !== null ? $endTs : null, \PDO::PARAM_STR);
            $stmt->bindValue(':motif', $motif, \PDO::PARAM_STR);
            $stmt->bindValue(':commentaire', $commentaire, \PDO::PARAM_STR);
            $stmt->bindValue(':pdf_name', $pdfName, \PDO::PARAM_STR);
            $stmt->bindValue(':pdf_path', $pdfPath, \PDO::PARAM_STR);

            if (!$stmt->execute()) {
                $error = $stmt->errorInfo();
                throw new \Exception('Erreur insertion justificatif: ' . ($error[2] ?? 'inconnue'));
            }

            $id = $stmt->fetchColumn();
            if (!$id) {
                throw new \Exception('Impossible de récupérer l\'identifiant du justificatif inséré.');
            }

            return (int)$id;
        } else {
            // Fallback générique (MySQL, SQLite...) : INSERT sans RETURNING
            $sql = "INSERT INTO justificatifs (date_debut, date_fin, motif, commentaire, nom_fichier, chemin_fichier)"
                 . " VALUES (:start_ts, :end_ts, :motif, :commentaire, :pdf_name, :pdf_path)";
            $stmt = $this->conn->prepare($sql);

            $stmt->bindValue(':start_ts', $startTs !== null ? $startTs : null, \PDO::PARAM_STR);
            $stmt->bindValue(':end_ts', $endTs !== null ? $endTs : null, \PDO::PARAM_STR);
            $stmt->bindValue(':motif', $motif, \PDO::PARAM_STR);
            $stmt->bindValue(':commentaire', $commentaire, \PDO::PARAM_STR);
            $stmt->bindValue(':pdf_name', $pdfName, \PDO::PARAM_STR);
            $stmt->bindValue(':pdf_path', $pdfPath, \PDO::PARAM_STR);

            if (!$stmt->execute()) {
                $error = $stmt->errorInfo();
                throw new \Exception('Erreur insertion justificatif: ' . ($error[2] ?? 'inconnue'));
            }

            // Récupérer l'id via lastInsertId
            try {
                $lastId = $this->conn->lastInsertId();
            } catch (\Exception $e) {
                throw new \Exception('Impossible de récupérer l\'identifiant du justificatif inséré: ' . $e->getMessage());
            }

            if (empty($lastId)) {
                throw new \Exception('Impossible de récupérer l\'identifiant du justificatif inséré (lastInsertId vide).');
            }

            return (int)$lastId;
        }
    }

    // Récupère tous les justificatifs liés à une absence
    public function getJustificatifsByAbsence(int $idAbsence): array
    {
        $stmt = $this->conn->prepare("SELECT * FROM justificatifs join abs_justif using(id_justificatif) WHERE id_absence = :id_absence ORDER BY id_justificatif");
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
                $result['nom_fichier'],
                $result['chemin_fichier']
            );
        }

        return $list;
    }

    public function getJustificatifsByEtat(String $etat): array {
        $sql = "SELECT * FROM justificatifs WHERE etat = :etat";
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
                $result['nom_fichier'] ?? '',
                $result['chemin_fichier'] ?? ''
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
                nom_fichier,
                chemin_fichier,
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
              $result['id_justificatif'],
              $result['id_absence'],
              $result['db'],
              $result['df'],
              $result['motif'],
              $result['commentaire'],
              $result['nom_fichier'],
              $result['chemin_fichier'],
                $result['ine'],
                $result['nom'],
                $result['prenom'],
                $result['nom_matiere'],
                $result['type'],
                $result['est_controle'],
                $result['prof']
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
        $sql = "SELECT aj.id_justificatif AS id_justificatif, $agg AS absence_ids, MIN(j.date_debut) AS start_dt, MAX(j.date_fin) AS end_dt, j.nom_fichier, j.chemin_fichier
                FROM abs_justif aj
                JOIN justificatifs j USING (id_justificatif)
                WHERE aj.id_absence IN ($placeholders)
                GROUP BY aj.id_justificatif, j.nom_fichier, j.chemin_fichier";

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
                'nom_fichier'     => $r['nom_fichier'] ?? null,
                'chemin_fichier'  => $r['chemin_fichier'] ?? null,
            ];
        }

        return $result;
    }

}
