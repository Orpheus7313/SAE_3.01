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
        <a href="../php/accueil.php" class="nav-tab">Accueil</a>
        <a href="../php/depot.php" class="nav-tab">Dépôt justificatif</a>
        <a href="../php/historique.php" class="nav-tab">Historique</a>
        <a href="../php/connexion.php" class="nav-tab active">Connexion</a>
    </nav>
</header>

<main class="main-content">
    <section class="connexion-section">
        <h1 class="page-title">Connexion</h1>

        <form action="../php/traitement_connexion.php" method="POST" class="form-connexion">

            <div class="form-group">
                <label for="email" class="form-label">Adresse e-mail</label>
                <input type="email" id="email" name="email" class="form-input" required>
            </div>

            <div class="form-group">
                <label for="motdepasse" class="form-label">Mot de passe</label>
                <input type="password" id="motdepasse" name="motdepasse" class="form-input" required>

                <div class="fr-password__checkbox">
                    <input type="checkbox" id="afficher-mdp" onclick="togglePassword()">
                    <label for="afficher-mdp">Afficher le mot de passe</label>
                </div>

                <p><a href="https://sesame.uphf.fr/identifiants.html">Mot de passe oublié ?</a></p>
            </div>

            <div class="mdc-text-field-helper-line caps-warn" style="display:none;">
                <div class="mdc-text-field-helper-text text-danger">
                    <span>La touche Verr Maj est activée !</span>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Se connecter</button>
                <button type="reset" class="btn btn-secondary">Annuler</button>
            </div>
        </form>
    </section>
</main>

<footer class="footer">
    <div><a href="https://www.uphf.fr/contacts-uphf">Contacts</a></div>
    <div class="footer-copyright">© 2025 UPHF Maubeuge</div>
</footer>

<script>
    function togglePassword() {
        const mdp = document.getElementById("motdepasse");
        mdp.type = (mdp.type === "password") ? "text" : "password";
    }

    const inputMdp = document.getElementById("motdepasse");
    const capsWarn = document.querySelector(".caps-warn");

    inputMdp.addEventListener("keyup", function (e) {
        if (e.getModifierState("CapsLock")) {
            capsWarn.style.display = "block";
        } else {
            capsWarn.style.display = "none";
        }
    });
</script>

</body>
</html>
