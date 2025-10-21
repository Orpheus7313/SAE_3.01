<?php
session_start();
global $pdo;

require_once '../../Model/AbsencesData.php';
require_once '../../Model/Bdd.php';

$bdd = new Bdd();
$pdo = $bdd->getConnection();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$absencesData = new AbsencesData($pdo);
$absences = $absencesData->getAbsencesByStudentId($_SESSION['user_id']);
var_dump($absences);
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

<?php include_once('components/header.php') ?>

<main class="main-content">
    <h1 class="page-title">Historique d'absence</h1>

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
                <th>ID</th>
                <th>Date</th>
                <th>Statut</th>
                <th>Matiére</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($absences as $absence): ?>
                <tr onclick="window.location.href='depot.php';" style="cursor:pointer;">
                    <td><?= $absence->id ?></td>
                    <td>bruh</td>
                    <td>
                        <?= htmlspecialchars($absence->statut, ENT_QUOTES, 'UTF-8') ?>
                    </td>
                    <td >
                        <?= htmlspecialchars($absence->matiere, ENT_QUOTES, 'UTF-8') ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

    </div>

    <div class="pagination">
        <a href="#" class="pagination-btn active">1</a>
        <a href="#" class="pagination-btn">2</a>
        <a href="#" class="pagination-btn">3</a>
        <a href="#" class="pagination-btn">4</a>
    </div>
</main>

<?php include_once('components/footer.php') ?>

</body>
</html>
