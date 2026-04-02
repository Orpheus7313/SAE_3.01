<?php
declare(strict_types=1);
require_once __DIR__ . '/../../Representation/logger.php';
require_once __DIR__ . '/../../Model/Bdd.php';

if (!function_exists('asset')) {
    function asset(string $path): string {
        $base = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
        return $base . '?asset=' . urlencode(ltrim($path, '/'));
    }
}

$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

$oldInput = $_SESSION['old_input'] ?? null;
unset($_SESSION['old_input']);

// FIX #12 — Génération du token CSRF s'il est absent
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

logAction($pdo, 'Depot de justificatifs', 'Affichage du formulaire de dépôt');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Dépôt justificatif</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(asset('View/css/depotForm.css')) ?>">
</head>
<body>

<?php require_once __DIR__ . '/components/header.php'; ?>

<main class="main-content">
    <h1 class="page-title">Justificatif d'absence</h1>

    <?php
    $actionUrl = '/upload-justificatif';
    ?>

    <form id="absence-form"
          enctype="multipart/form-data"
          method="post"
          action="<?= htmlspecialchars($actionUrl) ?>"
          accept-charset="UTF-8">

        <input type="hidden"
               name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

        <div class="datetime-input">
            <label for="start-date" class="form-label">Date et heure de début :</label>
            <input type="datetime-local"
                   id="start-date"
                   name="start-date"
                   class="form-input"
                   required
                   value="<?= isset($oldInput['start-date']) ? htmlspecialchars($oldInput['start-date'], ENT_QUOTES, 'UTF-8') : '' ?>">
        </div>

        <div class="datetime-input">
            <label for="end-date" class="form-label">Date et heure de fin :</label>
            <input type="datetime-local"
                   id="end-date"
                   name="end-date"
                   class="form-input"
                   required
                   value="<?= isset($oldInput['end-date']) ? htmlspecialchars($oldInput['end-date'], ENT_QUOTES, 'UTF-8') : '' ?>">
        </div>

        <div class="form-group">
            <label for="motif" class="form-label">Motif :</label>
            <select id="motif" name="motif" class="form-select" required>
                <option value="">Sélectionner un motif...</option>
                <?php
                $motifs = [
                        'raison-medical'     => 'Raison médicale',
                        'probleme-transport' => 'Problème de transport',
                        'convocation-permis' => 'Convocation au permis',
                        'probleme-personnel' => 'Problème personnel',
                        'autre'              => 'Autre',
                ];
                foreach ($motifs as $value => $label):
                    $selected = isset($oldInput['motif']) && $oldInput['motif'] === $value ? 'selected' : '';
                    ?>
                    <option value="<?= htmlspecialchars($value) ?>" <?= $selected ?>>
                        <?= htmlspecialchars($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="commentaire" class="form-label">Commentaire :</label>
            <textarea id="commentaire"
                      name="commentaire"
                      class="form-textarea"
                      placeholder="Veuillez préciser les détails de votre absence..."><?= isset($oldInput['commentaire']) ? htmlspecialchars($oldInput['commentaire'], ENT_QUOTES, 'UTF-8') : '' ?></textarea>
        </div>

        <div class="file-upload-section">
            <input type="file"
                   id="file-upload"
                   name="file-upload[]"
                   style="display:none;"
                   accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                   multiple>
            <button type="button" class="file-upload-btn">Ajouter une pièce jointe</button>
            <span class="file-hint">Formats acceptés : pdf, jpg, jpeg, png, doc, docx — Taille max : 2 Mo</span>
            <div class="uploaded-files" id="uploaded-files">
                <?php if (!empty($oldInput['file_names']) && is_array($oldInput['file_names'])): ?>
                    <ul>
                        <?php foreach ($oldInput['file_names'] as $fn): ?>
                            <li>
                                <?= htmlspecialchars($fn, ENT_QUOTES, 'UTF-8') ?>
                                <!-- FIX #13 — bouton informatif uniquement (liste de la tentative précédente) -->
                                <button type="button" class="remove-file-btn" onclick="removeName(this)">Supprimer</button>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Envoyer</button>
            <button type="button" class="btn btn-secondary" onclick="resetForm()">Annuler</button>
        </div>
    </form>
</main>

<?php require_once __DIR__ . '/components/footer.php'; ?>

<script src="<?= htmlspecialchars(asset('View/js/activePage.js')) ?>" defer></script>
<script src="<?= htmlspecialchars(asset('View/js/multiUpload.js')) ?>" defer></script>
<script src="<?= htmlspecialchars(asset('View/js/autoImport.js')) ?>" defer></script>
<script src="<?= htmlspecialchars(asset('View/js/Check.js')) ?>" defer></script>

<script>
    // Supprime l'affichage de l'ancien nom (liste informative de la tentative précédente uniquement)
    function removeName(btn) {
        const li = btn.parentNode;
        if (li?.parentNode) li.parentNode.removeChild(li);
    }
</script>

</body>
</html>