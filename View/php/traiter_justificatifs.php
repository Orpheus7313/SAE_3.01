<?php
// valeurs par défaut pour inclusion isolée
$allStudents = $allStudents ?? [];
$filterStudent = $filterStudent ?? '';
$filterDate = $filterDate ?? null;
$page = $page ?? 1;
$totalPages = $totalPages ?? 1;
$absences = $absences ?? [];
$hasJustif = $hasJustif ?? [];
// objets repli si non fournis
$justificatifData = $justificatifData ?? null;
$userData = $userData ?? null;

require_once __DIR__ . '/../../Representation/utils/status_utils.php';

?>

<head>
    <link rel="stylesheet" href="/View/css/histo.css">
</head>
<body>
<script src="/View/js/activePage.js"></script>

<?php include_once(__DIR__ . '/components/header.php') ?>

<main class="main-content">
    <h1 class="page-title">Traitement des justificatifs en attente</h1>

    <div class="controls">
        <!-- Formulaire unique GET (pas de JS) -->
        <form method="GET" class="filters-form" style="display:flex; gap:1rem; flex-wrap:wrap;">
            <div class="filter-control" id="date-filter-container">
                <label for="date-filter">Date :</label>
                <input type="date" id="date-filter" name="filter_date"
                       value="<?= htmlspecialchars($filterDate ?? '') ?>">
            </div>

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

            <!-- Remettre la pagination à 1 quand on filtre -->
            <input type="hidden" name="page" value="1">

            <div class="filter-control" style="align-self:end;">
                <button type="submit" class="btn">Filtrer</button>
                <a href="<?= htmlspecialchars(basename($_SERVER['PHP_SELF'])) ?>" class="btn"
                   style="margin-left:0.5rem; display:inline-block; text-decoration:none; padding:0.5rem 0.75rem; border-radius:4px; border:1px solid #d4d4d4; background:#fff;">Réinitialiser</a>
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
                    $base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
                    $justificatif = [];
                    if ($justificatifData !== null) {
                        try {
                            $justificatif = $justificatifData->getJustificatifsByAbsence($absence->id);
                        } catch (\Throwable $e) {
                            $justificatif = [];
                        }
                    }
                    $motif = !empty($justificatif) ? $justificatif[0]->getMotif() : '-';
                    $student = null;
                    if ($userData !== null) {
                        try {
                            $student = $userData->getUserById($absence->etudiantId);
                        } catch (\Throwable $e) {
                            $student = null;
                        }
                    }
                    $nomComplet = $student ? $student->getPrenom() . ' ' . $student->getNom() : 'Étudiant inconnu';
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($nomComplet) ?></td>
                        <td><?= $absence->date_debut ? date('d/m/Y', strtotime($absence->date_debut)) : 'Non spécifié' ?></td>
                        <td><?= htmlspecialchars($motif) ?></td>
                        <td>
                            <a class="btn" href="/Representation/Details.php?id=<?= urlencode($absence->id) ?>">Voir
                                justificatifs</a>
                        </td>
                        <td class="status <?= htmlspecialchars($absence->statut) ?>">
                            <?= translateStatus(htmlspecialchars($absence->statut)) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="pagination" style="margin-top:1rem;">
        <?php if ($page > 1): ?>
            <a href="<?= buildPageUrl($page - 1, $filterDate, $filterStudent) ?>" class="pagination-btn">← Précédent</a>
        <?php endif; ?>

        <span class="pagination-info">Page <?= $page ?> / <?= $totalPages ?></span>

        <?php if ($page < $totalPages): ?>
            <a href="<?= buildPageUrl($page + 1, $filterDate, $filterStudent) ?>" class="pagination-btn">Suivant →</a>
        <?php endif; ?>
    </div>

</main>

<?php include_once(__DIR__ . '/components/footer.php') ?>

</body>
</html>