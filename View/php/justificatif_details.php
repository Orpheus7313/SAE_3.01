<?php require_once __DIR__ . '/../../Representation/utils/status_utils.php'; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    <title>Détails justificatifs</title>
    <link rel="stylesheet" href="/View/css/global.css"/>
    <link rel="stylesheet" href="/View/css/justificatif_details.css"/>

    <!-- Styles pour le popup de statut -->
    <style>
        .status-popup {
            position: fixed;
            inset: 0; /* top:0; right:0; bottom:0; left:0 */
            display: none;
            align-items: center;
            justify-content: center;
            background: rgba(0, 0, 0, 0.4);
            z-index: 9999;
        }

        .status-popup .status-popup-content {
            background: #fff;
            padding: 1.25rem 1.5rem;
            border-radius: 8px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
            text-align: center;
            max-width: 420px;
            width: 90%;
        }

        .status-popup .status-popup-content p {
            margin: .5rem 0;
        }

        .status-popup .status-popup-content .status-success {
            color: #155724;
        }

        .btn-download {
            display: inline-block;
            padding: 0.4rem 0.6rem;
            background: #007bff;
            color: #fff;
            border-radius: 4px;
            text-decoration: none;
        }
    </style>
</head>
<body>
<?php include_once(__DIR__ . '/components/header.php') ?>

<main class="main-content">
    <div id="statusPopup" class="status-popup" role="status" aria-hidden="true">
        <div class="status-popup-content" aria-live="polite">
            <p id="statusMessage" class="status-success"></p>
            <p>Redirection vers l'historique dans <strong id="countdown">3</strong> seconde<span id="plural">s</span>…
            </p>
        </div>
    </div>

    <h1>Détails des justificatifs pour l'absence #<?= htmlspecialchars($idAbsence) ?></h1>

    <?php if (isset($_GET['status'])): ?>
        <!-- Le popup JS gérera l'affichage; on peut garder le message inline pour compatibilité non-JS si désiré -->
    <?php endif; ?>


    <?php if (empty($justificatifs)): ?>
        <p class="no-justificatif">Aucun justificatif trouvé pour cette absence.</p>
    <?php else: ?>
        <?php foreach ($justificatifs as $j): ?>
            <section class="absence-details">
                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'ENSEIGNANT_RESPONSABLE' && !empty($absenceDetails)): ?>
                    <h2>Informations sur l’étudiant</h2>
                    <strong>Nom :</strong> <?= htmlspecialchars($absenceDetails['nom_etudiant']) ?><br>
                    <p><strong>Prénom :</strong> <?= htmlspecialchars($absenceDetails['prenom_etudiant']) ?></p>
                <?php endif; ?>

                <h3>Détails de l’absence</h3>
                <strong>Date début
                    :</strong> <?= htmlspecialchars($absenceDetails['date_debut'] ?? $j->getDateDebut()) ?><br>
                <strong>Date fin :</strong> <?= htmlspecialchars($absenceDetails['date_fin'] ?? $j->getDateFin()) ?><br>
                <strong>Motif :</strong> <?= htmlspecialchars($j->getMotif()) ?><br>
                <p><strong>Commentaire :</strong><br><?= nl2br(htmlspecialchars($j->getCommentaire())) ?><br>

                <h3>Cours manqué</h3>
                <strong>Matière :</strong> <?= htmlspecialchars($absenceDetails['nom_matiere'] ?? 'Non défini') ?><br>
                <strong>Type :</strong> <?= htmlspecialchars($absenceDetails['type_cours'] ?? '') ?><br>
                <strong>Date début :</strong> <?= htmlspecialchars($absenceDetails['date_debut'] ?? '') ?><br>
                <p><strong>Date fin :</strong> <?= htmlspecialchars($absenceDetails['date_fin'] ?? '') ?></p>

                <div class="justificatif-actions">
                    <?php
                    // Nettoyer le chemin renvoyé par le modèle pour l'utiliser comme URL publique.
                    $rawPath = $j->getCheminFichier();
                    $clean = preg_replace('#^\.\./+#', '', $rawPath);
                    // Construire une URL relative depuis View/php (ajuster si vos fichiers sont ailleurs)
                    $publicUrl = '../' . ltrim($clean, '/\\');
                    ?>
                    <a class="btn-download" href="<?= htmlspecialchars($publicUrl, ENT_QUOTES, 'UTF-8') ?>" download>
                        <?= 'Télécharger' ?>
                    </a>
                </div>

                <div class="actions-container">
                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'ENSEIGNANT_RESPONSABLE'): ?>
                        <!--Valider -->
                        <form method="POST" action="../../Representation/valider_absence.php" style="display:inline;">
                            <input type="hidden" name="idAbsence" value="<?= $idAbsence ?>">
                            <button class="btn-action btn-validate" type="submit">Valider</button>
                        </form>

                        <!--Refuser -->
                        <form method="POST" action="../../Representation/refuser_absence.php" style="display:inline;">
                            <input type="hidden" name="idAbsence" value="<?= $idAbsence ?>">
                            <button class="btn-action btn-refuse" type="submit">Refuser</button>
                        </form>

                        <!--Demander plus d’informations -->
                        <form method="POST" action="../../Representation/demander_infos.php" style="display:inline;">
                            <input type="hidden" name="idAbsence" value="<?= $idAbsence ?>">
                            <button type="button"
                                    class="btn-action btn-info"
                                    onclick="document.getElementById('zoneInfos').style.display='block'">
                                Demander plus d’informations</button>
                        </form>
                    <?php endif; ?>
                </div>
<!--                //Zone de texte caché et apparaît après clic sur "Demander plus d’informations"-->
                <div id="zoneInfos" style="display:none; margin-top:10px;">

                    <form method="POST" action="../../Representation/demander_infos.php">
                        <input type="hidden" name="idAbsence" value="<?= $idAbsence ?>">
                        <label for="maZoneTexte" class="sr-only">Commentaire de demande d'informations</label>
                        <textarea name="commentaire_infos" id="maZoneTexte" rows="4" cols="50"
                                  placeholder="Demander plus d'informations..."></textarea><br>
                        <button type="submit" class="btn-action btn-info-submit">Envoyer la demande</button>
                    </form>
                </div>

            </section>
            <hr>
        <?php endforeach; ?>
    <?php endif; ?>

    <p><a href="<?= $target ?>" class="btn-return">Retour</a></p>
</main>

<script src="../js/DemanderInfos.js"></script>

<script>
    // Popup + redirection après changement de statut
    (function () {
        const params = new URLSearchParams(window.location.search);
        const status = params.get('status');
        if (!status) return;

        const popup = document.getElementById('statusPopup');
        const msgEl = document.getElementById('statusMessage');
        const countdownEl = document.getElementById('countdown');
        const pluralEl = document.getElementById('plural');

        let message;
        switch (status) {
            case 'validated':
                message = "Statut modifié : absence validée avec succès.";
                break;
            case 'declined':
                message = "Statut modifié : absence refusée avec succès.";
                break;
            case 'returned':
                message = "Demande d'informations envoyée.";
                break;
            default:
                message = "Statut modifié.";
        }

        msgEl.textContent = message;
        popup.style.display = 'flex';
        popup.setAttribute('aria-hidden', 'false');

        let t = 3; // secondes
        countdownEl.textContent = t;
        pluralEl.textContent = (t > 1) ? 's' : '';
        const interval = setInterval(() => {
            t -= 1;
            if (t <= 0) {
                clearInterval(interval);
                // rediriger vers l'historique (valeur fournie côté serveur dans $target)
                window.location.href = '<?= htmlspecialchars($target, ENT_QUOTES, 'UTF-8') ?>';
            } else {
                countdownEl.textContent = t;
                pluralEl.textContent = (t > 1) ? 's' : '';
            }
        }, 1000);
    })();
</script>

<?php include_once(__DIR__ . '/components/footer.php') ?>

</body>
</html>
