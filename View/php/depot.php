<?php require_once __DIR__ . '/utils/verify_connexion.php'; ?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <link rel="stylesheet" href="/View/css/depotForm.css">
</head>
<body>
<?php include_once(__DIR__ . '/components/header.php') ?>
<script src="../js/activePage.js"></script>
<script src="../js/Check.js"></script>



<main class="main-content">
    <h1 class="page-title">Justificatif d'absence</h1>

    <form id="absence-form" enctype="multipart/form-data" method="post" action="../../Representation/upload_justificatif.php">


        <div class="datetime-input">
            <label for="start-date" class="form-label">Date et heure de début du justificatif :</label>
            <input type="datetime-local" id="start-date" name="start-date" class="form-input" required>
        </div>

        <div class="datetime-input">
            <label for="end-date" class="form-label">Date et heure de fin du justificatif :</label>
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
            <!-- Remplacé le label par un bouton qui déclenche le selecteur via JS -->
            <button type="button" class="file-upload-btn">Ajouter une pièce jointe</button>
            <span class="file-hint">Formats acceptés : pdf, jpg, jpeg, png, doc, docx — Taille max : 5 MB</span>
            <div class="uploaded-files" id="uploaded-files"></div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Envoyer</button>
            <button type="button" class="btn btn-secondary" onclick="resetForm()">Annuler</button>
        </div>
    </form>
</main>

<?php include_once(__DIR__ . '/components/footer.php') ?>

<!-- Appel du script d'upload progressif -->
<script src="/View/js/multiUpload.js"></script>
<script src="/View/js/autoImport.js"></script>
<script src="/View/js/Check.js"></script>

</body>
</html>