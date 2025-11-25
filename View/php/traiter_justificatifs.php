<?php
global $bdd;
global $pdo;
session_start();

require_once __DIR__ . '/../../Model/AbsencesData.php';
require_once __DIR__ . '/../../Model/Bdd.php';
require_once __DIR__ . '/../../Model/JustificatifData.php';
require_once __DIR__ . '/../../Model/UserData.php';

$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

include_once __DIR__ . '/utils/verify_connexion.php';

$absencesData = new AbsencesData($pdo);
$absences = $absencesData->getAbsencesForResponsable($_SESSION['user_id']);
$justificatifData = new JustificatifData($pdo);
$userData = new UserData($pdo);

$allStudents = $userData->getAllStudents();

$absences = array_filter($absences, function ($a) {
    return isset($a->statut) && $a->statut === 'PENDING';
});

// Récupération des filtres depuis l'URL
$filterDate = isset($_GET['filter_date']) && $_GET['filter_date'] !== '' ? $_GET['filter_date'] : null;
$filterStatut = isset($_GET['filter_statut']) && $_GET['filter_statut'] !== '' ? (int)$_GET['filter_statut'] : null;
$filterStudent = isset($_GET['filter_student']) && $_GET['filter_student'] !== '' ? (int)$_GET['filter_student'] : null;

// Filtrage par date
if ($filterDate) {
    $absences = array_filter($absences, function($a) use ($filterDate) {
        if (empty($a->date_debut)) return false;
        $absenceDate = date('Y-m-d', strtotime($a->date_debut));
        return $absenceDate === $filterDate;
    });
}
if ($filterStudent) {
    $absences = array_filter($absences, function($a) use ($filterStudent) {
        return (int)$a->etudiantId === (int)$filterStudent;
    });
}

// Pagination
$limits = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limits;
$totalAbsences = count($absences);
$totalPages = max(1, ceil($totalAbsences / $limits));
$page = max(1, min($page, $totalPages));

$absences = array_slice($absences, $offset, $limits);

// Fonction pour générer les URLs de pagination avec filtres
function buildPageUrl($page, $filterDate = null, $filterStatut = null, $filterStudent = null) {
    $params = ['page' => $page];
    if ($filterDate) $params['filter_date'] = $filterDate;
    if ($filterStudent) $params['filter_student'] = $filterStudent;
    return '?' . http_build_query($params);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historique d'absence - Université Polytechnique</title>
    <link rel="stylesheet" href="../css/global.css">
    <link rel="stylesheet" href="../css/histo.css">
</head>
<body>

<?php include_once(__DIR__ . '/components/header.php') ?>

<main class="main-content">
    <h1 class="page-title">Traitement des justificatifs en attente</h1>

    <div class="controls">
        <!-- Formulaire unique GET (pas de JS) -->
        <form method="GET" class="filters-form" style="display:flex; gap:1rem; flex-wrap:wrap;">
            <div class="filter-control" id="date-filter-container">
                <label for="date-filter">Date :</label>
                <input type="date" id="date-filter" name="filter_date" value="<?= htmlspecialchars($filterDate ?? '') ?>">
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
            </div>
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
                            <a class="btn" href="justificatif_details.php?id=<?= urlencode($absence->id) ?>">Voir justificatifs</a>
                        </td>
                        <td class="status <?= htmlspecialchars($absence->statut) ?>">
                            <?= htmlspecialchars($absence->statut) ?>
                        </td>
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
