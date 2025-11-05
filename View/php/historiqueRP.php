<?php
session_start();
require_once '../../Model/AbsencesData.php';
require_once '../../Model/Bdd.php';

$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

include_once('utils/verify_connexion.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    header('Content-Type: application/json');

    $id_absence = $_POST['id_absence'] ?? null;
    $nouveau_statut = $_POST['statut'] ?? null;

    if ($id_absence && $nouveau_statut) {
        $absencesData = new AbsencesData($pdo);
        $absence = $absencesData->getAbsenceById($id_absence);

        if ($absence && $absence->id_etudiant == $_SESSION['user_id']) {
            $result = $absencesData->updateAbsenceStatus($id_absence, $nouveau_statut);
            echo json_encode(['success' => $result]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Non autorisé']);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Paramètres manquants']);
    }
    exit;
}

$statut = isset($_GET['statut']) && $_GET['statut'] !== '' ? $_GET['statut'] : null;
$order = isset($_GET['order']) && strtoupper($_GET['order']) === 'ASC' ? 'ASC' : 'DESC';

$absencesData = new AbsencesData($pdo);

if ($statut) {
    $absences = $absencesData->getAbsencesByStudentIdAndStatus($_SESSION['user_id'], $statut, $order);
} else {
    $absences = $absencesData->getAbsencesByStudentId($_SESSION['user_id'], $order);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Historique d'absence - Université Polytechnique</title>
    <link rel="stylesheet" href="../css/global.css" />
    <link rel="stylesheet" href="../css/histo.css" />
</head>
<body>
<script src="../js/activePage.js"></script>

<?php include_once('components/header.php') ?>

<main class="main-content">
    <h1 class="page-title">Historique d'absence</h1>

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
        <div class="filter-control">
            <label for="order-filter">Ordre</label>
            <select id="order-filter" name="order" onchange="this.form.submit()">
                <option value="DESC" <?= (isset($_GET['order']) && $_GET['order'] === 'DESC') ? 'selected' : '' ?>>Plus récentes</option>
                <option value="ASC" <?= (isset($_GET['order']) && $_GET['order'] === 'ASC') ? 'selected' : '' ?>>Plus anciennes</option>
            </select>
        </div>
    </form>

    <div class="table-container">
        <table class="absence-table">
            <thead>
            <tr>
                <th>Date Début</th>
                <th>Statut</th>
                <th>Documents</th>
                <th>Visualiser Justificatif</th>
                <th>Modifier</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($absences as $absence): ?>
                <?php
                $status_class = '';
                switch ($absence->statut) {
                    case 'PENDING':
                        $status_class = 'tr-status-pending';
                        break;
                    case 'VALIDATE':
                        $status_class = 'tr-status-validate';
                        break;
                    case 'DECLINED':
                        $status_class = 'tr-status-declined';
                        break;
                }
                ?>
                <tr class="<?= $status_class ?>" data-absence-id="<?= htmlspecialchars($absence->id_absence) ?>">
                    <td class="clickable-cell" onclick="window.location.href='depot.php?id=<?= htmlspecialchars($absence->id_absence) ?>';" style="cursor:pointer;">
                        <?= date('d/m H:i', strtotime($absence->date_debut)) ?>
                    </td>

                    <td class="clickable-cell" onclick="window.location.href='depot.php?id=<?= htmlspecialchars($absence->id_absence) ?>';" style="cursor:pointer;">
                        <span class="status-badge status-<?= strtolower($absence->statut) ?>">
                            <?php
                            switch($absence->statut) {
                                case 'PENDING': echo 'En attente'; break;
                                case 'VALIDATE': echo 'Justifié'; break;
                                case 'DECLINED': echo 'Refusé'; break;
                                default: echo htmlspecialchars($absence->statut, ENT_QUOTES, 'UTF-8');
                            }
                            ?>
                        </span>
                    </td>
                    <td><?= htmlspecialchars($absence->statut, ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <a class="btn" href="./justificatif_details.php?id=<?= urlencode($absence->id) ?>" onclick="event.stopPropagation();"> justificatifs</a>
                    </td>
                    <td class="action-cell">
                        <select class="status-dropdown" data-absence-id="<?= htmlspecialchars($absence->id_absence) ?>">
                            <option value="">-- Changer --</option>
                            <option value="PENDING" <?= $absence->statut === 'PENDING' ? 'disabled' : '' ?>>En attente</option>
                            <option value="VALIDATE" <?= $absence->statut === 'VALIDATE' ? 'disabled' : '' ?>>Justifié</option>
                            <option value="DECLINED" <?= $absence->statut === 'DECLINED' ? 'disabled' : '' ?>>Refusé</option>
                        </select>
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

<script>
    document.querySelectorAll('.status-dropdown').forEach(select => {
        select.addEventListener('change', function(e) {
            e.stopPropagation();

            const absenceId = this.dataset.absenceId;
            const newStatus = this.value;

            if (!newStatus) return;

            const statusLabel = this.options[this.selectedIndex].text;
            if (!confirm(`Êtes-vous sûr de vouloir changer le statut en "${statusLabel}" ?`)) {
                this.value = '';
                return;
            }

            this.disabled = true;

            fetch('historique.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=update_status&id_absence=${absenceId}&statut=${newStatus}`
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Erreur lors de la mise à jour : ' + (data.error || 'Erreur inconnue'));
                        this.value = '';
                        this.disabled = false;
                    }
                })
                .catch(error => {
                    console.error('Erreur:', error);
                    alert('Erreur lors de la communication avec le serveur');
                    this.value = '';
                    this.disabled = false;
                });
        });

        select.addEventListener('click', function(e) {
            e.stopPropagation();
        });
    });
</script>

</body>
</html>
