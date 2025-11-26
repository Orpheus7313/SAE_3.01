<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historique d'absence - Université Polytechnique</title>
    <link rel="stylesheet" href="/View/css/global.css">
    <link rel="stylesheet" href="/View/css/histo.css">
    <script src="/View/js/activePage.js"></script>
</head>
<body>

<?php include_once(__DIR__ . '/components/header.php') ?>

<main class="main-content">
    <h1 class="page-title">Historique de décisions</h1>

    <div class="controls">
<!--        Filtre avec les dates -->
        <form method="GET" class="filters-form" style="display:flex; gap:1rem; flex-wrap:wrap;">
            <div class="filter-control" id="date-filter-container">
                <label for="date-filter">Date :</label>
                <input type="date" id="date-filter" name="filter_date" value="<?= htmlspecialchars($filterDate ?? '') ?>">
            </div>
<!--Filtres des status d'absences-->
            <div class="filter-control" id="status-filter-container">
                <label for="status-filter">Statut :</label>
                <select id="status-filter" name="filter_statut">
                    <option value="">Tous</option>
                    <option value="VALIDATE"  <?= $filterStatut === "VALIDATE" ? "selected" : "" ?>>Justifié</option>
                    <option value="DECLINED"  <?= $filterStatut === "DECLINED" ? "selected" : "" ?>>Refusé</option>
                    <option value="RETURNED" <?= $filterStatut === "RETURNED" ? "selected" : "" ?>>À revoir</option>
                </select>
            </div>
            <input type="hidden" name="page" value="1">
<!--Filtre des étudiants     -->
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
<!--Reset des filtres utilisés -->
            <div class="filter-control" style="align-self:end;">
                <button type="submit" class="btn">Filtrer</button></div>
            <div class="filter-control" style="align-self:end;">
                <a href="<?= htmlspecialchars(basename($_SERVER['PHP_SELF'])) ?>" class="btn" style="margin-left:0.5rem; display:inline-block; text-decoration:none; padding:0.5rem 0.75rem; border-radius:4px; border:1px solid #d4d4d4; background:#fff;">Réinitialiser</a>
            </div>
        </form>
    </div>

    <div class="table-container">
        <table class="absence-table">
            <thead>
            <tr>
                <th>Étudiant</th>
                <th>Date début</th>
                <th>Motif</th>
                <th>Justificatif</th>
                <th>Statut</th>
                <th>Contrôle</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($absences)): ?>
                <tr>
                    <td colspan="4" style="text-align:center; padding:1rem;">Aucune absence trouvée.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($absences as $absence): ?>
                    <?php
                    $justificatif = $justificatifData->getJustificatifsByAbsence($absence->id);
                    $motif = !empty($justificatif) ? $justificatif[0]->getMotif() : '-';
                    $student = $userData->getUserById($absence->etudiantId);
                    $nomComplet = $student ? $student->getPrenom() . ' ' . $student->getNom() : 'Étudiant inconnu';
                    ?>
                    <tr>
                        <td><?=htmlspecialchars($nomComplet) ?></td>
                        <td><?= $absence->date_debut ? date('d/m/Y', strtotime($absence->date_debut)) : 'Non spécifié' ?></td>
                        <td><?= htmlspecialchars($motif) ?></td>
                        <td>
                            <a class="btn" href="../../Representation/Details.php?id=<?= urlencode($absence->id) ?>">Voir justificatifs</a>
                        </td>
                        <td class="status <?= htmlspecialchars($absence->statut) ?>">
                            <?= htmlspecialchars($absence->statut) ?>
                            <?php
                            $controle = ($absence->est_controle ?? false) ? 'Oui' : 'Non';
                            ?>
                        <td class="controle <?= $controle ?>">
                            <?= $controle ?>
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
