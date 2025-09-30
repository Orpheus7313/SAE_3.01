<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<header class="header">
    <div class="logo-section">
        <img src="../../images/UPHF_logo.svg (1).png" width="100" alt="logo UPHF">
    </div>
    <nav class="nav-tabs">
        <a href="../php/accueil.php" class="nav-tab ">Accueil</a>
        <a href="../php/depot.php" class="nav-tab ">Dépôt justificatif</a>
        <a href="../php/historique.php" class="nav-tab">Historique d'absence</a>
        <a href="../php/connexion.php" class="nav-tab active">Connexion</a>
    </nav>
</header>

<main class="main-content">
    <section class="connexion-section">

        <div class="form-group">
            <label for="identifiant" class="form-connexion">identifiant</label>
            <textarea id="identifiant" name="identifiant" class="form-textarea" placeholder="Entrez votre identifiant"></textarea>
        </div>

        <div class="form-group">
            <label for="Password" class="form-connexion">Password</label>
            <textarea id="Password" name="Password" class="form-textarea" placeholder="Entrez votre mot de passe"></textarea>
        </div>
        <div class="mdc-text-field-helper-line caps-warn">
            <div
                class="mdc-text-field-helper-text mdc-text-field-helper-text--persistent mdc-text-field-helper-text--validation-msg text-danger">
                <span>La touche Verr Maj est activée !</span>
            </div>
        </div>
    </section>
</main>

<footer class="footer">
    <div><a href="https://www.uphf.fr/contacts-uphf">Contacts</a></div>
    <div class="footer-copyright">Copyright © 2025 UPHF Maubeuge.</div>
</footer>
</body>
</html>