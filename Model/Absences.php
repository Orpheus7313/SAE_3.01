<?php

class Absences
{
    public int $id;
    public int $etudiantId;
    public string $statut;
    public String  $matiere;
    public int $coursId;


    public function __construct(
        int     $id,
        int     $etudiantId,
        string  $statut,
        string  $matiere,
        int     $coursId

    )
    {
        $this->id = $id;
        $this->etudiantId = $etudiantId;
        $this->statut = $statut;
        $this->matiere = $matiere;
        $this->coursId = $coursId;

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

    public function getDateEvenement(): DateTime
    {
        return $this->dateEvenement;
    }

    public function getMatiere(): string
    {
        return $this->matiere;
    }

    public function getCoursId(): int
    {
        return $this->coursId;
    }



}