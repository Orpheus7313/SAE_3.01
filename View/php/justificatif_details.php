<?php
session_start();
require_once __DIR__ . '/../../Model/Bdd.php';
require_once __DIR__ . '/../../Model/JustificatifData.php';
require_once __DIR__ . '/../../Model/AbsencesData.php';

include_once(__DIR__ . '/utils/verify_connexion.php');

$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

$absencesData = new AbsencesData($pdo);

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

$absenceDetails = null;
if (isset($_SESSION['role']) && $_SESSION['role'] === 'ENSEIGNANT_RESPONSABLE') {
    $absenceDetails = $absencesData->getAbsenceDetailsById($idAbsence);
}
$target = ($_SESSION['role'] === 'ENSEIGNANT_RESPONSABLE')
    ? 'historiqueRP.php'
    : 'historique.php';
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
<?php include_once(__DIR__ . '/components/header.php') ?>

<main class="main-content">
    <h1>Détails des justificatifs pour l'absence #<?= htmlspecialchars($idAbsence) ?></h1>

    <?php if (empty($justificatifs)): ?>
        <p class="no-justificatif">Aucun justificatif trouvé pour cette absence.</p>
    <?php else: ?>
        <?php foreach ($justificatifs as $j): ?>
        <?php if ($_SESSION['role'] === 'ENSEIGNANT_RESPONSABLE' && !empty($absenceDetails)): ?>
            <section class="absence-details">
                <h2>Informations sur l’étudiant</h2>
                <strong>Nom :</strong> <?= htmlspecialchars($absenceDetails['nom_etudiant']) ?><br>
                <p><strong>Prénom :</strong> <?= htmlspecialchars($absenceDetails['prenom_etudiant']) ?></p>

                <h3>Détails de l’absence</h3>
                <strong>Date début :</strong> <?= htmlspecialchars($absenceDetails['date_debut'] ?? $j->getDateDebut()) ?><br>
                <strong>Date fin :</strong> <?= htmlspecialchars($absenceDetails['date_fin'] ?? $j->getDateFin()) ?></br>
                <strong>Motif :</strong> <?= htmlspecialchars($j->getMotif()) ?><br>
                <p><strong>Commentaire :</strong><br><?= nl2br(htmlspecialchars($j->getCommentaire())) ?><br>

                <h3>Cours manqué</h3>
                <strong>Matière :</strong> <?= htmlspecialchars($absenceDetails['nom_matiere'] ?? 'Non défini') ?><br>
                <strong>Type :</strong> <?= htmlspecialchars($absenceDetails['type_cours']) ?><br>
                <strong>Date début :</strong> <?= htmlspecialchars($absenceDetails['date_debut']) ?><br>
                <p><strong>Date fin :</strong> <?= htmlspecialchars($absenceDetails['date_fin']) ?></p>

                <div class="justificatif-actions">
                    <?php
                    // Nettoyer le chemin renvoyé par le modèle pour l'utiliser comme URL publique.
                    $rawPath = $j->getCheminFichier();
                    $clean = preg_replace('#^\.\./+#', '', $rawPath);
                    // Construire une URL relative depuis View/php (ajuster si vos fichiers sont ailleurs)
                    $publicUrl = '../' . ltrim($clean, '/\\');
                    ?>
                    <a class="btn-download" href="<?= htmlspecialchars($publicUrl, ENT_QUOTES, 'UTF-8') ?>" download><?= htmlspecialchars($j->getNomFichier()) ?></a>
                </div>

                <div class="actions-container">
                    <form method="POST" action="valider_absence.php" style="display:inline;">
                        <input type="hidden" name="idAbsence" value="<?= $idAbsence ?>">
                        <button class="btn-action btn-validate" type="submit">Valider</button>
                    </form>

                    <form method="POST" action="refuser_absence.php" style="display:inline;">
                        <input type="hidden" name="idAbsence" value="<?= $idAbsence ?>">
                        <button class="btn-action btn-refuse" type="submit">Refuser</button>
                    </form>

                    <form method="POST" action="demander_infos.php" style="display:inline;">
                        <input type="hidden" name="idAbsence" value="<?= $idAbsence ?>">
                        <button class="btn-action btn-info" type="submit">Demander plus d’informations</button>
                    </form>
                </div>
            </section>

            <hr>

        <?php endif; ?>

<!--        <ul class="justificatif-list">-->
<!--            --><?php //foreach ($justificatifs as $j): ?>
<!--                <li>-->
<!--                    <div class="justificatif-meta">-->
<!--                        <div hidden="hidden"><strong>Id:</strong> --><?php //= htmlspecialchars($j->getIdJustificatif()) ?><!--</div>-->
<!--                        <div><strong>Motif:</strong> --><?php //= htmlspecialchars($j->getMotif()) ?><!--</div>-->
<!--                        <div><strong>Commentaire:</strong> --><?php //= nl2br(htmlspecialchars($j->getCommentaire())) ?><!--</div>-->
<!--                        <div><strong>Date début:</strong> --><?php //= htmlspecialchars($j->getDateDebut()) ?><!--</div>-->
<!--                        <div><strong>Date fin:</strong> --><?php //= htmlspecialchars($j->getDateFin()) ?><!--</div>-->
<!--                    </div>-->
<!--                    <div class="justificatif-actions">-->
<!--                        --><?php
//                        // Nettoyer le chemin renvoyé par le modèle pour l'utiliser comme URL publique.
//                        $rawPath = $j->getCheminFichier();
//                        $clean = preg_replace('#^\.\./+#', '', $rawPath);
//                        // Construire une URL relative depuis View/php (ajuster si vos fichiers sont ailleurs)
//                        $publicUrl = '../' . ltrim($clean, '/\\');
//                        ?>
<!--                        <a class="btn-download" href="--><?php //= htmlspecialchars($publicUrl, ENT_QUOTES, 'UTF-8') ?><!--" download>--><?php //= htmlspecialchars($j->getNomFichier()) ?><!--</a>-->
<!--                    </div>-->
<!--                 </li>-->
<!--             --><?php //endforeach; ?>
<!--         </ul>-->
<!--     --><?php //endif; ?>

    <?php endforeach; ?>
    <?php endif; ?>

    <!--     <p><a href="historique.php" class="btn-return">Retour</a></p>-->
    <p><a href="<?= $target ?>" class="btn-return">Retour</a></p>
 </main>

 <?php include_once(__DIR__ . '/components/footer.php') ?>

 </body>
 </html>
