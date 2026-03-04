<?php


/**
 * Représente un justificatif lié à (au moins) une absence et pouvant contenir
 * des fichiers (nom/chemin).
 * @package Model
 */
class Justificatif
{
    /** @var int Identifiant du justificatif */
    private int $idJustificatif;
    /** @var int Identifiant de l'absence principale liée */
    private int $idAbsence;
    /** @var string Date/heure de début couverte par le justificatif */
    private string $dateDebut;
    /** @var string Date/heure de fin couverte par le justificatif */
    private string $dateFin;
    /** @var string Motif du justificatif */
    private string $motif;
    /** @var string Commentaire libre */
    private string $commentaire;
    /** @var string Nom du fichier stocké (optionnel) */
    private string $nomFichier;
    /** @var string Chemin relatif/absolu du fichier (optionnel) */
    private string $cheminFichier;
    /** @var string|null État du justificatif (EN ATTENTE, VALIDEE, REFUSEE, RETOURNEE) */
    private ?string $etat;

    /**
     * Constructeur.
     *
     * @param int $idJustificatif
     * @param int $idAbsence
     * @param string $dateDebut
     * @param string $dateFin
     * @param string $motif
     * @param string $commentaire
     * @param string|null $nomFichier
     * @param string|null $cheminFichier
     * @param string|null $etat
     */
    public function __construct(
        int    $idJustificatif,
        int    $idAbsence,
        string $dateDebut,
        string $dateFin,
        string $motif,
        string $commentaire,
        ?string $nomFichier = null,
        ?string $cheminFichier = null,
        ?string $etat = null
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
        $this->etat = $etat ?? null;
    }

    /** @return string|null */
    public function getEtat(): ?string
    {
        return $this->etat;
    }

    /** @return int */
    public function getIdJustificatif(): int
    {
        return $this->idJustificatif;
    }

    /** @return int */
    public function getIdAbsence(): int
    {
        return $this->idAbsence;
    }

    /** @return string */
    public function getDateDebut(): string
    {
        return $this->dateDebut;
    }

    /** @return string */
    public function getDateFin(): string
    {
        return $this->dateFin;
    }

    /** @return string */
    public function getMotif(): string
    {
        return $this->motif;
    }

    /** @return string */
    public function getCommentaire(): string
    {
        return $this->commentaire;
    }

    /** @return string */
    public function getNomFichier(): string
    {
        return $this->nomFichier;
    }

    /** @return string */
    public function getCheminFichier(): string
    {
        return $this->cheminFichier;
    }


}