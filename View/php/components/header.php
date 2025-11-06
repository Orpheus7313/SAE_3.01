<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$role = $_SESSION['role'];
if(!isset($_COOKIE["Session"])){
    header('Location: ../php/connexion.php');
}
?>
<header class="header">
    <div class="logo-section">
        <img src="../../images/UPHF_logo.svg (1).png" width="100" alt="logo UPHF">
    </div>
    <nav class="nav-tabs">
        <?php if ($role === 'ENSEIGNANT_RESPONSABLE'): ?>
            <a href="../php/accueil.php" class="nav-tab">Accueil</a>
            <a href="../php/traiter_justificatifs.php" class="nav-tab">Traiter justifs</a>
            <a href="../php/historiqueRP.php" class="nav-tab">Historique de décisions</a>
        <?php endif; ?>
        <?php if ($role === 'ETUDIANT'): ?>
            <a href="../php/accueil.php" class="nav-tab">Accueil</a>
            <a href="../php/depot.php" class="nav-tab">Dépôt justificatif</a>
            <a href="../php/historique.php" class="nav-tab">Historique d'absence</a>
        <?php endif; ?>
    </nav>
    <form method="post" style="display:inline"></form>
    <button name="action" value="logout" type="submit">Se déconnecter</button>


</header>