<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
$role = $_SESSION['role'] ?? null;
$prenom = $_SESSION['prenom'] ?? null;
?>
<header class="header">
    <div class="header-wrapper">
        <a href="../php/accueil.php" class="logo-section">
            <img src="/images/UPHF_logo.png" alt="logo UPHF">
        </a>

        <div class="nav-wrapper">
            <nav class="nav-tabs">
                <ul>
                    <?php if ($role === 'ENSEIGNANT_RESPONSABLE'): ?>
                        <li><a href="../php/accueil.php" class="nav-tab">Accueil</a></li>
                        <li><a href="../php/traiter_justificatifs.php" class="nav-tab">Traiter justifs</a></li>
                        <li><a href="../php/historiqueRP.php" class="nav-tab">Historique de décisions</a></li>
                    <?php endif; ?>
                    <?php if ($role === 'ETUDIANT'): ?>
                        <li><a href="../php/accueil.php" class="nav-tab">Accueil</a></li>
                        <li><a href="../php/depot.php" class="nav-tab">Dépôt justificatif</a></li>
                        <li><a href="../php/historique.php" class="nav-tab">Historique d'absence</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>

        <div class="user-info">
            <?php if ($prenom): ?>
                <span><?= htmlspecialchars($prenom) ?></span>
            <?php endif; ?>
<!--            <a href="../php/connexion.php" class="nav-tab">Mon compte</a>-->
            <a href="../php/connexion.php" class="nav-tab">Déconnexion</a>

            <form action="../../../Representation/logOut.php" method="POST" style="display:inline;">
                <input type="hidden" name="action" value="logout">
<!--                <button type="submit" class="btn-secondary_log">Déconnexion</button>-->
            </form>
        </div>
    </div>
</header>