<?php
session_start();
global $pdo;

require_once __DIR__ . '/../../Model/AbsencesData.php';
require_once __DIR__ . '/../../Model/Bdd.php';
require_once __DIR__ . '/../../Model/JustificatifData.php';

$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

include_once(__DIR__ . '/utils/verify_connexion.php');

$absencesData = new AbsencesData($pdo);
// $absences = $absencesData->getAbsencesByStudentId($_SESSION['user_id']);
$absences = $absencesData->getAbsencesForResponsable($_SESSION['user_id']);
$justificatifData = new JustificatifData($pdo);

// Pagination
$limits = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limits;
$totalAbsences = count($absences);
$totalPages = ceil($totalAbsences / $limits);
$absences = array_slice($absences, $offset, $limits);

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
<script src="../js/activePage.js"></script>

<?php include_once(__DIR__ . '/components/header.php') ?>

<main class="main-content">
    <h1 class="page-title">Historique de décisions</h1>

    <div class="controls">
        <div class="filter-control">
            <label for="sort-filter">Trier par:</label>
            <select id="sort-filter">
                <option value="">Sélectionner...</option>
                <option value="date">Date</option>
                <option value="statut">Statut</option>
                <option value="motif">Motif</option>
            </select>
        </div>
        <div class="filter-control">
            <label for="status-filter">Statut</label>
            <select id="status-filter">
                <option value="">Tous</option>
                <option value="en-attente">En attente</option>
                <option value="justifie">Justifié</option>
                <option value="refuse">Refusé</option>
            </select>
        </div>
    </div>

    <div class="table-container">
        <table class="absence-table">
            <thead>
            <tr>
                <th>Date</th>
                <th>Motif</th>
                <th>Documents</th>
                <th>Statut</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($absences as $absence): ?>
            <?php $justificatif = $justificatifData->getJustificatifsByAbsence($absence->id);
            $motif = !empty($justificatif) ? $justificatif[0]->getMotif() : '-'; ?>
                <tr>
                    <td><?= $absence->date_debut ? date('d/m/Y', strtotime($absence->date_debut)) : 'Non spécifié' ?></td>
                    <td><?= htmlspecialchars($motif, ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <a class="btn" href="justificatif_details.php?id=<?= urlencode($absence->id) ?>" onclick="event.stopPropagation();">Voir justificatifs</a>
                    </td>
                    <td class="status <?= htmlspecialchars($absence->statut) ?>">
                        <?= htmlspecialchars($absence->statut, ENT_QUOTES, 'UTF-8') ?>
                    </td>
                </tr>
<!--                <tr>-->
<!--                    <td colspan="3">-->
<!--                        <div class="boutons-decision">-->
<!--                            <form method="POST" action="/SAE_3.01/View/php/valider_absence.php" style="display: inline;">-->
<!--                                <input type="hidden" name="idAbsence" value="--><?php //= $absence->id ?><!--">-->
<!--                                <button type="submit" name="btn-valider"> Valider </button>-->
<!--                            </form>-->
<!---->
<!--                            <form method="POST" action="refuser_absence.php" style="display: inline;">-->
<!--                                <input type="hidden" name="idAbsence" value="--><?php //= $absence->id ?><!--">-->
<!--                                <button type="submit" name="btn-refuser"> Refuser </button>-->
<!--                            </form>-->
<!---->
<!--                            <form method="POST" action="demander_infos.php" style="display: inline;">-->
<!--                                <input type="hidden" name="idAbsence" value="--><?php //= $absence->id ?><!--">-->
<!--                                <button type="submit" name="btn-demander-infos"> Demander plus d'informations </button>-->
<!--                            </form>-->
<!--                        </div>-->
<!--                    </td>-->
<!--                </tr>-->
            <?php endforeach; ?>
            </tbody>
        </table>

    </div>

<!--    <div class="pagination">-->
<!--        <a href="#" class="pagination-btn active">1</a>-->
<!--        <a href="#" class="pagination-btn">2</a>-->
<!--        <a href="#" class="pagination-btn">3</a>-->
<!--        <a href="#" class="pagination-btn">4</a>-->
<!--    </div>-->

    <div class="pagination">
        <?php if ($page > 1): ?>
            <a href="?page=<?= $page - 1 ?>" class="pagination-btn">← Précédent</a>
        <?php endif; ?>

        <span class="pagination-info">
        Page <?= $page ?> / <?= $totalPages ?>
    </span>

        <?php if ($page < $totalPages): ?>
            <a href="?page=<?= $page + 1 ?>" class="pagination-btn">Suivant →</a>
        <?php endif; ?>
    </div>

</main>

<?php include_once(__DIR__ . '/components/footer.php')  ?>

</body>
</html>
