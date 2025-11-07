<?php
global $pdo;
session_start();

require_once '../../Model/AbsencesData.php';
require_once '../../Model/Bdd.php';

include_once(__DIR__ . '/utils/verify_connexion.php');

$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

$absencesData = new AbsencesData($pdo);
$absences = $absencesData->getAbsencesByStudentId($_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Justificatif d'absence - Université Polytechnique</title>
    <link rel="stylesheet" href="/SAE_3.01/View/css/global.css">
    <link rel="stylesheet" href="/SAE_3.01/View/css/depotForm.css">
</head>
<body>
<script src="/SAE_3.01/View/js/activePage.js"></script>
<script src="/SAE_3.01/View/js/Check.js"></script>

<?php include_once(__DIR__ . '/components/header.php') ?>

<main class="main-content">
    <h1 class="page-title">Justificatif d'absence</h1>

    <form id="absence-form" enctype="multipart/form-data" method="post" action="/SAE_3.01/Representation/upload_justificatif.php">

        <div class="form-label">
            <label for="idAbsence" class="form-label"> Absence :</label>
            <select class="form-select" id="idAbsence" name="idAbsence" required>
                <option value="">Sélectionner une absence...</option>
                <?php $absences = $absences ?? []; foreach ($absences as $absence):
                    $id = htmlspecialchars($absence->getId(), ENT_QUOTES, 'UTF-8');
                    $rawDate = $absence->getDateDebut(); // ex: "2025-10-24 08:30:00"
                    $dataStart = '';
                    $label = htmlspecialchars($rawDate, ENT_QUOTES, 'UTF-8');
                    if (!empty($rawDate)) {
                        try {
                            $dt = new DateTime($rawDate);
                            $dataStart = $dt->format('Y-m-d\TH:i'); // format pour datetime-local
                            $label = $dt->format('d/m/Y H:i');     // texte lisible dans l'option
                        } catch (Exception $e) {
                            // fallback : laisser la chaîne brute
                        }
                    }
                    ?>
                    <option value="<?= $id ?>" data-start="<?= htmlspecialchars($dataStart, ENT_QUOTES, 'UTF-8') ?>">
                        <?= 'absence du ' . $label ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="datetime-input">
            <label for="start-date" class="form-label">Date et heure de début de l'absence :</label>
            <input type="datetime-local" id="start-date" name="start-date" class="form-input" required>
        </div>

        <div class="datetime-input">
            <label for="end-date" class="form-label">Date et heure de fin de l'absence :</label>
            <input type="datetime-local" id="end-date" name="end-date" class="form-input" required>
        </div>

        <div class="form-group">
            <label for="motif" class="form-label">Motif :</label>
            <select id="motif" name="motif" class="form-select" required>
                <option value="">Sélectionner un motif...</option>
                <option value="raison-medical">Raison médicale</option>
                <option value="probleme-transport">Problème de transport</option>
                <option value="convocation-permis">Convocation au permis</option>
                <option value="probleme-personnel">Problème personnel</option>
                <option value="autre">Autre</option>
            </select>
        </div>

        <div class="form-group">
            <label for="commentaire" class="form-label">Commentaire :</label>
            <textarea id="commentaire" name="commentaire" class="form-textarea"
                      placeholder="Veuillez préciser les détails de votre absence..."></textarea>
        </div>

        <div class="file-upload-section">
            <input type="file" id="file-upload" name="file-upload[]" style="display: none;" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" multiple>
            <label for="file-upload" class="file-upload-btn">Ajouter une pièce jointe (formats acceptés : pdf, jpg, jpeg, png, doc, docx)</label>
            <div class="uploaded-files" id="uploaded-files"></div>
        </div>


        <!-- Options de debug: cocher pour voir les données dans la console du navigateur ou en JSON côté serveur -->
        <div class="form-group" style="margin-top:10px;">
            <label class="form-label">Options de test :</label>
            <div>
                <label style="margin-right:12px;"><input type="checkbox" name="debug" value="1"> Debug navigateur (console)</label>
                <label><input type="checkbox" name="debug_server" value="1"> Debug serveur (JSON)</label>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Envoyer</button>
            <button type="button" class="btn btn-secondary" onclick="resetForm()">Annuler</button>
        </div>
    </form>
</main>

<?php include_once(__DIR__ . '/components/footer.php') ?>

<!-- Appel du script d'upload progressif -->
<script src="/SAE_3.01/View/js/multiUpload.js"></script>
<script src="/SAE_3.01/View/js/autoImport.js"></script>
<script src="/SAE_3.01/View/js/Check.js"></script>

</body>
</html>