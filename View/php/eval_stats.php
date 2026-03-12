
<?php
// View/php/eval_stats.php
// $countsByMatiere, $rattr, $start, $end, $evalCours, $selectMatiere disponibles

// Charger des CSS additionnelles nécessaires pour le rendu (filtre / tableau)
$extra_css = ['/View/css/histo.css'];
require_once __DIR__ . '/components/header.php';
?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rattrapages</title>

    <!-- CSS -->
    <link rel="stylesheet" href="<?= htmlspecialchars(asset('View/css/global.css')) ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(asset('View/css/histo.css')) ?>">

</head>

<main class="main-content">
    <h1 class="page-title">Rattrapages</h1>

    <div class="controls">
        <form method="GET" class="filters-form" style="display:flex; gap:1rem; flex-wrap:wrap;" accept-charset="UTF-8">
            <div class="filter-control">
                <label for="start">Début :</label>
                <input type="date" id="start" name="start" value="<?= htmlspecialchars($start ?? '') ?>">
            </div>

            <div class="filter-control">
                <label for="end">Fin :</label>
                <input type="date" id="end" name="end" value="<?= htmlspecialchars($end ?? '') ?>">
            </div>

            <input type="hidden" name="page" value="1">

            <div class="filter-control" style="align-self:end;">
                <button type="submit" class="btn">Filtrer</button>
            </div>

            <div class="filter-control" style="align-self:end;">
                <a href="/rep/EvalStats" class="btn" style="margin-left:0.5rem;">Réinitialiser</a>
            </div>
        </form>
    </div>

    <div class="table-container">
        <section>
            <?php if (empty($countsByMatiere)): ?>
                <p>Aucune évaluation trouvée pour la période sélectionnée.</p>
            <?php else: ?>
                <table class="absence-table">
                    <thead><tr><th>Matière</th><th>Nombre d'évaluations</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($countsByMatiere as $id_m => $data): ?>
                        <tr>
                            <td><?= htmlspecialchars($data['matiere']) ?></td>
                            <td><?= (int)$data['count'] ?></td>
                            <td>
                                <a href="/rep/EvalStats?start=<?= urlencode($start ?? '') ?>&end=<?= urlencode($end ?? '') ?>&matiere=<?= $id_m ?>" class="btn">Voir cours</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>

        <section>
            <h2>Rattrapages</h2>
            <p>Total d'évaluations: <?= (int)($rattr['total_eval'] ?? 0) ?></p>
            <p>Évaluations avec au moins un absent (à rattraper): <?= (int)($rattr['eval_with_absents'] ?? 0) ?></p>
        </section>

        <?php if (!empty($evalCours)): ?>
            <section>
                <h3>Cours évalués pour la matière sélectionnée</h3>
                <table class="absence-table">
                    <thead><tr><th>Date début</th><th>Date fin</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($evalCours as $c): ?>
                        <tr>
                            <td><?= htmlspecialchars($c['date_debut']) ?></td>
                            <td><?= htmlspecialchars($c['date_fin']) ?></td>
                            <td>
                                <a href="/rep/EvalStudents?id_cours=<?= (int)$c['id_cours'] ?>" class="btn btn-primary">Liste absents</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </section>
        <?php endif; ?>

    </div>
</main>


<?php include_once(__DIR__ . '/components/footer.php') ?>
