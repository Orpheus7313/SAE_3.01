<?php
session_start();
require_once __DIR__ . '/../../Model/Bdd.php';
require_once __DIR__ . '/../../Model/JustificatifData.php';

include_once(__DIR__ . '/utils/verify_connexion.php');

$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

$rawId = null;
if (isset($_GET['id'])) {
    $rawId = $_GET['id'];
} elseif (isset($_GET['id_absence'])) {
    $rawId = $_GET['id_absence'];
} elseif (isset($_POST['id'])) {
    $rawId = $_POST['id'];
} elseif (isset($_POST['id_absence'])) {
    $rawId = $_POST['id_absence'];
}

$idAbsence = (int)$rawId;
$justData = new JustificatifData($pdo);
$justificatifs = $justData->getJustificatifsByAbsence($idAbsence);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Détails justificatifs</title>
    <link rel="stylesheet" href="/SAE_3.01/View/css/global.css" />
    <link rel="stylesheet" href="/SAE_3.01/View/css/justificatif_details.css" />
</head>
<body>
<?php include_once(__DIR__ . '/components/header.php') ?>

<main class="main-content">
    <h1>Détails des justificatifs pour l'absence #<?= htmlspecialchars($idAbsence) ?></h1>

    <?php if (empty($justificatifs)): ?>
        <p class="no-justificatif">Aucun justificatif trouvé pour cette absence.</p>
    <?php else: ?>
        <ul class="justificatif-list">
            <?php foreach ($justificatifs as $j): ?>
                <li>
                    <div class="justificatif-meta">
                        <div hidden="hidden"><strong>Id:</strong> <?= htmlspecialchars($j->getIdJustificatif()) ?></div>
                        <div><strong>Motif:</strong> <?= htmlspecialchars($j->getMotif()) ?></div>
                        <div><strong>Commentaire:</strong> <?= nl2br(htmlspecialchars($j->getCommentaire())) ?></div>
                        <div><strong>Date début:</strong> <?= htmlspecialchars($j->getDateDebut()) ?></div>
                        <div><strong>Date fin:</strong> <?= htmlspecialchars($j->getDateFin()) ?></div>
                    </div>
                    <div class="justificatif-actions">
                        <?php
                        // Nettoyer le chemin renvoyé par le modèle pour l'utiliser comme URL publique.
                        $rawPath = $j->getCheminFichier();
                        // Enlever les ../ en début s'il y en a
                        $clean = preg_replace('#^\.\./+#', '', $rawPath);
                        // Construire l'URL depuis la racine du projet
                        $publicUrl = '/SAE_3.01/' . ltrim($clean, '/\\');
                        ?>
                        <a class="btn-download" href="<?= htmlspecialchars($publicUrl, ENT_QUOTES, 'UTF-8') ?>" download><?= htmlspecialchars($j->getNomFichier()) ?></a>
                    </div>
                 </li>
             <?php endforeach; ?>
         </ul>
     <?php endif; ?>

     <p><a href="/SAE_3.01/View/php/historique.php" class="btn-return">Retour</a></p>
 </main>

 <?php include_once(__DIR__ . '/components/footer.php') ?>

 </body>
 </html>
