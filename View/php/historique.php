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
            <input type="date" id="date-filter" name="date"
                   value="<?= htmlspecialchars($filterDate ?? "") ?>">
        </div>

        <div class="filter-control">
            <label for="status-filter">Statut</label>
            <select id="status-filter" name="statut">
                <option value="">Tous</option>
                <option value="PENDING"  <?= $filterStatut === "PENDING" ? "selected" : "" ?>>En attente</option>
                <option value="VALIDATE" <?= $filterStatut === "VALIDATE" ? "selected" : "" ?>>Justifié</option>
                <option value="DECLINED" <?= $filterStatut === "DECLINED" ? "selected" : "" ?>>Refusé</option>
            </select>
        </div>

        <!-- Réinitialiser page à 1 si on applique un filtre -->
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
                <th>Documents</th>
                <th>Evaluation ?</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($absences)): ?>
                <tr><td colspan="5" style="text-align:center;">Aucune absence trouvée.</td></tr>
            <?php else: ?>
                <?php foreach ($absences as $absence): ?>
                    <tr onclick="window.location.href='../../Representation/depot.php?id=<?= htmlspecialchars($absence->id) ?>';" style="cursor:pointer;">
                        <td><?= date('d/m H:i', strtotime($absence->date_debut)) ?></td>
                        <td><?= htmlspecialchars($absence->matiere ?? 'Non défini') ?></td>
                        <td><?= htmlspecialchars($absence->statut) ?></td>
                        <td>
                            <a class="btn" href="../../Representation/Details.php?id=<?= urlencode($absence->id) ?>"
                               onclick="event.stopPropagation();">Voir justificatifs</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="pagination">
        <?php if ($page > 1): ?>
            <a href="<?= buildPageUrl($page - 1, $filterStatut, $filterDate) ?>" class="pagination-btn">← Précédent</a>
        <?php endif; ?>

        <span class="pagination-info">
            Page <?= $page ?> / <?= $totalPages ?>
        </span>

        <?php if ($page < $totalPages): ?>
            <a href="<?= buildPageUrl($page + 1, $filterStatut, $filterDate) ?>" class="pagination-btn">Suivant →</a>
        <?php endif; ?>
    </div>

</main>

<?php include_once(__DIR__ . '/components/footer.php') ?>

</body>
</html>
