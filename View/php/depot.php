<?php require_once __DIR__ . '/../../Representation/utils/verify_connexion.php';
// Récupération des anciennes valeurs (après erreur) si présentes
$oldInput = $_SESSION['old_input'] ?? null;
if ($oldInput) {
    // on ne supprime pas encore la session ici ; on la laissera se vider après affichage
}
?>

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
            <input type="datetime-local" id="start-date" name="start-date" class="form-input" required value="<?= isset($oldInput['start-date']) ? htmlspecialchars($oldInput['start-date'], ENT_QUOTES, 'UTF-8') : '' ?>">
        </div>

        <div class="datetime-input">
            <label for="end-date" class="form-label">Date et heure de fin du justificatif :</label>
            <input type="datetime-local" id="end-date" name="end-date" class="form-input" required value="<?= isset($oldInput['end-date']) ? htmlspecialchars($oldInput['end-date'], ENT_QUOTES, 'UTF-8') : '' ?>">
        </div>

        <div class="form-group">
            <label for="motif" class="form-label">Motif :</label>
            <select id="motif" name="motif" class="form-select" required>
                <option value="">Sélectionner un motif...</option>
                <option value="raison-medical" <?= (isset($oldInput['motif']) && $oldInput['motif'] === 'raison-medical') ? 'selected' : '' ?>>Raison médicale</option>
                <option value="probleme-transport" <?= (isset($oldInput['motif']) && $oldInput['motif'] === 'probleme-transport') ? 'selected' : '' ?>>Problème de transport</option>
                <option value="convocation-permis" <?= (isset($oldInput['motif']) && $oldInput['motif'] === 'convocation-permis') ? 'selected' : '' ?>>Convocation au permis</option>
                <option value="probleme-personnel" <?= (isset($oldInput['motif']) && $oldInput['motif'] === 'probleme-personnel') ? 'selected' : '' ?>>Problème personnel</option>
                <option value="autre" <?= (isset($oldInput['motif']) && $oldInput['motif'] === 'autre') ? 'selected' : '' ?>>Autre</option>
            </select>
        </div>

        <div class="form-group">
            <label for="commentaire" class="form-label">Commentaire :</label>
            <textarea id="commentaire" name="commentaire" class="form-textarea"
                      placeholder="Veuillez préciser les détails de votre absence..."><?= isset($oldInput['commentaire']) ? htmlspecialchars($oldInput['commentaire'], ENT_QUOTES, 'UTF-8') : '' ?></textarea>
        </div>

        <div class="file-upload-section">
            <input type="file" id="file-upload" name="file-upload[]" style="display: none;" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" multiple>
            <!-- Remplacé le label par un bouton qui déclenche le selecteur via JS -->
            <button type="button" class="file-upload-btn">Ajouter une pièce jointe</button>
            <span class="file-hint">Formats acceptés : pdf, jpg, jpeg, png, doc, docx — Taille max : 5 MB</span>
            <div class="uploaded-files" id="uploaded-files">
                <?php
                // Si on a des noms de fichiers précédemment sélectionnés, on les affiche
                if (isset($oldInput['file_names']) && is_array($oldInput['file_names']) && count($oldInput['file_names']) > 0) {
                    echo '<ul>';
                    foreach ($oldInput['file_names'] as $fn) {
                        echo '<li>' . htmlspecialchars($fn, ENT_QUOTES, 'UTF-8') . ' <button type="button" class="remove-file-btn" onclick="removeName(this)">Supprimer</button></li>';
                    }
                    echo '</ul>';
                    // on ne supprime pas immédiatement old_input ici ; laisser le serveur le nettoyer après succès
                }
                ?>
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
<script src="/View/js/multiUpload.js"></script>
<script src="/View/js/autoImport.js"></script>
<script src="/View/js/Check.js"></script>

<script>
// Permet de supprimer un nom de fichier affiché (côté client)
function removeName(btn) {
    var li = btn.parentNode;
    li.parentNode.removeChild(li);
}

// Après affichage, on peut nettoyer la session côté serveur via une requête asynchrone si nécessaire.
</script>

</body>
</html>

<?php
// Nettoie l'ancien input une fois affiché pour éviter réaffichage indésirable
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (isset($_SESSION['old_input'])) {
    unset($_SESSION['old_input']);
}
?>
