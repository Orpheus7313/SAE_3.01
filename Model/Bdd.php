<?php
/**
 * Classe Bdd - singleton gérant la connexion PDO à la base de données.
 *
 * Fournit des méthodes pour récupérer des identifiants et
 * insérer des enregistrements lors d'imports (CSV).
 *
 * @package Model
 */
require_once __DIR__ . '/../vendor/autoload.php';

/**
 * Récupère une variable d'environnement depuis plusieurs sources :
 * - getenv()
 * - $_ENV
 * - $_SERVER
 * Si aucune valeur n'est trouvée, tente de charger un fichier .env
 * à la racine du projet (format KEY=VALUE, simple) une seule fois.
 * Retourne $default si la clé reste introuvable.
 *
 * Ceci permet d'être résilient lorsque la librairie phpdotenv n'est pas installée
 * ou lorsque les variables ne sont pas passées par le SAPI (CLI vs FPM).
 */
function env_get(string $key, $default = null)
{
    $val = getenv($key);
    if ($val !== false) {
        return $val;
    }

    if (array_key_exists($key, $_ENV)) {
        return $_ENV[$key];
    }
    if (array_key_exists($key, $_SERVER)) {
        return $_SERVER[$key];
    }

    static $env_loaded = false;
    if (!$env_loaded) {
        $env_loaded = true;
        $envFile = dirname(__DIR__) . '/.env';
        if (is_readable($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#') continue;
                if (!str_contains($line, '=')) continue;
                [$k, $v] = explode('=', $line, 2);
                $k = trim($k);
                $v = trim($v);
                // Remove surrounding quotes if present
                if ((str_starts_with($v, '"') && str_ends_with($v, '"')) || (str_starts_with($v, "'") && str_ends_with($v, "'"))) {
                    $v = substr($v, 1, -1);
                }
                $_ENV[$k] = $v;
                $_SERVER[$k] = $v;
                putenv("$k=$v");
            }
        }
    }

    if (array_key_exists($key, $_ENV)) return $_ENV[$key];
    if (array_key_exists($key, $_SERVER)) return $_SERVER[$key];
    return $default;
}
class Bdd
{
    /** @var null|Bdd Instance singleton */
    private static $instance = null;

    /** @var string Hôte de la base */
    private string $host;

    /** @var int Port de connexion */
    private int $port;
    /** @var string Nom de la base */
    private string $dbname;
    /** @var string Nom d'utilisateur */
    private string $username;
    /** @var string Mot de passe (stocké en clair ici, envisager variable d'environnement) */
    private string $password;
    /** @var PDO Instance PDO */
    private PDO $pdo;

    /**
     * Constructeur protégé : établit la connexion PDO.
     */
    public function __construct()
    {
        if (Bdd::$instance !== null) {
            return Bdd::$instance;
        } else {
            try {
                // Use env_get() to be robust across different SAPI and when no phpdotenv is installed
                $this->host = (string)env_get('DB_HOST', '127.0.0.1');
                $this->port = (int)env_get('DB_PORT', 5436);
                $this->dbname = (string)env_get('DB_NAME', 'postgres');
                $this->username = (string)env_get('DB_USERNAME', 'postgres');
                $this->password = (string)env_get('DB_PASSWORD', '');
                $dsn = "pgsql:host={$this->host};port={$this->port};dbname={$this->dbname}";
                $this->pdo = new PDO($dsn, $this->username, $this->password);
                $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            } catch (PDOException $e) {
                die("Erreur de connexion : " . $e->getMessage());
            }
        }
    }

    /**
     * Retourne l'instance singleton de Bdd.
     *
     * @return Bdd
     */
    public static function getInstance()
    {
        if (Bdd::$instance === null) {
            Bdd::$instance = new Bdd();
        }
        return Bdd::$instance;
    }

    /**
     * Retourne la connexion PDO.
     *
     * @return PDO
     */
    public function getConnection(): PDO
    {
        return $this->pdo;
    }

    public function selectIdUser()
    {
        $sql = "SELECT id_utilisateur FROM utilisateurs";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetchAll();
        return $result;
    }

    public function selectINEUser()
    {
        $result = [];
        $sql = "SELECT identifiant FROM utilisateurs";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        $tmp = $stmt->fetchAll();
        foreach ($tmp as $row) {
            array_push($result, $row['identifiant']);
        }
        return $result;
    }

    public function selectIdMatiere()
    {
        $result = [];
        $sql = "SELECT id_matiere FROM matieres";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        $tmp = $stmt->fetchAll();
        foreach ($tmp as $row) {
            array_push($result, $row[0]);
        }
        return $result;
    }


    public function selectIdCours()
    {
        $result = [];
        $sql = "SELECT id_cours FROM cours";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        $tmp = $stmt->fetchAll();
        foreach ($tmp as $row) {
            array_push($result, $row['id_cours']);
        }
        return $result;
    }

    //Returns an array of [id_matiere, date_debut, date_fin] - permits to identify the lesson, as we don't know their id
    public function selectMatiereDFCours()
    {
        $result = [];
        $sql = "SELECT id_matiere, date_debut, date_fin FROM cours";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        $tmp = $stmt->fetchAll();
        foreach ($tmp as $row) {
            array_push($result, [$row['id_matiere'], $row['date_debut'], $row['date_fin']]);
        }
        return $result;
    }

    public function selectIdNomProfs()
    {
        $result = [];
        $sql = "SELECT id_utilisateur, nom FROM utilisateurs WHERE role = 'ENSEIGNANT' or role = 'ENSEIGNANT_RESPONSABLE'";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        $tmp = $stmt->fetchAll();
        foreach ($tmp as $row) {
            array_push($result, [$row['id_utilisateur'], $row['nom']]);
        }
        return $result;
    }

    public function selectEtuCours()
    {
        $result = [];
        $sql = "SELECT id_etudiant, id_cours FROM absences";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        $tmp = $stmt->fetchAll();
        foreach ($tmp as $row) {
            array_push($result, [$row['id_etudiant'], $row['id_cours']]);
        }
        return $result;
    }

    public function selectIdWhereIdentifiant($identifiant)
    {
        $sql = "SELECT id_utilisateur FROM utilisateurs WHERE identifiant = :identifiant";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':identifiant', $identifiant);
        $stmt->execute();
        $result = $stmt->fetch();
        return $result['id_utilisateur'];
    }

    //Creates a user and returns it's id, as it's serial and doesn't correspond to a INE value

    public function createUser($id_INE, $nom, $prenom, $motDePasse, $role)
    {
        $sql = "INSERT INTO utilisateurs (identifiant, nom, prenom, mot_de_passe, role) VALUES (:id_INE, :nom, :prenom, :motDePasse, :role) RETURNING id_utilisateur";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':id_INE', $id_INE);
        $stmt->bindParam(':nom', $nom);
        $stmt->bindParam(':prenom', $prenom);
        $stmt->bindParam(':motDePasse', $motDePasse);
        $stmt->bindParam(':role', $role);
        $stmt->execute();
        $result = $stmt->fetch()[0];
        return $result;
    }

    public function createMatiere($id_matiere, $nomMatiere)
    {
        $sql = "INSERT INTO matieres (id_matiere, nom) VALUES (:id_matiere, :nomMatiere)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':id_matiere', $id_matiere);
        $stmt->bindParam(':nomMatiere', $nomMatiere);
        $stmt->execute();
    }

    public function createCours($date, $heure, $duree, $est_controle, $id_matiere, $id_enseignant, $type)
    {
        $date_debut = $this->getTimestampDebut($date, $heure);
        $date_fin = $this->getTimestampFin($date, $heure, $duree);
        $sql = "INSERT INTO cours (date_debut, date_fin, est_controle, id_matiere, id_enseignant, type) VALUES (:date_debut, :date_fin, :est_controle, :id_matiere, :id_enseignant, :cours_type)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':date_debut', $date_debut);
        $stmt->bindParam(':date_fin', $date_fin);
        $stmt->bindParam(':est_controle', $est_controle);
        $stmt->bindParam(':id_matiere', $id_matiere);
        $stmt->bindParam(':id_enseignant', $id_enseignant);
        $stmt->bindParam(':cours_type', $type);
        $stmt->execute();
    }

    public function createAbsence($id_INE, $id_cours, $etat = 'EN ATTENTE')
    {
        $id_utilisateur = $this->selectIdWhereIdentifiant($id_INE);
        $sql = "INSERT INTO absences (id_etudiant, id_cours, etat) VALUES (:id_utilisateur, :id_cours, :etat) RETURNING id_absence";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':id_utilisateur', $id_utilisateur);
        $stmt->bindParam(':id_cours', $id_cours);
        $stmt->bindParam(':etat', $etat);
        $stmt->execute();
        //Absence is created and it's id is returned
        $result = $stmt->fetch()[0];
        return $result;
    }

    public function createJustificatif($date_debut, $date_fin, $motif, $commentaire, $nom_fichier = null, $chemin_fichier = null, $etat = 'VALIDEE')
    {
        $sql = "INSERT INTO justificatifs (date_debut, date_fin, motif, commentaire, etat) VALUES (:date_debut, :date_fin, :motif, :commentaire, :etat) RETURNING id_justificatif";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':date_debut', $date_debut);
        $stmt->bindParam(':date_fin', $date_fin);
        $stmt->bindParam(':motif', $motif);
        $stmt->bindParam(':commentaire', $commentaire);
        $stmt->bindParam(':etat', $etat);
        $stmt->execute();
        //Justificatif is created and it's id is returned
        $result = $stmt->fetch()[0];
        return $result;
    }

    public function createAbsJustif($id_justificatif, $id_absence)
    {
        $sql = "INSERT INTO abs_justif VALUES (:id_justificatif, :id_absence)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':id_justificatif', $id_justificatif);
        $stmt->bindParam(':id_absence', $id_absence);
        $stmt->execute();
    }

    public function getTimestampDebut($date, $heure)
    {
        $date = str_replace('/', '-', $date);
        $heure = str_replace('H', ':', $heure);

        $debut = DateTime::createFromFormat('d-m-Y H:i', "$date $heure");
        if ($debut === false) {
            $errors = DateTime::getLastErrors();
            die("Error parsing date/time: " . print_r($errors, true));
        }
        return $debut->format('Y-m-d H:i:s');
    }

    public function getTimestampFin($date, $heure, $duree)
    {
        $date = str_replace('/', '-', $date);
        $heure = str_replace('H', ':', $heure);

        list($h, $m) = explode('H', $duree);
        $m = $m ?: 0; // handle durations like "2H"
        $interval = new DateInterval("PT{$h}H{$m}M");
        $debut = DateTime::createFromFormat('d-m-Y H:i', "$date $heure");

        $fin = clone $debut;
        $fin->add($interval);
        return $fin->format('Y-m-d H:i:s');
    }

    public function getIdCours($id_matiere, $date_debut, $date_fin)
    {
        $sql = "SELECT id_cours FROM cours WHERE id_matiere = :id_matiere AND date_debut = :date_debut AND date_fin = :date_fin";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':id_matiere', $id_matiere);
        $stmt->bindParam(':date_debut', $date_debut);
        $stmt->bindParam(':date_fin', $date_fin);
        $stmt->execute();
        $result = $stmt->fetchAll();
        return $result[0]['id_cours'];
    }

    function detectSeparator($filePath)
    {
        $handle = fopen($filePath, 'r');
        if (!$handle) {
            throw new Exception("Cannot open file: $filePath");
        }
        $line = fgets($handle);
        fclose($handle);

        $delimiters = [',' => 0, ';' => 0, "\t" => 0];

        foreach ($delimiters as $delimiter => &$count) {
            $count = substr_count($line, $delimiter);
        }

        arsort($delimiters);
        return key($delimiters);
    }

    public function getVTdata($csvFile)
    {
        set_time_limit(0);
        $users = $this->selectINEUser();
        $enseignants = $this->selectIdNomProfs();
        $matieres = $this->selectIdMatiere();
        $cours = $this->selectMatiereDFCours();
        $absences = $this->selectEtuCours();

        $separator = $this->detectSeparator($csvFile);

        // Ouvre le fichier en lecture
        if (($handle = fopen($csvFile, 'r')) !== FALSE) {
            // Lit la première ligne (en-têtes)
            $headers = fgetcsv($handle, 1000, $separator, '"', "\\");
            // Parcours chaque ligne du fichier CSV
            while (($data = fgetcsv($handle, 1000, $separator, '"', "\\")) !== FALSE) {
                // Each column of $data is associated to a certain variable
                $nom = $data[0];
                $prenom = $data[1];
                $id_user = $data[4];
                $date = $data[8];
                $heure = $data[9];
                $duree = $data[10];
                $type = $data[11];
                $matiere = $data[12];
                $id_matiere = $data[13];
                $justification = $data[17];
                $motifAbsence = $data[18];
                $commentaire = $data[19];
                $profs = $data[22];
                $controle = $data[23];

                $date_debut = $this->getTimestampDebut($date, $heure);
                $date_fin = $this->getTimestampFin($date, $heure, $duree);

                if ($controle == 'Oui') {
                    $controle = 'true';
                } else {
                    $controle = 'false';
                }

                if ($profs == '') {
                    $profs = null;
                }

                //Creates a user(if doesn't exist), his password is his surname
                //and adds to a $users so the next recording won't recreate a user
                if (!in_array($id_user, $users)) {
                    $this->createUser($id_user, $nom, $prenom, password_hash($nom, PASSWORD_DEFAULT), "ETUDIANT");
                    array_push($users, $id_user);
                }

                // Calculer l'id de l'étudiant en base (id_user) une seule fois
                $idEtudiantDb = $this->selectIdWhereIdentifiant($id_user);


                // $profs contient souvent "NOM PRENOM". Avant on mettait la même valeur dans nom ET prenom,
                // ce qui génère "NOM PRENOM NOM PRENOM" à l'affichage quand on concatène prenom+nom.
                $profsNorm = trim(preg_replace('/\s+/', ' ', (string)$profs));
                $nomProf = $profsNorm;
                $prenomProf = null;

                $parts = $profsNorm !== '' ? preg_split('/\s+/', $profsNorm) : [];
                //Creates a prof(if doesn't exist), his identifiant(or INE if you want, that we use for connexion) would be his NAME SURNAME that we have in $profs
                //and adds to a $enseignants so the next recording won't recreate a prof
                if (is_array($parts) && count($parts) >= 2) {
                    // Hypothèse la plus fréquente dans les exports: "NOM PRENOM".
                    // On met NOM = premier token, PRENOM = reste.
                    $nomProf = array_shift($parts);
                    $prenomProf = trim(implode(' ', $parts));
                    if ($prenomProf === '') {
                        $prenomProf = null;
                    }
                }
                if (!in_array($nomProf, array_column($enseignants, 1))) {
                    if ($profs != null) {
                        $this->createUser($profsNorm, $nomProf, $prenomProf, password_hash($profsNorm, PASSWORD_DEFAULT), "ENSEIGNANT");
                        array_push($enseignants, [$profsNorm, $profsNorm]);
                    } else {
                        $profnull = $this->selectIdWhereIdentifiant('null');
                        if (!in_array($profnull, array_column($enseignants, 1))) {
                            $this->createUser('null', null, null, 'null', "ENSEIGNANT");
                            array_push($enseignants, [$this->selectIdWhereIdentifiant('null'), 'null']);
                        }
                    }
                }

                //Creates a matiere(if doesn't exist)
                //and adds to a $matieres so the next recording won't recreate a matiere
                if (!in_array($id_matiere, $matieres)) {
                    $this->createMatiere($id_matiere, $matiere);
                    array_push($matieres, $id_matiere);
                }

                //Creates a cours(if doesn't exist)
                //and adds to a $cours so the next recording won't recreate a cours
                if (!in_array(array($id_matiere, $date_debut, $date_fin), $cours)) {
                    if ($profs != null) {
                        $this->createCours($date, $heure, $duree, $controle, $id_matiere, $this->selectIdWhereIdentifiant($profs), $type);
                    } else {
                        $this->createCours($date, $heure, $duree, $controle, $id_matiere, $this->selectIdWhereIdentifiant('null'), $type);
                    }
                    array_push($cours, [$id_matiere, $date_debut, $date_fin]);
                }
                $id_cours = $this->getIdCours($id_matiere, $date_debut, $date_fin);

                //Creates an absence(if doesn't exist)
                //and adds to a $absences so if it repeats for some reason, it won't be recreated
                //If absence is already justified, it creates a justificatif for this absence, and also makes a connection between absence and justificatif
                if (!in_array(array($idEtudiantDb, $id_cours), $absences)) {
                    if ($justification == "Absence justifiée" || $commentaire != "") {
                        // createAbsence attend l'identifiant (INE) du CSV, ok
                        if($justification == "Absence justifiée") {
                            $id_absence = $this->createAbsence($id_user, $id_cours, 'VALIDEE');
                            $id_justif = $this->createJustificatif($date_debut, $date_fin, $motifAbsence, $commentaire, null, null, 'VALIDEE');
                        } if($justification == "Non justifié") {
                            $id_absence = $this->createAbsence($id_user, $id_cours, 'EN ATTENTE');
                            $id_justif = $this->createJustificatif($date_debut, $date_fin, $motifAbsence, $commentaire, null, null, 'EN ATTENTE');
                        }
                        $this->createAbsJustif($id_justif, $id_absence);
                    } else {
                        $this->createAbsence($id_user, $id_cours);
                    }
                    array_push($absences, [$idEtudiantDb, $id_cours]);
                }
            }
            fclose($handle);
        } else {
            echo "Impossible d'ouvrir le fichier CSV.";
        }
    }
}

?>