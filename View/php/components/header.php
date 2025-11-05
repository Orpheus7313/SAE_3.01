<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
$role = $_SESSION['role'] ?? null;
$identifiant = $_SESSION['identifiant'] ?? null;
?>
<header class="header">
    <div class="header-wrapper">
        <a href="../php/accueil.php" class="logo-section">
            <img src="../../images/UPHF_logo.svg (1).png" alt="logo UPHF">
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
            <?php if ($identifiant): ?>
                <span><?= htmlspecialchars($identifiant) ?></span>
                <a href="../php/connexion.php">Mon compte</a>
                <a href="../php/deconnexion.php" class="btn-secondary">Déconnexion</a>
            <?php else: ?>
                <a href="../php/connexion.php" class="btn-primary">Connexion</a>
            <?php endif; ?>
        </div>
    </div>
</header>