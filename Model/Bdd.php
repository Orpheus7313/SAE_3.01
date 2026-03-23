<?php
declare(strict_types=1);

class Bdd
{
    private static ?Bdd $instance = null;

    private string $host;
    private int    $port;
    private string $dbname;
    private string $username;
    private string $password;
    private PDO    $pdo;

    private function __construct()
    {
        $this->host     = getenv('DB_HOST') ? getenv('DB_HOST') : 'node2.liruz.fr';
        $this->port     = (int)getenv('DB_PORT') ? (int)getenv('DB_PORT') : 5436;
        $this->dbname   = getenv('DB_NAME') ? getenv('DB_NAME') : 'sae';
        $this->username = getenv('DB_USERNAME') ? getenv('DB_USERNAME') : 'sae';
        $this->password = getenv('DB_PASSWORD') ? getenv('DB_PASSWORD') : 'p8BX6WniH2@@@n6U&!5';

        $dsn = "pgsql:host={$this->host};port={$this->port};dbname={$this->dbname}";
        $this->pdo = new PDO($dsn, $this->username, $this->password);
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE,    PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }

    private function __clone() {}

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection(): PDO
    {
        return $this->pdo;
    }

    public function selectIdUser(): array
    {
        $stmt = $this->pdo->prepare("SELECT id_utilisateur FROM utilisateurs");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function selectINEUser(): array
    {
        $stmt = $this->pdo->prepare("SELECT identifiant FROM utilisateurs");
        $stmt->execute();
        return array_column($stmt->fetchAll(), 'identifiant');
    }

    public function selectIdMatiere(): array
    {
        $stmt = $this->pdo->prepare("SELECT id_matiere FROM matieres");
        $stmt->execute();
        return array_column($stmt->fetchAll(), 'id_matiere');
    }

    public function selectIdCours(): array
    {
        $stmt = $this->pdo->prepare("SELECT id_cours FROM cours");
        $stmt->execute();
        return array_column($stmt->fetchAll(), 'id_cours');
    }

    public function selectMatiereDFCours(): array
    {
        $stmt = $this->pdo->prepare("SELECT id_matiere, date_debut, date_fin FROM cours");
        $stmt->execute();
        return array_map(
            fn($row) => [$row['id_matiere'], $row['date_debut'], $row['date_fin']],
            $stmt->fetchAll()
        );
    }

    public function selectIdNomProfs(): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT id_utilisateur, nom FROM utilisateurs
             WHERE role IN ('ENSEIGNANT', 'ENSEIGNANT_RESPONSABLE')"
        );
        $stmt->execute();
        return array_map(
            fn($row) => [$row['id_utilisateur'], $row['nom']],
            $stmt->fetchAll()
        );
    }

    public function selectEtuCours(): array
    {
        $stmt = $this->pdo->prepare("SELECT id_etudiant, id_cours FROM absences");
        $stmt->execute();
        return array_map(
            fn($row) => [$row['id_etudiant'], $row['id_cours']],
            $stmt->fetchAll()
        );
    }

    public function selectIdWhereIdentifiant(string $identifiant): mixed
    {
        $stmt = $this->pdo->prepare(
            "SELECT id_utilisateur FROM utilisateurs WHERE identifiant = ?"
        );
        $stmt->execute([$identifiant]);
        $row = $stmt->fetch();
        return $row ? $row['id_utilisateur'] : null;
    }

    public function createUser(string $id_INE, ?string $nom, ?string $prenom, string $motDePasse, string $role): mixed
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO utilisateurs (identifiant, nom, prenom, mot_de_passe, role)
             VALUES (?, ?, ?, ?, ?) RETURNING id_utilisateur"
        );
        $stmt->execute([$id_INE, $nom, $prenom, $motDePasse, $role]);
        return $stmt->fetchColumn();
    }

    public function createMatiere(string $id_matiere, string $nomMatiere): void
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO matieres (id_matiere, nom) VALUES (?, ?)"
        );
        $stmt->execute([$id_matiere, $nomMatiere]);
    }

    public function createCours(string $date, string $heure, string $duree, string $est_controle, string $id_matiere, mixed $id_enseignant, string $type): void
    {
        $date_debut = $this->getTimestampDebut($date, $heure);
        $date_fin   = $this->getTimestampFin($date, $heure, $duree);
        $stmt = $this->pdo->prepare(
            "INSERT INTO cours (date_debut, date_fin, est_controle, id_matiere, id_enseignant, type)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([$date_debut, $date_fin, $est_controle, $id_matiere, $id_enseignant, $type]);
    }

    public function createAbsence(string $id_INE, mixed $id_cours, string $etat = 'EN ATTENTE'): mixed
    {
        $id_utilisateur = $this->selectIdWhereIdentifiant($id_INE);
        $stmt = $this->pdo->prepare(
            "INSERT INTO absences (id_etudiant, id_cours, etat)
             VALUES (?, ?, ?) RETURNING id_absence"
        );
        $stmt->execute([$id_utilisateur, $id_cours, $etat]);
        return $stmt->fetchColumn();
    }

    public function createJustificatif(string $date_debut, string $date_fin, ?string $motif, ?string $commentaire, mixed $nom_fichier = null, mixed $chemin_fichier = null, string $etat = 'VALIDEE'): mixed
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO justificatifs (date_debut, date_fin, motif, commentaire, etat)
             VALUES (?, ?, ?, ?, ?) RETURNING id_justificatif"
        );
        $stmt->execute([$date_debut, $date_fin, $motif, $commentaire, $etat]);
        return $stmt->fetchColumn();
    }

    public function createAbsJustif(mixed $id_justificatif, mixed $id_absence): void
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO abs_justif VALUES (?, ?)"
        );
        $stmt->execute([$id_justificatif, $id_absence]);
    }

    public function getTimestampDebut(string $date, string $heure): string
    {
        $date  = str_replace('/', '-', $date);
        $heure = str_replace('H', ':', $heure);
        $debut = DateTime::createFromFormat('d-m-Y H:i', "$date $heure");
        if ($debut === false) {
            throw new RuntimeException("Format date/heure invalide : $date $heure");
        }
        return $debut->format('Y-m-d H:i:s');
    }

    public function getTimestampFin(string $date, string $heure, string $duree): string
    {
        $date  = str_replace('/', '-', $date);
        $heure = str_replace('H', ':', $heure);
        [$h, $m] = explode('H', $duree) + [1 => 0];
        $interval = new DateInterval("PT{$h}H{$m}M");
        $debut = DateTime::createFromFormat('d-m-Y H:i', "$date $heure");
        return (clone $debut)->add($interval)->format('Y-m-d H:i:s');
    }

    public function getIdCours(string $id_matiere, string $date_debut, string $date_fin): mixed
    {
        $stmt = $this->pdo->prepare(
            "SELECT id_cours FROM cours
             WHERE id_matiere = ? AND date_debut = ? AND date_fin = ?"
        );
        $stmt->execute([$id_matiere, $date_debut, $date_fin]);
        $row = $stmt->fetch();
        return $row ? $row['id_cours'] : null;
    }

    private function detectSeparator(string $filePath): string
    {
        $handle = fopen($filePath, 'r');
        if (!$handle) {
            throw new RuntimeException("Impossible d'ouvrir le fichier : $filePath");
        }
        $line = fgets($handle);
        fclose($handle);

        $delimiters = [',' => 0, ';' => 0, "\t" => 0];
        foreach ($delimiters as $d => &$count) {
            $count = substr_count($line, $d);
        }
        arsort($delimiters);
        return key($delimiters);
    }

    public function getVTdata(string $csvFile): void
    {
        set_time_limit(0);

        $users      = $this->selectINEUser();
        $enseignants = $this->selectIdNomProfs();
        $matieres   = $this->selectIdMatiere();
        $cours      = $this->selectMatiereDFCours();
        $absences   = $this->selectEtuCours();
        $separator  = $this->detectSeparator($csvFile);

        $handle = fopen($csvFile, 'r');
        if (!$handle) {
            throw new RuntimeException("Impossible d'ouvrir le fichier CSV.");
        }

        fgetcsv($handle, 1000, $separator, '"', "\\"); // skip headers

        while (($data = fgetcsv($handle, 1000, $separator, '"', "\\")) !== false) {
            $nom         = $data[0];
            $prenom      = $data[1];
            $id_user     = $data[4];
            $date        = $data[8];
            $heure       = $data[9];
            $duree       = $data[10];
            $type        = $data[11];
            $matiere     = $data[12];
            $id_matiere  = $data[13];
            $justification = $data[17];
            $motifAbsence  = $data[18];
            $commentaire   = $data[19];
            $profs         = $data[22] !== '' ? $data[22] : null;
            $controle      = $data[23] === 'Oui' ? 'true' : 'false';

            $date_debut = $this->getTimestampDebut($date, $heure);
            $date_fin   = $this->getTimestampFin($date, $heure, $duree);

            // Créer l'étudiant si inexistant
            if (!in_array($id_user, $users)) {
                $this->createUser($id_user, $nom, $prenom, password_hash($nom, PASSWORD_DEFAULT), 'ETUDIANT');
                $users[] = $id_user;
            }
            $idEtudiantDb = $this->selectIdWhereIdentifiant($id_user);

            // Normaliser le nom du prof
            $profsNorm  = trim(preg_replace('/\s+/', ' ', (string) $profs));
            $nomProf    = $profsNorm;
            $prenomProf = null;
            $parts      = $profsNorm !== '' ? preg_split('/\s+/', $profsNorm) : [];

            if (count($parts) >= 2) {
                $nomProf    = array_shift($parts);
                $prenomProf = trim(implode(' ', $parts)) ?: null;
            }

            // Créer le prof si inexistant
            if (!in_array($nomProf, array_column($enseignants, 1))) {
                if ($profs !== null) {
                    $this->createUser($profsNorm, $nomProf, $prenomProf, password_hash($profsNorm, PASSWORD_DEFAULT), 'ENSEIGNANT');
                    $enseignants[] = [$profsNorm, $profsNorm];
                } else {
                    $profNullId = $this->selectIdWhereIdentifiant('null');
                    if (!in_array($profNullId, array_column($enseignants, 1))) {
                        $this->createUser('null', null, null, 'null', 'ENSEIGNANT');
                        $enseignants[] = [$this->selectIdWhereIdentifiant('null'), 'null'];
                    }
                }
            }

            // Créer la matière si inexistante
            if (!in_array($id_matiere, $matieres)) {
                $this->createMatiere($id_matiere, $matiere);
                $matieres[] = $id_matiere;
            }

            // Créer le cours si inexistant
            if (!in_array([$id_matiere, $date_debut, $date_fin], $cours)) {
                $idEnseignant = $profs !== null
                    ? $this->selectIdWhereIdentifiant($profs)
                    : $this->selectIdWhereIdentifiant('null');
                $this->createCours($date, $heure, $duree, $controle, $id_matiere, $idEnseignant, $type);
                $cours[] = [$id_matiere, $date_debut, $date_fin];
            }
            $id_cours = $this->getIdCours($id_matiere, $date_debut, $date_fin);

            // Créer l'absence si inexistante
            if (!in_array([$idEtudiantDb, $id_cours], $absences)) {
                if ($justification === 'Absence justifiée' || $commentaire !== '') {
                    $etatAbsence = $justification === 'Absence justifiée' ? 'VALIDEE' : 'EN ATTENTE';
                    $id_absence  = $this->createAbsence($id_user, $id_cours, $etatAbsence);
                    $id_justif   = $this->createJustificatif($date_debut, $date_fin, $motifAbsence, $commentaire, null, null, $etatAbsence);
                    $this->createAbsJustif($id_justif, $id_absence);
                } else {
                    $this->createAbsence($id_user, $id_cours);
                }
                $absences[] = [$idEtudiantDb, $id_cours];
            }
        }

        fclose($handle);
    }
}