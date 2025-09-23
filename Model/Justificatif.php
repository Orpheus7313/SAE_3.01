<?php

namespace Model;
class Justificatif {
    public $nom;
    public $prenom;
    public $date_debut;
    public $date_fin;

    public function estValide() {
        return strtotime($this->date_fin) >= strtotime($this->date_debut) && !is_null($this->nom)|| !is_null($this->prenom);
    }
}