<?php

namespace Model;
use Exception;

class Justificatif {
    public $nom;
    public $prenom;
    public $date_debut;
    public $date_fin;
    public $commentaire;

    public function valider() {
        $erreurs = [];

        if (empty($this->nom)) $erreurs[] = "Le nom est obligatoire.";
        if (empty($this->prenom)) $erreurs[] = "Le prénom est obligatoire.";
        if (empty($this->date_debut)) $erreurs[] = "La date de début est obligatoire.";
        if (empty($this->date_fin)) $erreurs[] = "La date de fin est obligatoire.";
        if (strtotime($this->date_fin) < strtotime($this->date_debut)) {
            $erreurs[] = "La date de fin ne peut pas être antérieure à la date de début.";
        }

        return $erreurs;
    }
}