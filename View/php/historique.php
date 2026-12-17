<?php
require_once __DIR__ . '/../../Representation/utils/status_utils.php';
require_once __DIR__ . '/../../Representation/logger.php';

// Default values for isolated inclusion
$filterDate = $filterDate ?? null;
$filterStatut = $filterStatut ?? '';
$page = $page ?? 1;
$totalPages = $totalPages ?? 1;
$absences = $absences ?? [];
$hasJustif = $hasJustif ?? [];
$unjustifiedCount = $unjustifiedCount ?? 0;
$pointsLost = $pointsLost ?? 0.0;

if (isset($pdo) && $pdo instanceof PDO) {
    logAction($pdo, 'Historique Eleve ', 'Visualisation de historique des absences de');
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Historique d'absence - Université Polytechnique</title>
    <link rel="stylesheet" href="/View/css/global.css" />
    <link rel="stylesheet" href="/View/css/histo.css" />
</head>
<body>

<?php include_once(__DIR__ . '/components/header.php') ?>

<main class="main-content">
    <h1 class="page-title">Historique d'absence</h1>


    <form method="get" class="controls" style="display:flex; gap:1rem; flex-wrap:wrap;" action="/historique">
        <div class="filter-control">
            <label for="date-filter">Date :</label>
            <input type="date" id="date-filter" name="filter_date"
                   value="<?= htmlspecialchars($filterDate ?? "") ?>">
        </div>

        <div class="filter-control">
            <label for="status-filter">Statut :</label>
            <select id="status-filter" name="filter_statut">
                <option value="">Tous</option>
                <option value="EN ATTENTE"  <?= (isset($filterStatut) && $filterStatut === "EN ATTENTE") ? "selected" : "" ?>>En attente</option>
                <option value="VALIDEE" <?= (isset($filterStatut) && $filterStatut === "VALIDEE") ? "selected" : "" ?>>Justifié</option>
                <option value="REFUSEE" <?= (isset($filterStatut) && $filterStatut === "REFUSEE") ? "selected" : "" ?>>Refusé</option>
            </select>
        </div>

        <!-- Reset filters and put the user on page 1 -->
        <input type="hidden" name="page" value="1">

        <div class="filter-control" style="align-self:flex-end;">
            <button type="submit" class="btn">Filtrer</button>
        </div>
        <div class="filter-control" style="align-self:flex-end;">
            <button type="button" class="btn btn-reset" style="margin-left:0.25rem;" data-reset-href="/historique" aria-label="Réinitialiser les filtres">Réinitialiser</button>
        </div>
    </form>

    <div class="table-container">
        <table class="absence-table">
            <thead>
            <tr>
                <th>Date Début</th>
                <th>Matière</th>
                <th>Statut</th>
                <th>Documents</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($absences)): ?>
                <tr><td colspan="4" style="text-align:center;">Aucune absence trouvée.</td></tr>
            <?php else: ?>
                <?php foreach ($absences as $absence): ?>
                    <?php
                    $absenceId = is_object($absence) ? ($absence->id ?? $absence->getId()) : ($absence['id_absence'] ?? null);
                    $has = isset($hasJustif) && is_array($hasJustif) && $absenceId !== null ? (!empty($hasJustif[(int)$absenceId]) ? true : false) : false;
                    ?>
                    <tr onclick="window.location.href='/depot?id=<?= htmlspecialchars($absenceId) ?>';" style="cursor:pointer;">
                        <td><?= date('d/m H:i', strtotime(is_object($absence) ? $absence->date_debut : $absence['date_debut'])) ?></td>
                        <td><?= htmlspecialchars(is_object($absence) ? $absence->matiere : ($absence['matiere'] ?? 'Non défini')) ?></td>
                        <?php
                        $rawStatut = is_object($absence) ? ($absence->statut ?? '') : ($absence['status'] ?? '');
                        $statutClass = strtoupper(str_replace(' ', '_', trim((string)$rawStatut)));
                        if ($statutClass === 'PENDING') $statutClass = 'EN_ATTENTE';
                        ?>
                        <td class="status <?= htmlspecialchars($statutClass) ?>"><?= htmlspecialchars(translateStatus($rawStatut)) ?></td>
                        <td>
                            <?php if ($has): ?>
                                <form method="POST" action="/details-justificatif" style="display:inline;" onclick="event.stopPropagation();">
                                    <input type="hidden" name="id_absence" value="<?= (int)$absenceId ?>">
                                    <button type="submit" class="btn">Voir justificatifs</button>
                                </form>
                            <?php else: ?>
                                <span style="color:#666;font-size:0.95rem;">Aucun</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="pagination">
        <?php if (isset($page) && $page > 1): ?>
            <a href="<?= buildPageUrl($page - 1, $filterDate, $filterStatut) ?>" class="pagination-btn">← Précédent</a>
        <?php endif; ?>

        <span class="pagination-info">Page <?= htmlspecialchars(isset($page) ? $page : 1) ?> / <?= htmlspecialchars(isset($totalPages) ? $totalPages : 1) ?></span>

        <?php if (isset($page) && isset($totalPages) && $page < $totalPages): ?>
            <a href="<?= buildPageUrl($page + 1, $filterDate, $filterStatut) ?>" class="pagination-btn">Suivant →</a>
        <?php endif; ?>
    </div>

</main>

<?php include_once(__DIR__ . '/components/footer.php') ?>

</body>