<?php
// Inclusion du header AU DÉBUT pour que session_start() soit appelé AVANT tout HTML
require_once __DIR__ . '/../../Representation/utils/status_utils.php';
require_once __DIR__ . '/../../Representation/logger.php';
include_once __DIR__ . '/components/header.php';

/**
 * Génère une URL publique vers un asset (CSS/JS/images)
 * en se basant sur le front controller (index.php)
 */
if (!function_exists('asset')) {
    function asset(string $path): string {
        $base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
        if ($base === '/') $base = '';
        return $base . '/' . ltrim($path, '/');
    }
}

/**
 * Construit une URL vers la même page avec pagination et filtres
 * (définie dans HistoRP.php si appelée via le contrôleur)
 */
if (!function_exists('buildPageUrl')) {
    function buildPageUrl(int $page, $filterDate = null, $filterStatut = '', $filterStudent = ''): string {
        $base = htmlspecialchars($_SERVER['SCRIPT_NAME']);
        $params = ['route' => 'rep/HistoRP'];

        if (!empty($filterDate)) $params['filter_date'] = $filterDate;
        if ($filterStatut !== '') $params['filter_statut'] = $filterStatut;
        if ($filterStudent !== '') $params['filter_student'] = $filterStudent;

        $params['page'] = $page;

        return $base . '?' . http_build_query($params);
    }
}

// Log si $pdo est fourni par le contrôleur
$pdo = $pdo ?? null;
if ($pdo) {
    logAction($pdo, 'Historique décisions', "Visualisation du justificatif");
}

// Valeurs par défaut pour éviter les warnings
$filterStatut = $filterStatut ?? '';
$allStudents = $allStudents ?? [];
$filterStudent = isset($filterStudent) && $filterStudent !== null ? (string)$filterStudent : '';
$page = $page ?? 1;
$totalPages = $totalPages ?? 1;
$filterDate = $filterDate ?? null;
$hasJustif = $hasJustif ?? [];
$absences = $absences ?? [];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historique des décisions - Université Polytechnique</title>

    <!-- CSS -->
    <link rel="stylesheet" href="<?= htmlspecialchars(asset('View/css/global.css')) ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(asset('View/css/histo.css')) ?>">

    <!-- JS -->
    <script src="<?= htmlspecialchars(asset('View/js/activePage.js')) ?>"></script>
</head>
<body>


<main class="main-content">
    <h1 class="page-title">Historique des décisions</h1>

    <!-- Filtres -->
    <div class="controls">
        <form method="GET" class="filters-form" style="display:flex; gap:1rem; flex-wrap:wrap;" accept-charset="UTF-8" action="<?= htmlspecialchars(route_url('rep/HistoRP')) ?>">
            <div class="filter-control">
                <label for="date-filter">Date :</label>
                <input type="date" id="date-filter" name="filter_date" value="<?= htmlspecialchars($filterDate ?? '') ?>">
            </div>

            <div class="filter-control">
                <label for="status-filter">Statut :</label>
                <select id="status-filter" name="filter_statut">
                    <option value="">Tous</option>
                    <option value="VALIDEE"  <?= $filterStatut === "VALIDEE" ? "selected" : "" ?>>Justifié</option>
                    <option value="REFUSEE"  <?= $filterStatut === "REFUSEE" ? "selected" : "" ?>>Refusé</option>
                    <option value="RETOURNEE" <?= $filterStatut === "RETOURNEE" ? "selected" : "" ?>>À revoir</option>
                </select>
            </div>

            <input type="hidden" name="page" value="1">
            <input type="hidden" name="route" value="rep/HistoRP">

            <div class="filter-control">
                <label for="student-filter">Étudiant :</label>
                <select id="student-filter" name="filter_student">
                    <option value="">Tous</option>
                    <?php foreach ($allStudents as $student): ?>
                        <option value="<?= $student->id ?>"
                                <?= $filterStudent === (string)$student->id ? "selected" : "" ?>>
                            <?= htmlspecialchars($student->prenom . ' ' . $student->nom) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-control" style="align-self:end;">
                <button type="submit" class="btn">Filtrer</button>
            </div>

            <div class="filter-control" style="align-self:end;">
                <a href="<?= htmlspecialchars(route_url('rep/HistoRP')) ?>" class="btn"
                   style="margin-left:0.5rem;">
                    Réinitialiser
                </a>
            </div>
        </form>
    </div>

    <!-- Tableau -->
    <div class="table-container">
        <table class="absence-table">
            <thead>
            <tr>
                <th>Étudiant</th>
                <th>Date début/fin</th>
                <th>Motif</th>
                <th>Justificatif</th>
                <th>Statut</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($absences)): ?>
                <tr>
                    <td colspan="5" style="text-align:center;">Aucun justificatif trouvé.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($absences as $justif): ?>
                    <?php
                    $jid = (int)($justif['jid_for_details'] ?? $justif['id_justificatif'] ?? 0);

                    $prenom = $justif['prenom'] ?? '';
                    $nom = $justif['nom'] ?? '';
                    $nomComplet = trim("$prenom $nom") ?: 'Étudiant inconnu';

                    $start = $justif['date_debut'] ?? null;
                    $end = $justif['date_fin'] ?? null;

                    if ($start) {
                        $formattedStart = date('d/m/Y H:i', strtotime($start));
                        $formattedEnd = $end ? date('d/m/Y H:i', strtotime($end)) : $formattedStart;
                        $dateDisplay = "$formattedStart — $formattedEnd";
                    } else {
                        $dateDisplay = 'Non spécifié';
                    }

                    $motif = $justif['motif'] ?? 'Non spécifié';
                    $etat = strtoupper($justif['etat'] ?? 'VALIDEE');
                    ?>

                    <tr>
                        <td><?= htmlspecialchars($nomComplet) ?></td>
                        <td><?= htmlspecialchars($dateDisplay) ?></td>
                        <td><?= htmlspecialchars($motif) ?></td>
                        <td>
                            <?php
                            $detailUrl = htmlspecialchars($_SERVER['SCRIPT_NAME']) . '?' .
                                    http_build_query(['route' => 'rep/Details', 'justif_id' => $jid]);
                            ?>
                            <a class="btn" href="<?= $detailUrl ?>">Voir justificatif</a>
                        </td>
                        <td class="status <?= htmlspecialchars($etat) ?>">
                            <?= htmlspecialchars(translateStatus($etat)) ?>
                        </td>
                    </tr>

                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="pagination">
        <?php if (isset($page) && $page > 1): ?>
            <a href="<?= buildPageUrl($page - 1, $filterDate, $filterStatut, $filterStudent) ?>" class="pagination-btn">← Précédent</a>
        <?php endif; ?>

        <span class="pagination-info">Page <?= htmlspecialchars(isset($page) ? $page : 1) ?> / <?= htmlspecialchars(isset($totalPages) ? $totalPages : 1) ?></span>

        <?php if (isset($page) && isset($totalPages) && $page < $totalPages): ?>
            <a href="<?= buildPageUrl($page + 1, $filterDate, $filterStatut, $filterStudent) ?>" class="pagination-btn">Suivant →</a>
        <?php endif; ?>
    </div>

</main>

<?php include_once(__DIR__ . '/components/footer.php') ?>

</body>
</html>

