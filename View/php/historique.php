<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historique d'absence - Université Polytechnique</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<header class="header">
    <div class="logo-section">
        <div class="logo">🎓</div>
        <div>
            <div class="university-name">Université Polytechnique</div>
            <div class="university-subtitle">HAUTS-DE-FRANCE</div>
        </div>
    </div>
    <nav class="nav-tabs">
        <a href="../php/accueil.php" class="nav-tab">Accueil</a>
        <a href="../php/depot.php" class="nav-tab">Dépôt justificatif</a>
        <a href="../php/historique.php" class="nav-tab active">Historique d'absence</a>
        <a href="../php/connexion.php" class="nav-tab">Connexion</a>
    </nav>
</header>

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

        </table>
    </div>

    <div class="pagination">
        <a href="#" class="pagination-btn active">1</a>
        <a href="#" class="pagination-btn">2</a>
        <a href="#" class="pagination-btn">3</a>
        <a href="#" class="pagination-btn">4</a>
    </div>
</main>

<footer class="footer">
    <div><a href="#">Contacts (hyperlien)</a></div>
    <div class="footer-copyright">Copyright © 2025 UPHF Maubeuge.</div>
</footer>


</body>
</html>
