<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!function_exists('asset')) {
    function asset(string $path): string {
        $base = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
        return $base . '?asset=' . urlencode(ltrim($path, '/'));
    }
}

require_once __DIR__ . '/../../Representation/utils/verify_connexion.php';
require_once __DIR__ . '/../../Representation/logger.php';
require_once __DIR__ . '/../../Model/Bdd.php';

$pdo = null;
try {
    $bdd = Bdd::getInstance();
    $pdo = $bdd->getConnection();
} catch (Throwable $e) {
    $pdo = null;
}

$oldInput = $_SESSION['old_input'] ?? null;

if ($pdo instanceof PDO) {
    logAction($pdo, 'Depot de justificatifs', 'Affichage du formulaire de dépôt');
}
?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <title>Dépôt justificatif</title>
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
                    <option value="raison-medical" <?= isset($oldInput['motif']) && $oldInput['motif'] === 'raison-medical' ? 'selected' : '' ?>>Raison médicale</option>
                    <option value="probleme-transport" <?= isset($oldInput['motif']) && $oldInput['motif'] === 'probleme-transport' ? 'selected' : '' ?>>Problème de transport</option>
                    <option value="convocation-permis" <?= isset($oldInput['motif']) && $oldInput['motif'] === 'convocation-permis' ? 'selected' : '' ?>>Convocation au permis</option>
                    <option value="probleme-personnel" <?= isset($oldInput['motif']) && $oldInput['motif'] === 'probleme-personnel' ? 'selected' : '' ?>>Problème personnel</option>
                    <option value="autre" <?= isset($oldInput['motif']) && $oldInput['motif'] === 'autre' ? 'selected' : '' ?>>Autre</option>
                </select>
            </div>

            <div class="form-group">
                <label for="commentaire" class="form-label">Commentaire :</label>
                <textarea id="commentaire" name="commentaire" class="form-textarea" placeholder="Veuillez préciser les détails de votre absence..."><?= isset($oldInput['commentaire']) ? htmlspecialchars($oldInput['commentaire'], ENT_QUOTES, 'UTF-8') : '' ?></textarea>
            </div>

            <div class="file-upload-section">
                <input type="file" id="file-upload" name="file-upload[]" style="display:none;" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" multiple>
                <button type="button" class="file-upload-btn">Ajouter une pièce jointe</button>
                <span class="file-hint">Formats acceptés : pdf, jpg, jpeg, png, doc, docx — Taille max : 5 MB</span>
                <div class="uploaded-files" id="uploaded-files">
                    <?php
                    if (!empty($oldInput['file_names']) && is_array($oldInput['file_names'])) {
                        echo '<ul>';
                        foreach ($oldInput['file_names'] as $fn) {
                            echo '<li>' . htmlspecialchars($fn, ENT_QUOTES, 'UTF-8') . ' <button type="button" class="remove-file-btn" onclick="removeName(this)">Supprimer</button></li>';
                        }
                        echo '</ul>';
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

    <script src="<?= htmlspecialchars(asset('View/js/multiUpload.js')) ?>"></script>
    <script src="<?= htmlspecialchars(asset('View/js/autoImport.js')) ?>"></script>
    <script src="<?= htmlspecialchars(asset('View/js/Check.js')) ?>"></script>

    <script>
        function removeName(btn) {
            var li = btn.parentNode;
            if (li && li.parentNode) {
                li.parentNode.removeChild(li);
            }
        }
    </script>

    </body>
    </html>

<?php
unset($_SESSION['old_input']);
