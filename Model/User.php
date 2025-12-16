<?php


/**
 * Représente un utilisateur dans le système (étudiant, enseignant, responsable...).
 *
 * @package Model
 */
class User
{
    /** @var int Identifiant interne */
    private int $id;
    /** @var string Identifiant (INE ou autre) utilisé pour la connexion */
    private string $identifiant;
    /** @var string Nom */
    private string $nom;
    /** @var string Prénom */
    private string $prenom;
    /** @var string Rôle (ETUDIANT, ENSEIGNANT, etc.) */
    private string $role;

    /**
     * Constructeur.
     * @param int $id
     * @param string $identifiant
     * @param string $nom
     * @param string $prenom
     * @param string $role
     */
    public function __construct(
        int    $id,
        string $identifiant,
        string $nom,
        string $prenom,
        string $role
    )
    {
        $this->id = $id;
        $this->identifiant = $identifiant;
        $this->nom = $nom;
        $this->prenom = $prenom;
        $this->role = $role;
    }


    /** @return int */
    public function getId(): int
    {
        return $this->id;
    }

    /** @return string */
    public function getIdentifiant(): string
    {
        return $this->identifiant;
    }

    /** @return string */
    public function getNom(): string
    {
        return $this->nom;
    }

    /** @return string */
    public function getPrenom(): string
    {
        return $this->prenom;
    }

    /** @return string */
    public function getRole(): string
    {
        return $this->role;
    }
}