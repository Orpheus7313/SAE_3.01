<?php if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); } ?>
<?php require_once __DIR__ . '/../../Representation/utils/status_utils.php'; ?>
<?php
$idAbsence = $idAbsence ?? null;
$linkedAbsences = $linkedAbsences ?? [];
$isReadOnly = $isReadOnly ?? false;

if (!isset($target)) {
    $target = (isset($_SESSION['role']) && $_SESSION['role'] === 'ENSEIGNANT_RESPONSABLE') ? '/Representation/HistoRP.php' : '/Representation/HistoAbsence.php';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    <title>Détails justificatifs</title>
    <link rel="stylesheet" href="/View/css/global.css"/>
    <link rel="stylesheet" href="/View/css/justificatif_details.css"/>
    <script src="/View/js/activePage.js"></script>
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
        <!-- The JavaScript popup will handle the display; the message can be kept inline for non-JS compatibility if desired -->
    <?php endif; ?>


    <?php if (empty($justificatifs)): ?>
        <p class="no-justificatif">Aucun justificatif trouvé pour cette absence.</p>
    <?php else: ?>
        <?php $seenJustifs = []; // track already rendered justificatif ids to avoid duplicates ?>
        <?php foreach ($justificatifs as $j): ?>
            <?php
                // resolve justificatif id for object or array
                $currentJid = null;
                if (is_object($j) && method_exists($j, 'getIdJustificatif')) {
                    $currentJid = (int)$j->getIdJustificatif();
                } elseif (is_array($j)) {
                    $currentJid = (int)($j['id_justificatif'] ?? $j['id'] ?? 0);
                }
                if ($currentJid && in_array($currentJid, $seenJustifs, true)) {
                    // skip duplicate occurrence
                    continue;
                }
                if ($currentJid) $seenJustifs[] = $currentJid;

                // Determine justificatif state robustly
                $etatStr = null;
                if (is_object($j) && method_exists($j, 'getEtat')) {
                    $etatStr = $j->getEtat();
                } elseif (is_array($j)) {
                    $etatStr = $j['etat'] ?? $j['status'] ?? null;
                }
                $etatStr = strtoupper((string)($etatStr ?? ''));
            ?>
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
                <?php if (!empty($linkedAbsences)): ?>
                    <table class="linked-absences" style="width:100%; border-collapse:collapse; margin-top:0.5rem;">
                        <thead>
                            <tr>
                                <th style="text-align:left; padding:0.5rem; border-bottom:1px solid #ddd;">Date début</th>
                                <th style="text-align:left; padding:0.5rem; border-bottom:1px solid #ddd;">Date fin</th>
                                <th style="text-align:left; padding:0.5rem; border-bottom:1px solid #ddd;">Matière</th>
                                <th style="text-align:left; padding:0.5rem; border-bottom:1px solid #ddd;">Enseignant</th>
                                <th style="text-align:left; padding:0.5rem; border-bottom:1px solid #ddd;">Type</th>
                                <th style="text-align:left; padding:0.5rem; border-bottom:1px solid #ddd;">Contrôle</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($linkedAbsences as $la): ?>
                            <?php
                                $start = !empty($la['date_debut']) ? date('d/m/Y H:i', strtotime($la['date_debut'])) : 'Non spécifié';
                                $end = !empty($la['date_fin']) ? date('d/m/Y H:i', strtotime($la['date_fin'])) : ($la['date_debut'] ? date('d/m/Y H:i', strtotime($la['date_debut'])) : '');
                                $matiere = htmlspecialchars((string)($la['nom_matiere'] ?? 'Non défini'), ENT_QUOTES, 'UTF-8');

                                // Certains jeux de données ont déjà le nom complet doublé (ex: "RUTALI LEA RUTALI LEA").
                                // On normalise et on déduplique proprement.
                                $enseignantRaw = trim((string)(($la['enseignant_prenom'] ?? '') . ' ' . ($la['enseignant_nom'] ?? '')));
                                $enseignantRaw = preg_replace('/\s+/', ' ', $enseignantRaw);
                                $enseignant = 'Non défini';
                                if ($enseignantRaw !== '') {
                                    $parts = preg_split('/\s+/', $enseignantRaw);
                                    $n = count($parts);
                                    if ($n % 2 === 0) {
                                        $half = (int)($n / 2);
                                        $first = array_slice($parts, 0, $half);
                                        $second = array_slice($parts, $half);
                                        if (implode(' ', $first) === implode(' ', $second)) {
                                            $enseignantRaw = implode(' ', $first);
                                        }
                                    }
                                    $enseignant = htmlspecialchars($enseignantRaw, ENT_QUOTES, 'UTF-8');
                                }

                                // Récupération robuste du champ type : prendre la première clé disponible
                                $typeRaw = $la['type'] ?? $la['typeCours'] ?? '';
                                // Normaliser et échapper pour l'affichage
                                $type = htmlspecialchars((string)$typeRaw, ENT_QUOTES, 'UTF-8');
                                $controle = (!empty($la['est_controle'])) ? 'Oui' : 'Non';
                                $aid = (int)($la['id_absence'] ?? 0);
                            ?>
                            <tr>
                                <td style="padding:0.5rem; border-bottom:1px solid #f1f1f1;"><?= $start ?></td>
                                <td style="padding:0.5rem; border-bottom:1px solid #f1f1f1;"><?= $end ?></td>
                                <td style="padding:0.5rem; border-bottom:1px solid #f1f1f1;"><?= $matiere ?></td>
                                <td style="padding:0.5rem; border-bottom:1px solid #f1f1f1;"><?= $enseignant ?></td>
                                <td style="padding:0.5rem; border-bottom:1px solid #f1f1f1;"><?= $type ?></td>
                                <td style="padding:0.5rem; border-bottom:1px solid #f1f1f1;"><?= htmlspecialchars($controle, ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <strong>Matière :</strong> <?= htmlspecialchars($absenceDetails['nom_matiere'] ?? 'Non défini') ?><br>
                    <strong>Type :</strong> <?= htmlspecialchars($absenceDetails['type_cours'] ?? '') ?><br>
                    <strong>Date début :</strong> <?= htmlspecialchars($absenceDetails['date_debut'] ?? '') ?><br>
                    <p><strong>Date fin :</strong> <?= htmlspecialchars($absenceDetails['date_fin'] ?? '') ?></p>
                <?php endif; ?>

                <div class="justificatif-actions">
                    <?php if (!empty($currentJid)): ?>
                        <a class="btn-download" href="../../Representation/download_justificatif.php?jid=<?= urlencode((string)$currentJid) ?>">
                            Télécharger
                        </a>
                    <?php else: ?>
                        <span style="color:#666;">(pas de fichier)</span>
                    <?php endif; ?>
                </div>

                <?php if (!$isReadOnly): ?>
                <div class="actions-container">
                    <?php
                    // Only show action buttons if the current user is RP and the justificatif is NOT already VALIDATE or DECLINED
                    if (isset($_SESSION['role']) && $_SESSION['role'] === 'ENSEIGNANT_RESPONSABLE'):
                        $isFinal = in_array($etatStr, ['VALIDATE', 'DECLINED'], true);
                        if (!$isFinal):
                    ?>
                        <!--Validate -->
                        <form method="POST" action="../../Representation/valider_absence.php" style="display:inline;">
                            <input type="hidden" name="idAbsence" value="<?= $idAbsence ?>">
                            <input type="hidden" name="justif_id" value="<?= htmlspecialchars($currentJid ?? '') ?>">
                            <button class="btn-action btn-validate" type="submit">Valider</button>
                        </form>

                        <form method="POST" action="../../Representation/refuser_absence.php" style="display:inline;">
                            <input type="hidden" name="idAbsence" value="<?= $idAbsence ?>">
                            <input type="hidden" name="justif_id" value="<?= htmlspecialchars($currentJid ?? '') ?>">
                            <button class="btn-action btn-refuse" type="submit">Refuser</button>
                        </form>

                        <form method="POST" action="../../Representation/demander_infos.php" style="display:inline;">
                            <input type="hidden" name="idAbsence" value="<?= $idAbsence ?>">
                            <input type="hidden" name="justif_id" value="<?= htmlspecialchars($currentJid ?? '') ?>">
                            <button type="button"
                                    class="btn-action btn-info"
                                    onclick="document.getElementById('zoneInfos').style.display='block'">
                                Demander plus d’informations</button>
                        </form>
                        <?php else: ?>
                            <span style="color:#666; margin-left:0.5rem;">Statut : <?= htmlspecialchars(translateStatus($etatStr), ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!--                //Hidden text area appears after clicking on "Request more information"-->
                <div id="zoneInfos" style="display:none; margin-top:10px;">

                    <form method="POST" action="../../Representation/demander_infos.php">
                        <input type="hidden" name="idAbsence" value="<?= $idAbsence ?>">
                        <input type="hidden" name="justif_id" value="<?= htmlspecialchars($currentJid ?? '') ?>">
                        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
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

<?php
// Capture et supprimer la flash côté serveur pour ne pas la réafficher sur un rechargement
$flash = null;
if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['flash_message'])) {
    $flash = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
}
?>

<script>
    // Popup + redirection après changement de statut
    (function () {
        // prefer session flash message if present (server-side)
        const flash = <?= json_encode($flash ?? null) ?>;

        // Show popup only when there is a server-side flash message. Relying on GET params (status)
        // causes the popup to reappear when the URL still contains ?status=... from a previous action.
        if (!flash) return;

        const popup = document.getElementById('statusPopup');
        const msgEl = document.getElementById('statusMessage');
        const countdownEl = document.getElementById('countdown');
        const pluralEl = document.getElementById('plural');

        msgEl.textContent = flash;
        popup.style.display = 'flex';
        popup.setAttribute('aria-hidden', 'false');

        // If the flash mentions a transaction (ex: "transaction annulée"), give more time to read
        let t = 3; // default secondes
        try {
            if (typeof flash === 'string' && flash.toLowerCase().includes('transaction')) {
                t = 10;
            }
        } catch (e) {
            // keep default
        }

        countdownEl.textContent = t;
        pluralEl.textContent = (t > 1) ? 's' : '';
        const interval = setInterval(() => {
            t -= 1;
            if (t <= 0) {
                clearInterval(interval);
                // clear server-side flash before redirecting
                fetch('/Representation/clear_flash.php', {method: 'POST', credentials: 'same-origin'})
                    .catch(() => {})
                    .finally(() => {
                        window.location.href = '<?= htmlspecialchars($target, ENT_QUOTES, 'UTF-8') ?>';
                    });
            } else {
                countdownEl.textContent = t;
                pluralEl.textContent = (t > 1) ? 's' : '';
            }
        }, 1000);
    })();
</script>

<!-- Nettoie l'URL côté client : supprime id et justif_id de la barre d'adresse sans recharger la page -->
<script>
(function(){
    try {
        var url = new URL(window.location.href);
        var changed = false;
        if (url.searchParams.has('id')) { url.searchParams.delete('id'); changed = true; }
        if (url.searchParams.has('justif_id')) { url.searchParams.delete('justif_id'); changed = true; }
        if (changed) {
            var newUrl = url.pathname + (url.search ? ('?' + url.searchParams.toString()) : '');
            window.history.replaceState(null, '', newUrl);
        }
    } catch (e) {
        // ignore
    }
})();
</script>

<?php include_once(__DIR__ . '/components/footer.php') ?>

</body>
</html>
