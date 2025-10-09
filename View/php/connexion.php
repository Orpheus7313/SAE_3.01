<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UPHF Login</title>
    <link rel="stylesheet" href="../css/login.css">
</head>
<body>
<div class="container">
    <div class="content">
        <div class="form-container">
            <div class="form-header">
                <h1>Bienvenue </h1>
                <p>connecter vous </p>
            </div>

            <form class="login-form" action="../../Representation/JustificatifPresenter.php" method="post">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input value="matt"
                            type="text"
                            id="username"
                            name="username"
                            placeholder="Nom d'utilisateur"
                            required
                    >
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input
                            value="matt"
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Mot de passe"
                            required
                    >
                </div>
                <button type="submit" class="btn-primary">Se connecter</button>
            </form>
        </div>

        <!-- Logo -->
        <div class="logo-container">
            <img src="../../images/UPHF_logo.svg (1).png" alt="UPHF logo" class="logo">
        </div>
    </div>
</div>
<footer class="footer">
    <div><a href="https://www.uphf.fr/contacts-uphf">Contacts</a></div>
    <div class="footer-copyright">Copyright © 2025 UPHF Maubeuge.</div>
</footer>
</body>
</html>