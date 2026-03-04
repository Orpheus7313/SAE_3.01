<?php
/**
 * Représente une absence simple d'un étudiant.
 *
 * Contient les informations basiques utilisées dans les vues et les transferts
 * de données (id, étudiant, statut, matière et début de la séance).
 *
 * @package Model
 */
class Absences
{
    /** @var int Identifiant de l'absence (id_absence) */
    public int $id;
    /** @var int Identifiant de l'étudiant (id_utilisateur) */
    public int $etudiantId;
    /** @var string Statut de l'absence (EN ATTENTE, VALIDEE, REFUSEE, ...) */
    public string $statut;
    /** @var string Nom de la matière liée à l'absence */
    public string $matiere;
    /** @var string Date/heure de début du cours (format DB) */
    public string $date_debut;


    /**
     * Constructeur.
     *
     * @param int $id Identifiant de l'absence
     * @param int $etudiantId Identifiant de l'étudiant
     * @param string $statut Statut de l'absence
     * @param string $matiere Nom de la matière
     * @param string $date_debut Date/heure de début du cours
     */
    public function __construct(
        int    $id,
        int    $etudiantId,
        string $statut,
        string $matiere,
        string $date_debut

    )
    {
        $this->id = $id;
        $this->etudiantId = $etudiantId;
        $this->statut = $statut;
        $this->matiere = $matiere;
        $this->date_debut = $date_debut;

    }


    /** @return int */
    public function getId(): int
    {
        return $this->id;
    }

    /** @return int */
    public function getEtudiantId(): int
    {
        return $this->etudiantId;
    }

    /** @return string */
    public function getStatut(): string
    {
        return $this->statut;
    }

    /** @return string */
    public function getMatiere(): string
    {
        return $this->matiere;
    }

    /** @return string */
    public function getDateDebut(): string
    {
        return $this->date_debut;
    }


}