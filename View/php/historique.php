<?php
require_once __DIR__ . '/../../Representation/utils/status_utils.php';

// Default values for isolated inclusion
$filterDate = $filterDate ?? null;
$filterStatut = $filterStatut ?? '';
$page = $page ?? 1;
$totalPages = $totalPages ?? 1;
$absences = $absences ?? [];
$hasJustif = $hasJustif ?? [];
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

    <form method="get" class="controls" style="display:flex; gap:1rem; flex-wrap:wrap;">
        <div class="filter-control">
            <label for="date-filter">Date :</label>
            <input type="date" id="date-filter" name="filter_date"
                   value="<?= htmlspecialchars($filterDate ?? "") ?>">
        </div>

        <div class="filter-control">
            <label for="status-filter">Statut :</label>
            <select id="status-filter" name="filter_statut">
                <option value="">Tous</option>
                <option value="PENDING"  <?= (isset($filterStatut) && $filterStatut === "PENDING") ? "selected" : "" ?>>En attente</option>
                <option value="VALIDATE" <?= (isset($filterStatut) && $filterStatut === "VALIDATE") ? "selected" : "" ?>>Justifié</option>
                <option value="DECLINED" <?= (isset($filterStatut) && $filterStatut === "DECLINED") ? "selected" : "" ?>>Refusé</option>
            </select>
        </div>

        <!-- Reset filters and put the user on page 1 -->
        <input type="hidden" name="page" value="1">

        <div class="filter-control" style="align-self:flex-end;">
            <button type="submit" class="btn">Filtrer</button>
        </div>
        <div class="filter-control" style="align-self:flex-end;">
            <a href="<?= basename($_SERVER['PHP_SELF']) ?>" class="btn"
               style="background:white; border:1px solid #ccc; text-decoration:none;">
                Réinitialiser
            </a>
        </div>
    </form>

    <div class="table-container">
        <table class="absence-table">
            <thead>
            <tr>
                <th>Date Début</th>
                <th>Matière</th>
                <th>Statut</th>
                <th>Justificatif</th>
                <th>Contrôle</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($absences)): ?>
                <tr><td colspan="5" style="text-align:center;">Aucune absence trouvée.</td></tr>
            <?php else: ?>
                <?php foreach ($absences as $absence): ?>
                    <?php
                    $absenceId = is_object($absence) ? ($absence->id ?? $absence->getId()) : ($absence['id_absence'] ?? null);
                    $has = isset($hasJustif) && is_array($hasJustif) && $absenceId !== null ? (!empty($hasJustif[(int)$absenceId]) ? true : false) : false;
                    ?>
                    <tr onclick="window.location.href='../../Representation/depot.php?id=<?= htmlspecialchars($absenceId) ?>';" style="cursor:pointer;">
                        <td><?= date('d/m H:i', strtotime(is_object($absence) ? $absence->date_debut : $absence['date_debut'])) ?></td>
                        <td><?= htmlspecialchars(is_object($absence) ? $absence->matiere : ($absence['matiere'] ?? 'Non défini')) ?></td>
                        <td><?= htmlspecialchars(translateStatus(is_object($absence) ? $absence->statut : ($absence['status'] ?? ''))) ?></td>
                        <td>
                            <?php if ($has): ?>
                                <a class="btn" href="../../Representation/Details.php?id=<?= urlencode($absenceId) ?>"
                                   onclick="event.stopPropagation();">Voir justificatifs</a>
                            <?php else: ?>
                                <span style="color:#666;font-size:0.95rem;">Aucun</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <tr>
                    <?php $statusStr = (string)($absence['status'] ?? ''); ?>
                    <td class="status <?= htmlspecialchars($statusStr, ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars(translateStatus($statusStr), ENT_QUOTES, 'UTF-8') ?: 'Non' ?>
                    </td>
                    <?php $controle = (!empty($absence['est_controle'])) ? 'Oui' : 'Non'; ?>
                    <td class="controle <?= htmlspecialchars($controle, ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars($controle, ENT_QUOTES, 'UTF-8') ?>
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
</html>