<?php
namespace Model;
use Model\Justificatif;

class JustificatifDetailed extends Justificatif
{
    private $etuINE;
    private $nomEtu;
    private $prenomEtu;
    private $nomCours;
    private $coursType;
    private $controle;
    private $nomEnseignant;

    public function __construct(
        int     $idJustificatif,
        int     $idAbsence,
        string  $dateDebut,
        string  $dateFin,
        string  $motif,
        string  $commentaire,
        ?string $nomFichier = null,
        ?string $cheminFichier = null,
        int     $etuINE,
        string  $nomEtu,
        string  $prenomEtu,
        string  $nomCours,
        string  $coursType,
        bool    $controle,
        string  $nomEnseignant,
    )
    {
        parent::__construct($idJustificatif, $idAbsence, $dateDebut, $dateFin, $motif, $commentaire, $nomFichier, $cheminFichier);
        $this->etuINE = $etuINE;
        $this->nomEtu = $nomEtu;
        $this->prenomEtu = $prenomEtu;
        $this->nomCours = $nomCours;
        $this->coursType = $coursType;
        $this->controle = $controle;
        $this->nomEnseignant = $nomEnseignant;
    }

    public function getPrenomEtu(): string
    {
        return $this->prenomEtu;
    }

    public function getNomEtu(): string
    {
        return $this->nomEtu;
    }

    public function getNomEnseignant(): string
    {
        return $this->nomEnseignant;
    }

    public function getNomCours(): string
    {
        return $this->nomCours;
    }

    public function getEtuINE(): int
    {
        return $this->etuINE;
    }

    public function getCoursType(): string
    {
        return $this->coursType;
    }

    public function isControle(): bool
    {
        return $this->controle;
    }



}