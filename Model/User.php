<?php


/**
 * This Class Represent a user in the system.
 */
class User
{
    private int $id;
    private string $identifiant;
    private string $nom;
    private string $prenom;
    private string $role;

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


    public function getId(): int
    {
        return $this->id;
    }

    public function getIdentifiant(): string
    {
        return $this->identifiant;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function getPrenom(): string
    {
        return $this->prenom;
    }

    public function getRole(): string
    {
        return $this->role;
    }
}