<?php

class User
{
    private int $id;
    private string $identifiant;
    private string $nom;
    private string $prenom;
    private string $date_naissance;
    private string $role;

    public function __construct(
        int    $id,
        string $identifiant,
        string $nom,
        string $prenom,
        string $date_naissance,
        string $role
    )
    {
        $this->id = $id;
        $this->identifiant = $identifiant;
        $this->nom = $nom;
        $this->prenom = $prenom;
        $this->date_naissance = $date_naissance;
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

    public function getDateNaissance(): string
    {
        return $this->date_naissance;
    }

    public function getRole(): string
    {
        return $this->role;
    }
}