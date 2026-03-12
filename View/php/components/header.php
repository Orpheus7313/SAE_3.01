<?php
$role = $_SESSION['role'] ?? null;
$prenom = $_SESSION['prenom'] ?? null;
require (__DIR__ . '/../../../Representation/utils/verify_connexion.php');
// Provide a lightweight fallback for asset() so views can be included directly during development/tests.
if (!function_exists('asset')) {
    function asset(string $path): string {
        $base = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
        $p = ltrim($path, '/');
        return $base . '?asset=' . urlencode($p);
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portail Étudiant</title>
    <link rel="stylesheet" href="/View/css/global.css">
    <?php
    // Permettre aux vues d'ajouter des CSS supplémentaires en définissant $extra_css = ['/path/to/file.css', ...]
    if (!empty($extra_css) && is_array($extra_css)) {
        foreach ($extra_css as $cssFile) {
            $href = htmlspecialchars((string)$cssFile, ENT_QUOTES, 'UTF-8');
            echo "    <link rel=\"stylesheet\" href=\"$href\">\n";
        }
    }
    ?>
    <meta name="csrf-token" content="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
    <style>
        .reglement-text ul li {
            padding: 6px 0;
        }
    </style>
</head>
<header class="header">
    <div class="header-wrapper">
        <!-- lien relatif vers la page d'accueil (depuis View/php) et image depuis le dossier images à la racine -->
        <a href="/accueil" class="logo-section">
            <img src="/images/UPHF_logo.png" alt="logo UPHF">
        </a>

        <div class="nav-wrapper">
            <nav class="nav-tabs">
                <ul>
                    <?php if ($role === 'ENSEIGNANT_RESPONSABLE'): ?>
                        <li><a href="/accueil" class="nav-tab">Accueil</a></li>
                        <li><a href="/rep/TraiterJustif.php" class="nav-tab">Traitements justificatifs</a></li>
                        <li><a href="/rep/HistoRP.php" class="nav-tab">Historique de décisions</a></li>
                        <li><a href="/rep/EvalStats.php" class="nav-tab">Rattrapages</a></li>
                    <?php endif; ?>
                    <?php if ($role === 'ETUDIANT'): ?>
                        <li><a href="/accueil" class="nav-tab">Accueil</a></li>
                        <li><a href="/rep/depot.php" class="nav-tab">Dépôt justificatif</a></li>
                        <!-- lien relatif vers Representation (depuis View/php) -->
                        <li><a href="/rep/HistoAbsence.php" class="nav-tab">Historique d'absences</a></li>
                    <?php endif; ?>
                    <?php if ($role === 'ENSEIGNANT'): ?>
                        <li><a href="/accueil" class="nav-tab">Accueil</a></li>
                        <li><a href="/rep/HistoRP.php" class="nav-tab">Historique d'absence</a></li>
                    <?php endif; ?>
                    <?php if ($role === 'SECRETAIRE'): ?>
                        <li><a href="/accueil" class="nav-tab">Accueil</a></li>
                        <li><a href="/depotSec" class="nav-tab">Dépôt des absences</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>

        <div class="user-info">
            <?php if ($prenom): ?>
                <span><?= htmlspecialchars($prenom) ?></span>
            <?php endif; ?>


            <!-- action de déconnexion relative depuis View/php -->
            <form action="/rep/logOut.php" method="POST" style="display:inline;">

              <button type="submit" class="btn-secondary_log" value="logout" name="btn">Déconnexion</button>
            </form>
        </div>
    </div>
</header>

<script>
// Intercepte les clics sur les liens vers Details.php?id=... ou Details.php?justif_id=... et fait un POST à la place
(function(){
    function parseDetailsParam(href) {
        if (!href) return null;
        try {
            // resolve relative URLs against the current document base
            var url = new URL(href, document.baseURI);
            var pathname = url.pathname || '';
            // normalize trailing slashes
            if (!pathname.endsWith('Details.php')) return null;
            if (url.searchParams.has('id')) return {name: 'id', value: url.searchParams.get('id')};
            if (url.searchParams.has('justif_id')) return {name: 'justif_id', value: url.searchParams.get('justif_id')};
            return null;
        } catch (e) {
            return null;
        }
    }

    document.addEventListener('click', function (ev) {
        var a = ev.target.closest('a');
        if (!a) return;
        var href = a.getAttribute('href');
        var param = parseDetailsParam(href);
        if (!param) return;
        ev.preventDefault();
        // build form
        var f = document.createElement('form');
        f.method = 'POST';
        f.action = '/rep/Details';
        f.style.display = 'none';
        var i = document.createElement('input');
        i.type = 'hidden';
        i.name = param.name;
        i.value = param.value;
        f.appendChild(i);
        // attach csrf if present in meta
        var csrf = document.querySelector('meta[name="csrf-token"]');
        if (csrf && csrf.content) {
            var c = document.createElement('input');
            c.type = 'hidden';
            c.name = 'csrf_token';
            c.value = csrf.content;
            f.appendChild(c);
        }
        document.body.appendChild(f);
        f.submit();
    }, false);
})();
</script>
