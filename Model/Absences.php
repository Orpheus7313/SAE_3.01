<?php

class Absences
{
    public int $id;
    public int $etudiantId;
    public string $statut;
    public String  $matiere;
    public String $date_debut;



    public function __construct(
        int     $id,
        int     $etudiantId,
        string  $statut,
        string  $matiere,
        String $date_debut

    )
    {
        $this->id = $id;
        $this->etudiantId = $etudiantId;
        $this->statut = $statut;
        $this->matiere = $matiere;
        $this->date_debut = $date_debut;

    }


    public function getId(): int
    {
        return $this->id;
    }

    public function getEtudiantId(): int
    {
        return $this->etudiantId;
    }

    public function getStatut(): string
    {
        return $this->statut;
    }

    public function getMatiere(): string
    {
        return $this->matiere;
    }

    public function getDateDebut(): string
    {
        return $this->date_debut;
    }




}