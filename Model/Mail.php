<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/AbsencesData.php';
require_once __DIR__ . '/JustificatifData.php';

require_once __DIR__ . '/../vendor/autoload.php';

/**
 * Classe Mail - utilitaire pour envoyer des emails via PHPMailer.
 *
 * Fournit une API fluide (to/subject/body/attach) et quelques templates internes
 * pour envoyer différents types de courriels liés aux justificatifs.
 *
 * @package Model
 */
class Mail {
    /** @var PDO|null Instance PDO */
    private PDO $pdo;
    /** @var PHPMailer Instance PHPMailer  */
    private PHPMailer $mail;

    /**
     * Constructeur.
     *
     * @param PDO|null $pdo Instance PDO .
     */
    public function __construct(?PDO $pdo = null) {

        // We permit the mail to access our database
        if ($pdo !== null) {
            $this->pdo = $pdo;
        }

        $this->mail = new PHPMailer(true);

        // Config SMTP
        $this->mail->isSMTP();
        $this->mail->Host = 'smtp.gmail.com';
        $this->mail->SMTPAuth = true;
        $this->mail->Username = 'u7456313258@gmail.com';
        $this->mail->Password = 'ndmdbeyupwyygrdc';
        $this->mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $this->mail->Port = 465;

        $this->mail->CharSet = 'UTF-8';
        $this->mail->isHTML(true);
        $this->mail->setFrom('u7456313258@gmail.com', 'NoReply');
    }

    /**
     * Définit le destinataire principal.
     * @param string $email
     * @return $this
     */
    public function to(string $email): self {
        $this->mail->clearAddresses();
        $this->mail->addAddress($email);
        return $this;
    }

    /**
     * Définit le sujet du mail.
     * @param string $subject
     * @return $this
     */
    public function subject(string $subject): self {
        $this->mail->Subject = $subject;
        return $this;
    }

    /**
     * Définit le contenu HTML du message.
     * @param string $html
     * @return $this
     */
    public function body(string $html): self {
        $this->mail->Body = $html;
        return $this;
    }

    /**
     * Ajoute une image embarquée (CID) au mail.
     * @param string $path Chemin du fichier image
     * @param string $cid Identifiant CID utilisé dans le HTML
     * @return $this
     */
    public function attachImage(string $path, string $cid): self {
        $this->mail->addEmbeddedImage($path, $cid);
        return $this;
    }

    /**
     * Ajoute une pièce jointe.
     * @param string $path Chemin du fichier à joindre
     * @return $this
     */
    public function attachFile(string $path): self {
        $this->mail->addAttachment($path);
        return $this;
    }

    /**
     * Envoie le message préparé.
     * @return bool True si l'envoi s'est bien déroulé.
     */
    public function send(): bool {
        try {
            $this->mail->send();
            return true;
        } catch (Exception $e) {
            error_log("Erreur mail : " . $this->mail->ErrorInfo);
            return false;
        }
    }

    /**
     * Helper safe-escaper: force la valeur en string et appelle htmlspecialchars
     */
    private function esc($value): string {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Template HTML de récapitulatif utilisé par envoyerRecapitulatif().
     * @return string HTML
     */
    private function templateRecapitulatif($nom, $prenom, $motif, $date_debut, $date_fin, $commentaire = '')
    {
        return '
            <html lang="fr">
             <head>
              <meta charset="UTF-8">
              <title>Récapitulatif de votre justificatif</title>
             </head>
             <body>
              <h3>Récapitulatif de votre justificatif d\'absence</h3>
              <span><strong>Nom :</strong> ' . $this->esc($nom) . '</span><br>
              <span><strong>Prénom :</strong> ' . $this->esc($prenom) . '</span><br>
              <span><strong>Motif :</strong> ' . $this->esc($motif) . '</span><br>
              <span><strong>Date de début :</strong> ' . $this->esc($date_debut) . '</span><br>
              <span><strong>Date de fin :</strong> ' . $this->esc($date_fin) . '</span><br>
              <span><strong>Commentaire :</strong> '. $this->esc($commentaire) . '</span><br>

              <hr>
              <div style="text-align:center;color:#888;margin-top:20px;">
                <span>Université Polytechnique Hauts-de-France</span><br>
                <span>Cet e-mail a été généré automatiquement par l\'UPHF.</span><br>
                <img src="cid:uphf_logo" alt="UPHF" style="width:120px;">
              </div>
             </body>
            </html>';
    }

    /**
     * Envoie un mail de récapitulatif pour un justificatif lié à une absence.
     *
     * @param int $idAbsence Identifiant de l'absence
     * @return bool True si envoyé, false sinon
     * @throws Exception Si la PDO nécessaire n'est pas présente
     */
    public function envoyerRecapitulatif($idAbsence) {
        if (!isset($this->pdo)) {
            throw new Exception("PDO instance is required to send recap email.");
        }

        // Retrieve absence data
        $absence = new AbsencesData($this->pdo);
        $details = $absence->getAbsenceDetailsById($idAbsence) ?? [];

        // Récupérer justificatif data
        $justData = new JustificatifData($this->pdo);
//        $justificatif = $justData->getJustificatifsByAbsence($idAbsence) ?? [];
        $justificatif = $justData->getJustificatifsByAbsence($idAbsence)?? [];

        // We receive the first element
        if (is_array($justificatif)) {
            $justificatif = $justificatif[0] ?? null;
        }

        // If null → argumentative does not exist
        if (!$justificatif) {
            error_log("Aucun justificatif trouvé pour l'absence $idAbsence");
            return false;
        }

        $nom = $details['nom_etudiant'] ?? $details['nom'] ?? '';
        $prenom = $details['prenom'] ?? $details['prenom_etudiant'] ?? '';
        $motif      = $justificatif->getMotif() ?? '';
        $date_debut = $justificatif->getDateDebut() ?? '';
        $date_fin   = $justificatif->getDateFin() ?? '';
        $commentaire = $justificatif->getCommentaire() ?? '';

        $html = $this->templateRecapitulatif(
            $nom, $prenom, $motif, $date_debut, $date_fin, $commentaire
        );

        $logoPath = __DIR__ . '/../images/UPHF_logo.png';

        $this
            ->to($details['email'] ?? 'erincousin77@yahoo.fr')
            ->subject("Recapitulatif de votre justificatif")
            ->body($html);

        if (file_exists($logoPath)) {
            $this->attachImage($logoPath, 'uphf_logo');
        }
        return $this->send();
    }

    /**
     * Template HTML pour demander des informations supplémentaires.
     */
    private function templateDemandeSupplementaire($nom, $prenom, $motif, $date_debut, $date_fin, $com_resp)
    {
        return '
            <html lang="fr">
             <head>
              <meta charset="UTF-8">
              <title>Demande d\'informations supplémentaires</title>
             </head>
             <body>
              <h3>Le responsable pédagogique demande plus d\'information à propos de votre absence</h3>
              <span><strong>Nom :</strong> ' . $this->esc($nom) . '</span><br>
              <span><strong>Prénom :</strong> ' . $this->esc($prenom) . '</span><br>
              <span><strong>Motif :</strong> ' . $this->esc($motif) . '</span><br>
              <span><strong>Date de début :</strong> ' . $this->esc($date_debut) . '</span><br>
              <span><strong>Date de fin :</strong> ' . $this->esc($date_fin) . '</span><br>
              <span><strong>Commentaire du responsable :</strong> ' . $this->esc($com_resp) . '</span><br>

              <hr>
              <div style="text-align:center;color:#888;margin-top:20px;">
                <span>Université Polytechnique Hauts-de-France</span><br>
                <span>Cet e-mail a été généré automatiquement par l\'UPHF.</span><br>
                <img src="cid:uphf_logo" alt="UPHF" style="width:120px;">
              </div>
             </body>
            </html>';
    }

    /**
     * Envoie la demande d'information supplémentaire.
     */
    public function envoyerDemandeInfos($idAbsence, $commentaire)
    {
        $justData = new JustificatifData($this->pdo);
        $justificatif = $justData->getJustificatifsByAbsence($idAbsence)[0] ?? null;

        if (!$justificatif) {
            return false;
        }

        $absence = new AbsencesData($this->pdo);
        $details = $absence->getAbsenceDetailsById($idAbsence) ?? [];

        $nom = $details['nom_etudiant'] ?? $details['nom'] ?? '';
        $prenom = $details['prenom'] ?? $details['prenom_etudiant'] ?? '';
        $motif = $justificatif->getMotif() ?? '';
        $date_debut = $justificatif->getDateDebut() ?? '';
        $date_fin = $justificatif->getDateFin() ?? '';
        $commentaire = $commentaire ?? '';

        $html = $this->templateDemandeSupplementaire(
            $nom, $prenom, $motif, $date_debut, $date_fin, $commentaire
        );

        $logoPath = __DIR__ . '/../images/UPHF_logo.png';

        $mail = (new Mail())
            ->to($details['email'] ?? 'erincousin77@yahoo.fr')
            ->subject("Demande d'informations complémentaires pour votre justificatif")
            ->body($html);

        if (file_exists($logoPath)) {
            $mail->attachImage($logoPath, 'uphf_logo');
        }

        return $mail->send();
    }

    /**
     * Template HTML pour valider l'absence.
     */
    private function templateValidation($nom, $prenom, $motif, $date_debut, $date_fin, $com_resp)
    {
        return '
            <html>
             <head>
              <meta charset="UTF-8">
              <title>Validation du justificatif de votre absence</title>
             </head>
             <body>
              <h3>Le responsable pédagogique a validé votre absence</h3>
              <span><strong>Nom :</strong> ' . htmlspecialchars($nom) . '</span><br>
              <span><strong>Prénom :</strong> ' . htmlspecialchars($prenom) . '</span><br>
              <span><strong>Motif :</strong> ' . htmlspecialchars($motif) . '</span><br>
              <span><strong>Date de début :</strong> ' . htmlspecialchars($date_debut) . '</span><br>
              <span><strong>Date de fin :</strong> ' . htmlspecialchars($date_fin) . '</span><br>
              <span><strong>Commentaire du responsable :</strong> ' . htmlspecialchars($com_resp) . '</span><br>

              <hr>
              <div style="text-align:center;color:#888;margin-top:20px;">
                <span>Université Polytechnique Hauts-de-France</span><br>
                <span>Cet e-mail a été généré automatiquement par l\'UPHF.</span><br>
                <img src="cid:uphf_logo" alt="UPHF" style="width:120px;">
              </div>
             </body>
            </html>';
    }

    /**
     * Envoie la validation de l'absence.
     */
    public function envoyerValidation($idAbsence, $commentaire)
    {
        $justData = new JustificatifData($this->pdo);
        $justificatif = $justData->getJustificatifsByAbsence($idAbsence)[0] ?? null;

        if (!$justificatif) {
            return false;
        }

        $absence = new AbsencesData($this->pdo);
        $details = $absence->getAbsenceDetailsById($idAbsence) ?? [];

        $nom = $details['nom_etudiant'] ?? $details['nom'] ?? '';
        $prenom = $details['prenom'] ?? $details['prenom_etudiant'] ?? '';
        $motif = $justificatif->getMotif() ?? '';
        $date_debut = $justificatif->getDateDebut() ?? '';
        $date_fin = $justificatif->getDateFin() ?? '';
        $commentaire = $commentaire ?? '';

        $html = $this->templateValidation(
            $nom, $prenom, $motif, $date_debut, $date_fin, $commentaire
        );

        $logoPath = __DIR__ . '/../images/UPHF_logo.png';

        $mail = (new Mail())
            ->to($details['email'] ?? 'erincousin77@yahoo.fr')
            ->subject("Validation de votre justificatif d'absence")
            ->body($html);

        if (file_exists($logoPath)) {
            $mail->attachImage($logoPath, 'uphf_logo');
        }

        return $mail->send();
    }

    /**
     * Template HTML pour refuser l'absence.
     */
    private function templateRefus($nom, $prenom, $motif, $date_debut, $date_fin, $com_resp)
    {
        return '
            <html>
             <head>
              <meta charset="UTF-8">
              <title>Refus du justificatif de votre absence</title>
             </head>
             <body>
              <h3>Le responsable pédagogique a refusé votre justifictaif d\'absence</h3>
              <span><strong>Nom :</strong> ' . htmlspecialchars($nom) . '</span><br>
              <span><strong>Prénom :</strong> ' . htmlspecialchars($prenom) . '</span><br>
              <span><strong>Motif :</strong> ' . htmlspecialchars($motif) . '</span><br>
              <span><strong>Date de début :</strong> ' . htmlspecialchars($date_debut) . '</span><br>
              <span><strong>Date de fin :</strong> ' . htmlspecialchars($date_fin) . '</span><br>
              <span><strong>Commentaire du responsable :</strong> ' . htmlspecialchars($com_resp) . '</span><br>

              <hr>
              <div style="text-align:center;color:#888;margin-top:20px;">
                <span>Université Polytechnique Hauts-de-France</span><br>
                <span>Cet e-mail a été généré automatiquement par l\'UPHF.</span><br>
                <img src="cid:uphf_logo" alt="UPHF" style="width:120px;">
              </div>
             </body>
            </html>';
    }

    /**
     * Envoie le refus du justificatif de l'absence.
     */
    public function envoyerRefus($idAbsence, $commentaire)
    {
        $justData = new JustificatifData($this->pdo);
        $justificatif = $justData->getJustificatifsByAbsence($idAbsence)[0] ?? null;

        if (!$justificatif) {
            return false;
        }

        $absence = new AbsencesData($this->pdo);
        $details = $absence->getAbsenceDetailsById($idAbsence) ?? [];

        $nom = $details['nom_etudiant'] ?? $details['nom'] ?? '';
        $prenom = $details['prenom'] ?? $details['prenom_etudiant'] ?? '';
        $motif = $justificatif->getMotif() ?? '';
        $date_debut = $justificatif->getDateDebut() ?? '';
        $date_fin = $justificatif->getDateFin() ?? '';
        $commentaire = $commentaire ?? '';

        $html = $this->templateRefus(
            $nom, $prenom, $motif, $date_debut, $date_fin, $commentaire
        );

        $logoPath = __DIR__ . '/../images/UPHF_logo.png';

        $mail = (new Mail())
            ->to($details['email'] ?? 'erincousin77@yahoo.fr')
            ->subject("Refus de votre justificatif d'absence")
            ->body($html);

        if (file_exists($logoPath)) {
            $mail->attachImage($logoPath, 'uphf_logo');
        }

        return $mail->send();
    }

    /**
     * Template de prévention de contrôle et envoi associé.
     */
    private function templatePreventionControle($nom, $prenom, $absence)
    {
        $htmlEvalutation = '';

        if (!empty($absence['evalutations'])) {
            foreach ($absence['evalutations'] as $eval) {
                $htmlEvalutation .= '
                <div style="margin-bottom:12px;padding:10px;border:1px solid #ddd;border-radius:6px;">
                    <strong>Matière :</strong> ' . $this->esc($eval['matiere']) . '<br>
                    <strong>Heure :</strong> ' . $this->esc($eval['date_debut']) . ' → ' . $this->esc($eval['date_fin']) . '<br>
                    <strong>Enseignant :</strong> ' . $this->esc($eval['enseignant']) . '<br>
                </div>
                ';
            }
        } else {
            $htmlEvalutation .= '<p> Aucune évaluation prévue pendant cette période d\'absence. </p>';
        }

        return '
            <html lang="fr">
             <head>
              <meta charset="UTF-8">
              <title>Contrôle lors de votre absence</title>
             </head>
             <body>
              <h3>Contrôle lors de votre absence</h3>
              <span><strong>Nom :</strong> ' . $this->esc($nom) . '</span><br>
              <span><strong>Prénom :</strong> ' . $this->esc($prenom) . '</span><br>
              <span><strong> Date de l\'absence : </strong>'. $this->esc($absence['absence_date']) .'</span><br>
              
              <h4>Nous vous informons qu\'un ou plusieurs contrôles sont prévus pendant votre période d\'absence :</h4>
              ' . $htmlEvalutation . '

              <hr>
              <div style="text-align:center;color:#888;margin-top:20px;">
                <span>Université Polytechnique Hauts-de-France</span><br>
                <span>Cet e-mail a été généré automatiquement par l\'UPHF.</span><br>
                <img src="cid:uphf_logo" alt="UPHF" style="width:120px;">
              </div>
             </body>
            </html>
        ';
    }

    public function envoyerPreventionControle($idAbsence, $date_controle, $matiere) {
        $absence = new AbsencesData($this->pdo);

        if (!isset($this->pdo)) {
            throw new Exception("PDO instance is required.");
        }

        $absenceData = new AbsencesData($this->pdo);
        $details = $absenceData->getEvaluationsOnAbsenceDays($idAbsence) ?? [];

        // No evaluation -> Nothing
        if (empty($details['evaluations'])) {
            return false;
        }

        // Only keep lecons with evaluation
        $details['evaluations'] = array_values(array_filter(
            $details['evaluations'],
            fn($eval) => !empty($eval['est_controle']) && $eval['est_controle'] === true
        ));

        $nom    = $details['nom_etudiant'] ?? $details['nom'] ?? '';
        $prenom = $details['prenom'] ?? $details['prenom_etudiant'] ?? '';

        $html = $this->templatePreventionControle($nom, $prenom, $details);

        $logoPath = __DIR__ . '/../images/UPHF_logo.png';

        $mail = (new Mail())
            ->to($details['email'] ?? 'erincousin77@yahoo.fr')
            ->subject("Contrôle lors de votre absence")
            ->body($html);

        if (file_exists($logoPath)) {
            $mail->attachImage($logoPath, 'uphf_logo');
        }

        return $mail->send();
    }
}
