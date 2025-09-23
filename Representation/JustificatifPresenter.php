<?php

class JustificatifPresenter
{
    private $justificatif;

    public function __construct($justificatif)
    {
        $this->justificatif = $justificatif;
    }

    public function messageValidation()
    {
        return $this->justificatif->valider();
}}