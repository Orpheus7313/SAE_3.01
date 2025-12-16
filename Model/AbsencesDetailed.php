<?php
namespace Model;
/**
 * Représente une absence détaillée (hérite des Absences) contenant des informations
 * additionnelles comme la date de fin, l'enseignant, le type de cours et s'il s'agit
 * d'un contrôle.
 *
 * @package Model
 */
class AbsencesDetailed extends Absences
{
    /** @var string Date/heure de fin du cours */
    public string $date_fin;
    /** @var string Nom de l'enseignant */
    public string $enseignant;
    /** @var bool Indique si le cours est un contrôle */
    public bool $controle;
    /** @var string Type de cours (CM/TD/... ) */
    public string $cours_type;

    /**
     * Constructeur.
     *
     * @param int $id
     * @param int $etudiantId
     * @param string $statut
     * @param string $matiere
     * @param string $date_debut
     * @param string $date_fin
     * @param string $enseignant
     * @param bool $controle
     * @param string $cours_type
     */
    public function __construct(
        int $id,
        int $etudiantId,
        string $statut,
        string $matiere,
        string $date_debut,
        string $date_fin,
        string $enseignant,
        bool $controle,
        string $cours_type
    )
    {
        parent::__construct($id, $etudiantId, $statut, $matiere, $date_debut);
        $this->date_fin = $date_fin;
        $this->enseignant = $enseignant;
        $this->controle = $controle;
        $this->cours_type = $cours_type;
    }

    /** @return string */
    public function getDateFin(): string
    {
        return $this->date_fin;
    }

    /** @return string */
    public function getEnseignant(): string
    {
        return $this->enseignant;
    }

    /** @return bool */
    public function isControle(): bool
    {
        return $this->controle;
    }

    /** @return string */
    public function getCoursType(): string
    {
        return $this->cours_type;
    }



}