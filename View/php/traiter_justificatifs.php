<?php
require_once __DIR__ . '/../../Representation/utils/status_utils.php';
require_once __DIR__ . '/../../Representation/logger.php';
require_once __DIR__ . '/../../Representation/utils/token.php';

// La vue reçoit normalement $pdo depuis le contrôleur. Sécurisation pour l'analyse statique.
$pdo = $pdo ?? null;
if ($pdo) {
    logAction($pdo, 'Traitement justificatifs',"Visualisation du justificatif");
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Justificatif à traiter - Université Polytechnique</title>
    <link rel="stylesheet" href="/View/css/global.css">
    <link rel="stylesheet" href="/View/css/histo.css">
    <script src="/View/js/activePage.js"></script>
</head>
<body>

<?php
// Default valours that make it unnable to warn the person if incluse alone
// Valeurs par défaut pour éviter warnings si la vue est incluse seule
$filterStatut = $filterStatut ?? '';
$showStatusFilter = $showStatusFilter ?? true;
$allStudents = $allStudents ?? [];
$filterStudent = $filterStudent ?? '';
$page = $page ?? 1;
$totalPages = $totalPages ?? 1;
$filterDate = $filterDate ?? null;
$hasJustif = $hasJustif ?? [];
$absences = $absences ?? [];
?>

<?php include_once(__DIR__ . '/components/header.php') ?>

<main class="main-content">
    <h1 class="page-title">Justificatif à traiter</h1>

    <div class="controls">
        <!--        Filter with dates -->
        <form method="GET" class="filters-form" style="display:flex; gap:1rem; flex-wrap:wrap;" accept-charset="UTF-8">
            <div class="filter-control" id="date-filter-container">
                <label for="date-filter">Date :</label>
                <input type="date" id="date-filter" name="filter_date" value="<?= htmlspecialchars($filterDate ?? '') ?>">
            </div>
            <!--Filter each absence status (only show if controller allows it) -->
            <?php if ($showStatusFilter): ?>
            <div class="filter-control" id="status-filter-container">
                <label for="status-filter">Statut :</label>
                <select id="status-filter" name="filter_statut">
                    <option value="">Tous</option>
                    <option value="VALIDEE"  <?= $filterStatut === "VALIDEE" ? "selected" : "" ?>>Justifié</option>
                    <option value="REFUSEE"  <?= $filterStatut === "REFUSEE" ? "selected" : "" ?>>Refusé</option>
                    <option value="RETOURNEE" <?= $filterStatut === "RETOURNEE" ? "selected" : "" ?>>À revoir</option>
                </select>
            </div>
            <?php endif; ?>
            <input type="hidden" name="page" value="1">
            <!--Filter for each students in database -->
            <div class="filter-control" id="student-filter-container">
                <label for="student-filter">Étudiant :</label>
                <select id="student-filter" name="filter_student">
                    <option value="">Tous</option>
                    <?php foreach ($allStudents as $student): ?>
                        <option value="<?= $student->id ?>"
                                <?= $filterStudent === (int)$student->id ? "selected" : "" ?>>
                            <?= htmlspecialchars($student->prenom . ' ' . $student->nom) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <!--Reset all filters -->
            <div class="filter-control" style="align-self:end;">
                <button type="submit" class="btn">Filtrer</button></div>
            <div class="filter-control" style="align-self:end;">
                <a href="<?="traiter-justificatifs"?>"
                   class="btn"
                   style="margin-left:0.5rem; display:inline-block; text-decoration:none; padding:0.5rem 0.75rem; border-radius:4px; border:1px solid #d4d4d4; background:#fff;">Réinitialiser</a>
            </div>
        </form>
    </div>

    <div class="table-container">
        <table class="absence-table">
            <thead>
            <tr>
                <th>Étudiant</th>
                <th>Date début/fin</th>
                <th>Motif</th>
                <th>Justificatif</th>
                <th>Statut</th>
                <!-- colonne Actions supprimée -->
            </tr>
            </thead>
            <tbody>
            <?php if (empty($absences)): ?>
                <tr>
                    <td colspan="5" style="text-align:center; padding:1rem;">Aucun justificatif trouvé.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($absences as $justif): ?>
                    <?php
                    $jid = (int)($justif['jid_for_details'] ?? $justif['id_justificatif'] ?? 0);

                    $prenom = isset($justif['prenom']) ? (string)$justif['prenom'] : '';
                    $nom = isset($justif['nom']) ? (string)$justif['nom'] : '';
                    $nomComplet = trim($prenom . ' ' . $nom);
                    if ($nomComplet === '') $nomComplet = 'Étudiant inconnu';

                    $start = $justif['date_debut'] ?? null;
                    $end = $justif['date_fin'] ?? null;
                    if (!empty($start)) {
                        $formattedStart = date('d/m/Y H:i', strtotime($start));
                        $formattedEnd = !empty($end) ? date('d/m/Y H:i', strtotime($end)) : $formattedStart;
                        $dateDisplay = $formattedStart . ' — ' . $formattedEnd;
                    } else {
                        $dateDisplay = 'Non spécifié';
                    }

                    $motif = $justif['motif'] ?? 'Non spécifié';
                    $etat = strtoupper((string)($justif['etat'] ?? 'EN ATTENTE'));
                    $nbFichiers = (int)($justif['nb_fichiers'] ?? 0);
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($nomComplet, ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($dateDisplay, ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string)$motif, ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <form method="GET" action="/details-justificatif" style="display:inline; margin:0;" accept-charset="UTF-8">
                                <input type="hidden" name="token" value="<?= htmlspecialchars(generate_justif_token((int)$jid, 'details', 1800), ENT_QUOTES, 'UTF-8') ?>">
                                <button type="submit" class="btn">Voir justificatif</button>
                            </form>
                        </td>
                        <td class="status <?= htmlspecialchars($etat, ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars(translateStatus($etat), ENT_QUOTES, 'UTF-8') ?: 'Non' ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="pagination" style="margin-top:1rem;">
        <?php if ($page > 1): ?>
            <a href="<?= buildPageUrl($page - 1, $filterDate, $filterStatut, $filterStudent) ?>" class="pagination-btn">← Précédent</a>
        <?php endif; ?>

        <span class="pagination-info">Page <?= $page ?> / <?= $totalPages ?></span>

        <?php if ($page < $totalPages): ?>
            <a href="<?= buildPageUrl($page + 1, $filterDate, $filterStatut, $filterStudent) ?>" class="pagination-btn">Suivant →</a>
        <?php endif; ?>
    </div>

</main>

<?php include_once(__DIR__ . '/components/footer.php') ?>

</body>
</html>
