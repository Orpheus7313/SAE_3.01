<?php

class Absences
{
    public int $idAbsence;
    public int $idEtudiant;
    public int $idCours;
    public string $motif;
    public string $commentaire;
    public string $statut;

    public function __construct(
        int    $idAbsence,
        int    $idEtudiant,
        int    $idCours,
        string $motif,
        string $commentaire,
        string $statut
    )
    {
        $this->idAbsence = $idAbsence;
        $this->idEtudiant = $idEtudiant;
        $this->idCours = $idCours;
        $this->motif = $motif;
        $this->commentaire = $commentaire;
        $this->statut = $statut;
    }

    public function getIdAbsence(): int
    {
        return $this->idAbsence;
    }

    public function getIdEtudiant(): int
    {
        return $this->idEtudiant;
    }

    public function getIdCours(): int
    {
        return $this->idCours;
    }

    public function getMotif(): string
    {
        return $this->motif;
    }

    public function getCommentaire(): string
    {
        return $this->commentaire;
    }

    public function getStatut(): string
    {
        return $this->statut;
    }

}