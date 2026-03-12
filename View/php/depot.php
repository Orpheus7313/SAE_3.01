<?php
require_once __DIR__ . '/../../Representation/utils/verify_connexion.php';
require_once __DIR__ . '/../../Representation/logger.php';
require_once __DIR__ . '/../../Model/Bdd.php';

// Obtenir une connexion PDO pour le log (si possible)
$pdo = null;
try {
    $bdd = Bdd::getInstance();
    $pdo = $bdd->getConnection();
} catch (Throwable $e) {
    $pdo = null;
}

// Retrieving previous values ​​(after error) if present
$oldInput = $_SESSION['old_input'] ?? null;

// logger seulement si on a une connexion
if ($pdo instanceof PDO) {
    logAction($pdo, 'Depot de justificatifs', 'Affichage du formulaire de dépôt');
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <link rel="stylesheet" href="<?= htmlspecialchars(asset('View/css/depotForm.css')) ?>">
</head>
<body>
<?php include_once(__DIR__ . '/components/header.php') ?>
<script src="<?= htmlspecialchars(asset('View/js/activePage.js')) ?>"></script>
<script src="<?= htmlspecialchars(asset('View/js/Check.js')) ?>"></script>

<main class="main-content">
    <h1 class="page-title">Justificatif d'absence</h1>

    <?php $base = $_SERVER['SCRIPT_NAME'] ?? '/index.php'; ?>
    <form id="absence-form" enctype="multipart/form-data" method="post" action="<?= htmlspecialchars($base . '?route=rep/upload_justificatif.php') ?>" accept-charset="UTF-8">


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
                <option value="raison-medical" <?= htmlspecialchars(isset($oldInput['motif']) && $oldInput['motif'] === 'raison-medical') ? 'selected' : ''?>>Raison médicale</option>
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
            <!-- Replaced the label with a button that triggers the selector via JS -->
            <button type="button" class="file-upload-btn">Ajouter une pièce jointe</button>
            <span class="file-hint">Formats acceptés : pdf, jpg, jpeg, png, doc, docx — Taille max : 5 MB</span>
            <div class="uploaded-files" id="uploaded-files">
                <?php
                // If we have previously selected filenames, we display them
                if (isset($oldInput['file_names']) && is_array($oldInput['file_names']) && count($oldInput['file_names']) > 0) {
                    echo '<ul>';
                    foreach ($oldInput['file_names'] as $fn) {
                        echo '<li>' . htmlspecialchars($fn, ENT_QUOTES, 'UTF-8') . ' <button type="button" class="remove-file-btn" onclick="removeName(this)">Supprimer</button></li>';
                    }
                    echo '</ul>';
                    // Make the server clean up old_input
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
<script src="<?= htmlspecialchars(asset('View/js/multiUpload.js')) ?>"></script>
<script src="<?= htmlspecialchars(asset('View/js/autoImport.js')) ?>"></script>
<script src="<?= htmlspecialchars(asset('View/js/Check.js')) ?>"></script>

<script>
// Allows you to remove a displayed filename (client-side)
function removeName(btn) {
    var li = btn.parentNode;
    li.parentNode.removeChild(li);
}

// After display, the session can be cleaned up on the server side via an asynchronous request if necessary
</script>

</body>
</html>

<?php
// Clears the old input once it has been displayed to prevent unwanted re-display.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (isset($_SESSION['old_input'])) {
    unset($_SESSION['old_input']);
}
?>
