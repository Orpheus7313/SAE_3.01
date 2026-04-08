<?php
// View/php/eval_stats.php
// $countsByMatiere, $rattr, $start, $end, $evalCours, $selectMatiere disponibles
include_once __DIR__ . '/components/header.php';
?>
<link rel="stylesheet" href="<?= htmlspecialchars(asset('View/css/histo.css')) ?>">

<main class="main-content">
    <h1 class="page-title">Rattrapages</h1>

    <?php if (!empty($statsError)): ?>
        <p style="color:#b00020; font-weight:600; margin-bottom:1rem;"><?= htmlspecialchars($statsError) ?></p>
    <?php endif; ?>

    <form method="GET" class="controls" accept-charset="UTF-8" action="/rattrapages" style="display:flex; gap:1rem; flex-wrap:wrap;">
        <div class="filter-control">
            <label for="start">Début :</label>
            <input type="date" id="start" name="start" value="<?= htmlspecialchars($start ?? '') ?>">
        </div>

        <div class="filter-control">
            <label for="end">Fin :</label>
            <input type="date" id="end" name="end" value="<?= htmlspecialchars($end ?? '') ?>">
        </div>

        <input type="hidden" name="page" value="1">

        <div class="filter-control" style="align-self:flex-end;">
            <button type="submit" class="btn">Filtrer</button>
        </div>

        <div class="filter-control" style="align-self:flex-end;">
            <button type="button" class="btn btn-reset" style="margin-left:0.5rem;" onclick="window.location.href='/rattrapages';">Réinitialiser</button>
        </div>
    </form>

    <section style="margin-top:0;">
        <h2>Rattrapages</h2>
        <p>Total d'évaluations: <?= (int)($rattr['total_eval'] ?? 0) ?></p>
        <p>Évaluations avec au moins un absent (à rattraper): <?= (int)($rattr['eval_with_absents'] ?? 0) ?></p>
    </section>

    <div class="table-container">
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
                            <form method="GET" action="/rattrapages" style="display:inline; margin:0;" accept-charset="UTF-8">
                                <input type="hidden" name="start" value="<?= htmlspecialchars($start ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="end" value="<?= htmlspecialchars($end ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="matiere" value="<?= htmlspecialchars((string)$id_m, ENT_QUOTES, 'UTF-8') ?>">
                                <button type="submit" class="btn">Voir cours</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <?php if (!empty($evalCours)): ?>
        <section style="margin-top:0;">
            <h3>Cours évalués pour la matière sélectionnée</h3>
            <table class="absence-table">
                <thead><tr><th>Date début</th><th>Date fin</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($evalCours as $c): ?>
                    <tr>
                        <td><?= htmlspecialchars($c['date_debut']) ?></td>
                        <td><?= htmlspecialchars($c['date_fin']) ?></td>
                        <td>
                            <form method="GET" action="/absents" style="display:inline; margin:0;" accept-charset="UTF-8">
                                <input type="hidden" name="id_cours" value="<?= (int)$c['id_cours'] ?>">
                                <button type="submit" class="btn">Liste absents</button>
                            </form>                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    <?php endif; ?>
</main>



<footer class="footer">
    <div><a href="https://www.uphf.fr/contacts-uphf">Contacts</a></div>
    <div class="footer-copyright">Copyright © 2025 UPHF Maubeuge.</div>
</footer>

</body>
</html>

