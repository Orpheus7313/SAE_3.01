<?php

/**
 * Variante enrichie d'un justificatif, incluant des informations sur l'étudiant
 * (INE, nom, prénom), le cours (nom, type) et l'enseignant.
 *
 * @package Model
 */
class JustificatifDetailed extends Justificatif
{
    /** @var int INE de l'étudiant */
    private $etuINE;
    /** @var string Nom de l'étudiant */
    private $nomEtu;
    /** @var string Prénom de l'étudiant */
    private $prenomEtu;
    /** @var string Nom du cours */
    private $nomCours;
    /** @var string Type du cours */
    private $coursType;
    /** @var bool Indique si le cours est un contrôle */
    private $controle;
    /** @var string Nom de l'enseignant */
    private $nomEnseignant;

    /**
     * Constructeur.
     *
     * @param int $idJustificatif
     * @param int $idAbsence
     * @param string $dateDebut
     * @param string $dateFin
     * @param string $motif
     * @param string $commentaire
     * @param int $etuINE
     * @param string $nomEtu
     * @param string $prenomEtu
     * @param string $nomCours
     * @param string $coursType
     * @param bool $controle
     * @param string $nomEnseignant
     * @param string|null $nomFichier
     * @param string|null $cheminFichier
     * @param string|null $etat
     */
    public function __construct(
        int     $idJustificatif,
        int     $idAbsence,
        string  $dateDebut,
        string  $dateFin,
        string  $motif,
        string  $commentaire,
        int     $etuINE,
        string  $nomEtu,
        string  $prenomEtu,
        string  $nomCours,
        string  $coursType,
        bool    $controle,
        string  $nomEnseignant,
        ?string $nomFichier = null,
        ?string $cheminFichier = null,
        ?string $etat = null
    )
    {
        parent::__construct($idJustificatif, $idAbsence, $dateDebut, $dateFin, $motif, $commentaire, $nomFichier, $cheminFichier, $etat);
        $this->etuINE = $etuINE;
        $this->nomEtu = $nomEtu;
        $this->prenomEtu = $prenomEtu;
        $this->nomCours = $nomCours;
        $this->coursType = $coursType;
        $this->controle = $controle;
        $this->nomEnseignant = $nomEnseignant;
    }

    /** @return string */
    public function getPrenomEtu(): string
    {
        return $this->prenomEtu;
    }

    /** @return string */
    public function getNomEtu(): string
    {
        return $this->nomEtu;
    }

    /** @return string */
    public function getNomEnseignant(): string
    {
        return $this->nomEnseignant;
    }

    /** @return string */
    public function getNomCours(): string
    {
        return $this->nomCours;
    }

    /** @return int */
    public function getEtuINE(): int
    {
        return $this->etuINE;
    }

    /** @return string */
    public function getCoursType(): string
    {
        return $this->coursType;
    }

    /** @return bool */
    public function isControle(): bool
    {
        return $this->controle;
    }



}