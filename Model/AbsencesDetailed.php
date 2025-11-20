<?php

class AbsencesDetailed extends Absences
{
    public string $date_fin;
    public string $enseignant;
    public bool $controle;
    public string $cours_type;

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

    public function getDateFin(): string
    {
        return $this->date_fin;
    }

    public function getEnseignant(): string
    {
        return $this->enseignant;
    }

    public function isControle(): bool
    {
        return $this->controle;
    }

    public function getCoursType(): string
    {
        return $this->cours_type;
    }



}