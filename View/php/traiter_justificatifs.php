<?php
session_start();
require_once '../../Model/AbsencesData.php';
require_once '../../Model/Bdd.php';

$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

include_once(__DIR__ . '/utils/verify_connexion.php');

$statut = isset($_GET['statut']) && $_GET['statut'] !== '' ? $_GET['statut'] : null;
$justificatifsData = new JustificatifData($pdo);


    $justificatifs = $justificatifsData->getJustificatifsByEtat("PENDING");
    var_dump($justificatifs);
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
    <script src="/SAE_3.01/View/js/activePage.js"></script>

    <?php include_once(__DIR__ . '/components/header.php') ?>

    <main class="main-content">
        <h1 class="page-title">Traitement de Justificatifs</h1>

        <form method="get" class="controls">
            <div class="filter-control">
                <label for="status-filter">Statut</label>
                <select id="status-filter" name="statut" onchange="this.form.submit()">
                    <option value="">Tous</option>
                    <option value="PENDING" <?= (isset($_GET['statut']) && $_GET['statut'] === 'PENDING') ? 'selected' : '' ?>>En attente</option>
                    <option value="VALIDATE" <?= (isset($_GET['statut']) && $_GET['statut'] === 'VALIDATE') ? 'selected' : '' ?>>Justifié</option>
                    <option value="DECLINED" <?= (isset($_GET['statut']) && $_GET['statut'] === 'DECLINED') ? 'selected' : '' ?>>Refusé</option>
                </select>
            </div>
        </form>

        <div class="table-container">
            <table class="absence-table">
                <thead>
                <tr>
                    <th>Date Début</th>
                    <th>Statut</th>
                </tr>
                </thead>
                <tbody>
                <?php $absences = $absences ?? []; foreach ($absences as $absence): ?>
                    <tr onclick="window.location.href='/SAE_3.01/View/php/depot.php?id=<?= htmlspecialchars($absence->id_absence) ?>';" style="cursor:pointer;">
                        <td><?= date('d/m H:i', strtotime($absence->date_debut)) ?></td>
                        <td><?= htmlspecialchars($absence->statut, ENT_QUOTES, 'UTF-8') ?></td>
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

    <?php include_once(__DIR__ . '/components/footer.php') ?>

    </body>
    </html>
<?php
