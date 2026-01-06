<?php
require_once __DIR__ . '/../../Representation/utils/status_utils.php';
require_once __DIR__ . '/../../Representation/logger.php';

if (isset($pdo) && $pdo instanceof PDO) {
    logAction($pdo, 'Historique Responsable','Visualisation de lhistorique côté responsable');
}
?>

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
?>

<?php include_once(__DIR__ . '/components/header.php') ?>

<main class="main-content">
    <h1 class="page-title">Historique de décisions</h1>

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
                <th>Status</th>
                <th>Contrôle</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($absences)): ?>
                <tr>
                    <td colspan="6" style="text-align:center; padding:1rem;">Aucun justificatif trouvé.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($absences as $absence): ?>
                    <?php

                    $motif = $absence['motif'] ?? 'Non spécifié';
                    // Secure every name and first name( they may be absent for some synthetic inputs)
                    $prenom = isset($absence['prenom']) ? (string)$absence['prenom'] : '';
                    $nom = isset($absence['nom']) ? (string)$absence['nom'] : '';
                    $nomComplet = trim($prenom . ' ' . $nom);
                    if ($nomComplet === '') $nomComplet = 'Étudiant inconnu';
                    $aid = $absence['id_absence'] ?? null;
                    $has = false;
                    if (isset($hasJustif) && is_array($hasJustif) && $aid !== null) {
                        $has = !empty($hasJustif[(int)$aid]);
                    }

                    // Prepare the date display: if it's a merged group, display the start-end time slot.
                    if (!empty($absence['merged']) && !empty($absence['date_debut'])) {
                        $start = $absence['date_debut'];
                        $end = $absence['date_fin'] ?? $absence['date_debut'];
                        // Display with dates and time if available
                        $formattedStart = date('d/m/Y H:i', strtotime($start));
                        $formattedEnd = date('d/m/Y H:i', strtotime($end));
                        $dateDisplay = $formattedStart . ' — ' . $formattedEnd;
                    } else {
                        $dateDisplay = !empty($absence['date_debut']) ? date('d/m/Y', strtotime($absence['date_debut'])) : 'Non spécifié';
                    }
                    ?>
                    <tr>
                        <td><?= htmlspecialchars((string)$nomComplet, ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string)$dateDisplay, ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string)$motif, ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <?php if ($has || !empty($absence['merged'])): ?>
                                <?php if (!empty($absence['merged']) && !empty($absence['id_justificatif'])): ?>
                                    <?php $jid = (string)($absence['id_justificatif'] ?? ''); ?>
                                    <?php if ($jid !== ''): ?>
                                        <form method="POST" action="../../Representation/Details.php" style="display:inline; margin:0;">
                                            <input type="hidden" name="justif_id" value="<?= htmlspecialchars($jid, ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                                            <button type="submit" class="btn">Voir justificatif</button>
                                        </form>
                                    <?php else: ?>
                                        <span style="color:#666;">Voir justificatif</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <?php $linkId = (string)($aid ?? ''); ?>
                                    <?php if ($linkId !== ''): ?>
                                        <form method="POST" action="../../Representation/Details.php" style="display:inline; margin:0;">
                                            <input type="hidden" name="id" value="<?= htmlspecialchars($linkId, ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                                            <button type="submit" class="btn">Voir justificatifs</button>
                                        </form>
                                    <?php else: ?>
                                        <span style="color:#666;">Aucun</span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            <?php else: ?>
                                <span style="color:#666;">Aucun</span>
                            <?php endif; ?>
                        </td>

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
