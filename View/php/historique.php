<?php
global $bdd;
global $pdo;
session_start();
require_once __DIR__ . '/../../Model/Bdd.php';
require_once __DIR__ . '/../../Model/AbsencesData.php';
include_once(__DIR__ . '/utils/verify_connexion.php');

$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();
$absencesData = new AbsencesData($pdo);

// Récupérer les absences de l'étudiant connecté
$absences = $absencesData->getAbsencesByStudentId($_SESSION['user_id']);

// --- Filtres ---
$filterStatut = isset($_GET['statut']) && $_GET['statut'] !== "" ? $_GET['statut'] : null;
$filterDate   = isset($_GET['date']) && $_GET['date'] !== "" ? $_GET['date'] : null;

// Filtrer par statut
if ($filterStatut) {
    $absences = array_filter($absences, function($a) use ($filterStatut) {
        return $a->statut === $filterStatut;
    });
}

// Filtrer par date (normalisation Y-m-d)
if ($filterDate) {
    $absences = array_filter($absences, function($a) use ($filterDate) {
        if (!$a->date_debut) return false;
        $absenceDate = date("Y-m-d", strtotime($a->date_debut));
        return $absenceDate === $filterDate;
    });
}

// --- Pagination ---
$limits = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limits;
$totalAbsences = count($absences);
$totalPages = max(1, ceil($totalAbsences / $limits));
$page = max(1, min($page, $totalPages));

$absences = array_slice($absences, $offset, $limits);

//Faire fonctionner les filtres de la page (pas toucher)
function buildPageUrl($page, $statut, $date) {
    $params = ['page' => $page];
    if ($statut) $params['statut'] = $statut;
    if ($date)   $params['date'] = $date;
    return '?' . http_build_query($params);
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Historique d'absence - Université Polytechnique</title>
    <link rel="stylesheet" href="/SAE_3.01/View/css/global.css" />
    <link rel="stylesheet" href="/SAE_3.01/View/css/histo.css" />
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
                    <tr onclick="window.location.href='depot.php?id=<?= htmlspecialchars($absence->id) ?>';" style="cursor:pointer;">
                        <td><?= date('d/m H:i', strtotime($absence->date_debut)) ?></td>
                        <td><?= htmlspecialchars($eDetails['nom_matiere'] ?? 'Non défini') ?></td>absence
                        <td><?= htmlspecialchars($absence->statut) ?></td>
                        <td>
                            <a class="btn" href="justificatif_details.php?id=<?= urlencode($absence->id) ?>"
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
