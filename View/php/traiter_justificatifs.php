<?php
require_once __DIR__ . '/../../Representation/utils/status_utils.php';
require_once __DIR__ . '/../../Representation/logger.php';


logAction($pdo, 'Traitement justificatifs',"Visualisation du justificatif");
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
            <!--Filter each absence status -->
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
                <a href="<?= htmlspecialchars(basename($_SERVER['PHP_SELF'])) ?>" class="btn" style="margin-left:0.5rem; display:inline-block; text-decoration:none; padding:0.5rem 0.75rem; border-radius:4px; border:1px solid #d4d4d4; background:#fff;">Réinitialiser</a>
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
                    // Each $justif is an aggregated justificatif (controller provides fields)
                    $jid = $justif['id_justificatif'] ?? $justif['id'] ?? null;
                    $students = $justif['students'] ?? [];
                    $studentNames = [];
                    foreach ($students as $s) {
                        $p = trim((string)($s['prenom'] ?? $s['prenom_etudiant'] ?? ''));
                        $n = trim((string)($s['nom'] ?? $s['nom_etudiant'] ?? ''));
                        $nm = trim($p . ' ' . $n);
                        if ($nm === '') $nm = 'Étudiant inconnu';
                        $studentNames[] = $nm;
                    }
                    $studentList = implode(', ', array_unique($studentNames));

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
                    $nomFichier = $justif['nom_fichier'] ?? $justif['nom'] ?? null;
                    $cheminFichier = $justif['chemin_fichier'] ?? $justif['chemin'] ?? null;
                    $statusStr = $justif['etat'] ?? ($justif['status'] ?? 'PENDING');
                    $nbAbs = is_array($justif['absence_ids'] ?? null) ? count($justif['absence_ids']) : 0;
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($studentList, ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string)$dateDisplay, ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string)$motif, ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <?php if ($jid !== null): ?>
                                <?php $token = $tokenMap[$jid] ?? null; ?>
                                <?php if ($token !== null): ?>
                                    <a class="btn" href="../../Representation/Details.php?token=<?= urlencode((string)$token) ?>">Voir justificatif</a>
                                <?php else: ?>
                                    <a class="btn" href="../../Representation/Details.php?justif_id=<?= urlencode((string)$jid) ?>">Voir justificatif</a>
                                <?php endif; ?>
                                <?php if (empty($nomFichier)): ?>
                                    <span style="color:#888; font-size:0.9em;">(pas de fichier)</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span style="color:#666;">Aucun</span>
                            <?php endif; ?>
                        </td>
                        <td class="status <?= htmlspecialchars((string)$statusStr, ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars(translateStatus((string)$statusStr), ENT_QUOTES, 'UTF-8') ?: 'Non' ?>
                        </td>
                        <!-- colonne Actions supprimée -->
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
