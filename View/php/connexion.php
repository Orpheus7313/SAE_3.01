<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UPHF Login</title>
    <link rel="stylesheet" href="/View/css/login.css">
</head>
<body>
<script src="/View/js/activePage.js"></script>

<div class="container">
    <div class="content">
        <div class="form-container">
            <div class="form-header">
                <h1>Bienvenue </h1>
                <p>Connectez-vous </p>
            </div>

            <form class="login-form" action="../../Representation/login.php" method="post">
                <div class="form-group">
                    <label for="username">Utilisateur</label>
                    <input value="matt"
                           type="text"
                           id="username"
                           name="username"
                           placeholder="Nom d'utilisateur*"
                           required
                           autocomplete="username"
                    >
                </div>

                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Mot de passe*"
                            required
                    >
                </div>
                <button type="submit" class="btn-primary">Se connecter</button>
            </form>
        </div>
        <div class="logo-container">
            <img src="../../images/UPHF_logo.png" alt="UPHF logo" class="logo">
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    try {
        var params = new URLSearchParams(window.location.search);
        if (params.get('timeout') === '1') {

            alert('Vous avez été déconnecté pour cause d\'inactivité.');
            params.delete('timeout');
            var newQuery = params.toString();
            var newUrl = window.location.pathname + (newQuery ? '?' + newQuery : '');
            window.history.replaceState(null, '', newUrl);
        }
    } catch (e) {
        console.error('Erreur lors de la gestion du timeout de session :', e);
    }
});
</script>
</body>
</html>