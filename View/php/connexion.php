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

        <div class="fr-password">
            <label class="fr-password__label fr-label" for="password-connexion-input">
                Mot de passe
            </label>
            <div class="fr-input-wrap">
                <input class="fr-password__input fr-input" autocapitalize="off" autocorrect="off" aria-describedby="password-connexion-input-messages" aria-required="true" name="password" autocomplete="current-password" id="password-connexion-input" type="password">
            </div>
            <div class="fr-messages-group" id="password-connexion-input-messages" aria-live="polite">
            </div>
            <div class="fr-password__checkbox fr-checkbox-group fr-checkbox-group--sm">
                <input aria-label="Afficher le mot de passe" id="password-connexion-show" type="checkbox">
                <label class="fr--password__checkbox fr-label" for="password-connexion-show">
                    Afficher
                </label>
            </div>
            <p>
                <a href="https://sesame.uphf.fr/identifiants.html" class="fr-link">Mot de passe oublié ?</a>
            </p>
        </div>
        <div class="mdc-text-field-helper-line caps-warn">
            <div
                class="mdc-text-field-helper-text mdc-text-field-helper-text--persistent mdc-text-field-helper-text--validation-msg text-danger">
                <span>La touche Verr Maj est activée !</span> //ajouter css span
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