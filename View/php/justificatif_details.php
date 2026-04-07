<?php
require_once __DIR__ . '/../../Representation/utils/status_utils.php';
require_once __DIR__ . '/../../Representation/utils/csrf.php';
require_once __DIR__ . '/../../Representation/utils/token.php'; ?>
<?php
$idAbsence = $idAbsence ?? null;
$linkedAbsences = $linkedAbsences ?? [];
$isReadOnly = $isReadOnly ?? false;

if (!isset($target)) {
    $target = (isset($_SESSION['role']) && $_SESSION['role'] === 'ENSEIGNANT_RESPONSABLE') ? '/rep/HistoRP.php' : '/rep/HistoAbsence.php';
}
// Base URL for front-controller actions
$base = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$csrfDemandeInfos = csrf_token('demander_infos_form');
$csrfValiderAbsence = csrf_token('valider_absence_form');
$csrfRefuserAbsence = csrf_token('refuser_absence_form');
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
            /* Par défaut, ne pas intercepter les clics : laisser passer les événements au contenu en dessous
               La popup (status-popup-content) va explicitement capter les clics quand elle sera affichée. */
            pointer-events: none;
        }

        .status-popup .status-popup-content {
            background: #fff;
            padding: 1.25rem 1.5rem;
            border-radius: 8px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
            text-align: center;
            max-width: 420px;
            width: 90%;
            /* permettre l'interaction uniquement avec le contenu */
            pointer-events: auto;
        }

        .status-popup .status-popup-content p {
            margin: .5rem 0;
        }

        .status-popup .status-popup-content .status-success {
            color: #155724;
        }

        .btn-download {
            background-color: var(--uphf-teal);
            color: var(--uphf-white);
        }
        .btn-download:hover {
            background-color: var(--uphf-dark-teal);
            color: var(--uphf-white);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 136, 160, 0.3);
        }

        /* Debug floating button (temporary) */
        #debugClickBtn {
            position: fixed;
            bottom: 16px;
            right: 16px;
            background: rgba(46, 204, 113, 0.95);
            color: #fff;
            border: none;
            padding: 10px 14px;
            border-radius: 8px;
            cursor: pointer;
            z-index: 30000 !important;
            box-shadow: 0 6px 18px rgba(0,0,0,0.25);
            pointer-events: auto !important;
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

    <h1>Détails des justificatifs pour l'absence </h1>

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
                // suffixe unique pour éviter les collisions d'IDs quand plusieurs justificatifs sont affichés
                $uniq = $currentJid ?: $idAbsence;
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
                    <?php
                        // Détecter la présence d'un fichier attaché au justificatif. On considère qu'un fichier
                        // existe si le nom ou le chemin n'est pas vide. Gestion robuste selon que $j soit
                        // un objet Justificatif ou un tableau associatif.
                        $hasFile = false;
                        $fileName = '';
                        $filePath = '';
                        if (is_object($j)) {
                            if (method_exists($j, 'getNomFichier')) {
                                $fileName = trim((string)$j->getNomFichier());
                            }
                            if (method_exists($j, 'getCheminFichier')) {
                                $filePath = trim((string)$j->getCheminFichier());
                            }
                        } elseif (is_array($j)) {
                            $fileName = trim((string)($j['nom'] ?? $j['nom_fichier'] ?? ''));
                            $filePath = trim((string)($j['chemin'] ?? $j['chemin_fichier'] ?? ''));
                        }
                        $hasFile = ($fileName !== '' || $filePath !== '');
                    ?>
                    <?php if ($hasFile && !empty($currentJid)): ?>
                        <?php
                            $downloadUrl = null;
                            try {
                                // Tentative de génération du token de téléchargement pour vérifier que le justificatif est bien accessible
                                $downloadToken = generate_justif_token((int)$currentJid, 'download', 1800);
                                $downloadUrl = '/telecharger-justificatif?token=' . urlencode((string)$downloadToken);
                            } catch (Exception $e) {
                                // En cas d'erreur (ex: justificatif introuvable ou non accessible), ne pas afficher le lien de téléchargement
                                error_log('Erreur génération token téléchargement : '. $e->getMessage());
                                $downloadUrl = null;
                            }
                        ?>

                        <?php if ($downloadUrl !== null): ?>
                            <a class="btn-download" href="<?= htmlspecialchars($downloadUrl, ENT_QUOTES, 'UTF-8') ?>">
                            Télécharger
                            </a>
                        <?php else: ?>
                            <span style="color:#666;">(lien indisponible)</span>
                        <?php endif; ?>

                    <?php else: ?>
                        <span style="color:#666;">(pas de fichier)</span>
                    <?php endif; ?>
                </div>

                <?php if (!$isReadOnly): ?>
                <div class="actions-container">
                    <?php
                    // Only show action buttons if the current user is RP and the justificatif is NOT already VALIDEE or REFUSEE
                    if (isset($_SESSION['role']) && $_SESSION['role'] === 'ENSEIGNANT_RESPONSABLE'):
                        $isFinal = in_array($etatStr, ['VALIDEE', 'REFUSEE', 'RETOURNEE'], true);
                        // Also hide actions if any linked absence is already final
                        $anyLinkedFinal = false;
                        foreach ($linkedAbsences as $la) {
                            $laEtat = strtoupper((string)($la['statut_absence'] ?? $la['status'] ?? ''));
                            if (in_array($laEtat, ['VALIDEE','REFUSEE','RETOURNEE'], true)) { $anyLinkedFinal = true; break; }
                        }
                        if (!$isFinal && !$anyLinkedFinal):
                    ?>
                        <!--Validate / Refuse / Demander : les boutons ouvrent une zone de texte, l'envoi est fait via le formulaire contenu dans la zone -->
                        <button class="btn-action btn-validate" type="button" data-target="zoneValidate_<?= $uniq ?>" onclick="openZone('zoneValidate_<?= $uniq ?>', this); return false;">Valider</button>

                        <button class="btn-action btn-refuse" type="button" data-target="zoneRefuse_<?= $uniq ?>" onclick="openZone('zoneRefuse_<?= $uniq ?>', this); return false;">Refuser</button>

                        <button type="button"
                                class="btn-action btn-info"
                                data-target="zoneInfos_<?= $uniq ?>"
                                onclick="openZone('zoneInfos_<?= $uniq ?>', this); return false;">
                            Demander plus d’informations</button>
                         <?php else: ?>
                             <span style="color:#666; margin-left:0.5rem;">Statut : <?= htmlspecialchars(translateStatus($etatStr), ENT_QUOTES, 'UTF-8') ?></span>
                             <?php if ($anyLinkedFinal): ?>
                                <div style="color:#888; font-size:0.9rem;">Actions cachées : une ou plusieurs absences liées sont déjà finalisées.</div>
                             <?php endif; ?>
                         <?php endif; ?>
                     <?php endif; ?>
                 </div>
                 <?php endif; ?>

                <!-- Hidden text areas for actions (unique per justificatif) -->
                <div id="zoneInfos_<?= $uniq ?>" style="display:none; margin-top:10px;">

                    <form method="POST" action="/demander-infos">
                         <input type="hidden" name="idAbsence" value="<?= $idAbsence ?>">
                         <input type="hidden" name="justif_id" value="<?= htmlspecialchars($currentJid ?? '') ?>">
                         <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfDemandeInfos, ENT_QUOTES, 'UTF-8') ?>">
                        <label for="maZoneTexte_<?= $uniq ?>" class="sr-only">Commentaire de demande d'informations</label>
                        <textarea name="commentaire_infos" id="maZoneTexte_<?= $uniq ?>" rows="4" cols="50"
                                  placeholder="Demander plus d'informations..."></textarea><br>
                        <button type="submit" class="btn-action btn-info-submit">Envoyer la demande</button>
                        <button type="button" class="btn-action btn-cancel" onclick="cancelZone('.btn-info[data-target=zoneInfos_<?= $uniq ?>]', this); return false;">Annuler</button>                    </form>
                </div>

                <div id="zoneValidate_<?= $uniq ?>" style="display:none; margin-top:10px;">
                    <form method="POST" action="/valider-absence">
                        <input type="hidden" name="idAbsence" value="<?= $idAbsence ?>">
                        <input type="hidden" name="justif_id" value="<?= htmlspecialchars($currentJid ?? '') ?>">
                        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfValiderAbsence, ENT_QUOTES, 'UTF-8') ?>">
                        <label for="maZoneTexte_validate_<?= $uniq ?>" class="sr-only">Commentaire de validation (optionnel)</label>
                        <textarea name="commentaire_infos" id="maZoneTexte_validate_<?= $uniq ?>" rows="4" cols="50"
                                  placeholder="Ajouter un commentaire (optionnel) pour la validation..."></textarea><br>
                        <button type="submit" class="btn-action btn-validate-submit">Valider</button>
                        <button type="button" class="btn-action btn-cancel" onclick="cancelZone('.btn-validate[data-target=zoneValidate_<?= $uniq ?>]', this); return false;">Annuler</button>                    </form>
                </div>

                <div id="zoneRefuse_<?= $uniq ?>" style="display:none; margin-top:10px;">
                    <form method="POST" action="/refuser-absence">
                        <input type="hidden" name="idAbsence" value="<?= $idAbsence ?>">
                        <input type="hidden" name="justif_id" value="<?= htmlspecialchars($currentJid ?? '') ?>">
                        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfRefuserAbsence, ENT_QUOTES, 'UTF-8') ?>">
                        <label for="maZoneTexte_refuse_<?= $uniq ?>" class="sr-only">Commentaire de refus (optionnel)</label>
                        <textarea name="commentaire_infos" id="maZoneTexte_refuse_<?= $uniq ?>" rows="4" cols="50"
                                  placeholder="Ajouter un commentaire (optionnel) pour le refus..."></textarea><br>
                        <button type="submit" class="btn-action btn-refuse-submit">Refuser</button>
                        <button type="button" class="btn-action btn-cancel" onclick="cancelZone('.btn-refuse[data-target=zoneRefuse_<?= $uniq ?>]', this); return false;">Annuler</button>                    </form>
                </div>

            </section>
            <hr>
         <?php endforeach; ?>
     <?php endif; ?>

    <p><a href="<?= $target ?>" class="btn-return">Retour</a></p>
</main>

<script src="<?= htmlspecialchars(asset('View/js/DemanderInfos.js')) ?>"></script>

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
                window.location.href = '<?= htmlspecialchars($target, ENT_QUOTES, 'UTF-8') ?>';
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

<!-- Fonctions JS inline fallback pour ouvrir/annuler les zones si les écouteurs ne sont pas attachés -->
<script>
        function openZone(id, btn) {
            try {
                var zone = document.getElementById(id);
                if (!zone) return;

                // Trouver la section parente qui contient les boutons d'action
                var section = btn && btn.closest ? btn.closest('section') : null;
                if (section) {
                    var actions = section.querySelectorAll('.actions-container .btn-action');
                    actions.forEach(function(a){
                        // cacher tous les boutons d'action (Valider/Refuser/Demander)
                        a.style.display = 'none';
                    });
                }

                // afficher la zone de saisie et focus
                zone.style.display = 'block';
                var ta = zone.querySelector('textarea');
                if (ta) ta.focus();
            } catch (e) {
                console.error('openZone error', e);
            }
        }

        function cancelZone(showSelector, btn) {
            try {
                // zone : div contenant le form (id commençant par zone...)
                var zone = btn && btn.closest ? btn.closest('div[id^="zone"]') : null;
                if (zone) zone.style.display = 'none';

                // Restaurer tous les boutons d'action présents dans la même section
                var section = zone && zone.closest ? zone.closest('section') : (btn && btn.closest ? btn.closest('section') : null);
                if (section) {
                    var actions = section.querySelectorAll('.actions-container .btn-action');
                    actions.forEach(function(a){
                        a.style.display = '';
                    });
                }

                // Si un sélecteur spécifique est fourni, essayer de montrer l'élément déclencheur
                if (showSelector) {
                    try {
                        var trigger = document.querySelector(showSelector);
                        if (trigger) trigger.style.display = '';
                    } catch (e) { /* ignore invalid selector */ }
                }
            } catch (e) {
                console.error('cancelZone error', e);
            }
        }
    </script>

<!-- Diagnostic & unblock script: détecte les overlays couvrant la page et les rend non bloquants -->
<script>
(function(){
    function parseZIndex(v){
        var i = parseInt(v,10);
        return isNaN(i) ? 0 : i;
    }
    function area(rect){
        if (!rect) return 0;
        return Math.max(0, rect.width) * Math.max(0, rect.height);
    }
    function detectAndUnblock(){
        try {
            var vpArea = window.innerWidth * window.innerHeight;
            var candidates = [];
            var all = document.querySelectorAll('body *');
            all.forEach(function(el){
                try {
                    var st = window.getComputedStyle(el);
                    if (!st) return;
                    var pos = st.position;
                    var zi = parseZIndex(st.zIndex);
                    if ((pos === 'fixed' || pos === 'absolute' || pos === 'sticky') && zi >= 1000) {
                        var r = el.getBoundingClientRect();
                        var a = area(r);
                        var coverage = a / vpArea;
                        candidates.push({el: el, z: zi, rect: r, coverage: coverage, pos: pos});
                    }
                } catch(e){ /* ignore computed style failures */ }
            });

            if (candidates.length === 0) {
                console.log('[Diagnose] Aucun overlay suspect détecté (z-index >= 1000).');
            } else {
                console.warn('[Diagnose] Overlays suspects trouvés (z-index>=1000):', candidates.length);
            }

            // Whitelist: autoriser header, footer, et la popup-content
            function isWhitelisted(el) {
                if (!el) return false;
                if (el.id === 'statusPopup') return true;
                if (el.classList && el.classList.contains('status-popup-content')) return true;
                if (el.tagName && (el.tagName.toLowerCase() === 'header' || el.tagName.toLowerCase() === 'footer')) return true;
                return false;
            }

            // Désactiver pointer-events pour tous les candidats non whitelistés
            candidates.forEach(function(c){
                try {
                    if (isWhitelisted(c.el)) {
                        console.log('[Diagnose] overlay whitelisted, skip', c.el, 'z=', c.z);
                        return;
                    }
                    // Add outline for visibility
                    try { c.el.style.outline = '3px dashed rgba(255,0,0,0.6)'; } catch(e){}
                    // force pointer-events none
                    try { c.el.style.pointerEvents = 'none'; } catch(e){}
                    console.warn('[Diagnose] Disabled pointer-events on overlay', c.el, 'z=', c.z, 'coverage=', (c.coverage*100).toFixed(1)+'%');
                } catch(e) { console.error('[Diagnose] error handling candidate', e); }
            });

            // After modifications, log what element is at the center of a sample button (if present)
            var btn = document.querySelector('.btn-action');
            if (btn) {
                var r = btn.getBoundingClientRect();
                var cx = Math.round(r.left + r.width/2);
                var cy = Math.round(r.top + r.height/2);
                var topEl = document.elementFromPoint(cx, cy);
                console.log('[Diagnose] elementFromPoint at btn center after unblock:', topEl);
            }

        } catch (e) {
            console.error('[Diagnose] erreur detectAndUnblock', e);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', detectAndUnblock);
    } else {
        detectAndUnblock();
    }
})();
</script>
</body>
</html>
