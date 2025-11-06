<?php
session_start();
require_once '../../Model/Bdd.php';
require_once '../../Model/JustificatifData.php';

include_once('utils/verify_connexion.php');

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

//if ($rawId === null || !is_numeric($rawId)) {
//    // Affichage de debug utile pendant le développement : montre ce que la page a reçu
//    http_response_code(400);
//    echo "<h2>Identifiant d'absence invalide</h2>";
//    echo "<p>La page n'a pas reçu de paramètre 'id' ou 'id_absence' numérique.</p>";
//    echo "<p><a href=\"historique.php\">Retour à l'historique</a></p>";
//    // debug: montrer le contenu des tableaux GET/POST en toute sécurité
//    $getDump = htmlspecialchars(print_r($_GET, true), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
//    $postDump = htmlspecialchars(print_r($_POST, true), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
//    echo "<h3>Contenu de \\$_GET</h3><pre>";
//    echo $getDump;
//    echo "</pre>";
//    echo "<h3>Contenu de \\$_POST</h3><pre>";
//    echo $postDump;
//    echo "</pre>";
//    // Ajout d'un petit rappel sur la forme attendue
//    echo "<p>Exemple d'URL attendu : <code>justificatif_details.php?id=123</code></p>";
//    exit;
//}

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
    <link rel="stylesheet" href="../css/global.css" />
    <link rel="stylesheet" href="../css/justificatif_details.css" />
</head>
<body>
<?php include_once('components/header.php') ?>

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
                        <a class="btn-download" href="../../<?= htmlspecialchars($j->getCheminFichier()) ?>" download><?= htmlspecialchars($j->getNomFichier()) ?></a>
                    </div>
                 </li>
             <?php endforeach; ?>
         </ul>
     <?php endif; ?>

     <p><a href="historique.php" class="btn-return">Retour</a></p>
 </main>

 <?php include_once('components/footer.php') ?>

 </body>
 </html>
