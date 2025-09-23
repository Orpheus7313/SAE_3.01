<?php
class JustificatifPresenter {
    private $justificatif;

    public function __construct($justificatif) {
        $this->justificatif = $justificatif;
    }

    public function messageValidation() {
        if ($this->justificatif->estValide()) {
            return "<p style='color:green;'>Formulaire valide.</p>";
        } else {
            return "<p style='color:red;'>La date de fin est antérieure à la date de début.</p>";
        }
    }
}