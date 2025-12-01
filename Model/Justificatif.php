<?php

namespace Model;

/**
 *Represent a justificatif for an absence.
 */
class Justificatif
{
    private int $idJustificatif;
    private int $idAbsence;
    private string $dateDebut;
    private string $dateFin;
    private string $motif;
    private string $commentaire;
    private string $nomFichier;
    private string $cheminFichier;

    public function __construct(
        int    $idJustificatif,
        int    $idAbsence,
        string $dateDebut,
        string $dateFin,
        string $motif,
        string $commentaire,
        ?string $nomFichier = null,
        ?string $cheminFichier = null
    )
    {
        $this->idJustificatif = $idJustificatif;
        $this->idAbsence = $idAbsence;
        $this->dateDebut = $dateDebut;
        $this->dateFin = $dateFin;
        $this->motif = $motif;
        $this->commentaire = $commentaire;
        $this->nomFichier = $nomFichier ?? '';
        $this->cheminFichier = $cheminFichier ?? '';
    }

    public function getIdJustificatif(): int
    {
        return $this->idJustificatif;
    }

    public function getIdAbsence(): int
    {
        return $this->idAbsence;
    }

    public function getDateDebut(): string
    {
        return $this->dateDebut;
    }

    public function getDateFin(): string
    {
        return $this->dateFin;
    }

    public function getMotif(): string
    {
        return $this->motif;
    }

    public function getCommentaire(): string
    {
        return $this->commentaire;
    }

    public function getNomFichier(): string
    {
        return $this->nomFichier;
    }

    public function getCheminFichier(): string
    {
        return $this->cheminFichier;
    }


}