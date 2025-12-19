<?php

class MailEvaluation
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function notifierControlesPourAbsence(int $idAbsence): void
    {
        $mail = new Mail($this->pdo);
        $mail->envoyerPreventionControle($idAbsence);
    }

    public function notifierControlesDepuisImportCSV(array $idsAbsences): void
    {
        foreach ($idsAbsences as $idAbsence) {
            $this->notifierControlesPourAbsence($idAbsence);
        }
    }
}
