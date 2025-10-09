<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Justificatif d'absence - Université Polytechnique</title>
    <link rel="stylesheet" href="../css/global.css">
    <link rel="stylesheet" href="../css/depotForm.css">
</head>
<body>
<header class="header">
    <div class="logo-section">
        <img src="../../images/UPHF_logo.svg (1).png" width="100" alt="logo UPHF">
    </div>
    <nav class="nav-tabs">
        <a href="../php/accueil.php" class="nav-tab">Accueil</a>
        <a href="../php/depot.php" class="nav-tab active">Dépôt justificatif</a>
        <a href="../php/historique.php" class="nav-tab">Historique d'absence</a>
        <a href="../php/connexion.php" class="nav-tab">Connexion</a>
    </nav>
</header>

<main class="main-content">
    <h1 class="page-title">Justificatif d'absence</h1>

    <form id="absence-form" enctype="multipart/form-data" method="post" action="upload_justificatif.php">
        <div class="datetime-input">
            <label for="start-date" class="form-label">Date et heure de début de l'absence :</label>
            <input type="datetime-local" id="start-date" name="start-date" class="form-input" required>
        </div>

        <div class="datetime-input">
            <label for="end-date" class="form-label">Date et heure de fin de l'absence :</label>
                <input type="datetime-local" id="end-date" name="end-date" class="form-input" required>
        </div>

        <div class="form-group">
            <label for="motif" class="form-label">Motif :</label>
            <select id="motif" name="motif" class="form-select" required>
                <option value="">Sélectionner un motif...</option>
                <option value="certificat-medical">Certificat médical</option>
                <option value="probleme-transport">Problème transport</option>
                <option value="convocation-permis">Convocation permis</option>
                <option value="probleme-personnel">Problème personnel</option>
                <option value="autre">Autre</option>
            </select>
        </div>

        <div class="form-group">
            <label for="commentaire" class="form-label">Commentaire :</label>
            <textarea id="commentaire" name="commentaire" class="form-textarea" placeholder="Veuillez préciser les détails de votre absence..."></textarea>
        </div>

        <div class="file-upload-section">
            <input type="file" id="file-upload" name="file-upload" style="display: none;" multiple>
            <label for="file-upload" class="file-upload-btn">Ajouter une pièce jointe</label>
            <div class="uploaded-files" id="uploaded-files"> </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Envoyer</button>
            <button type="button" class="btn btn-secondary" onclick="resetForm()">Annuler</button>
        </div>
    </form>
</main>

<footer class="footer">
    <div><a href="https://www.uphf.fr/contacts-uphf">Contacts</a></div>
    <div class="footer-copyright">Copyright © 2025 UPHF Maubeuge.</div>
</footer>

<script>
    document.getElementById('file-upload').addEventListener('change', function() {
        var fileInput = document.getElementById('file-upload');
        var uploadedFiles = document.getElementById('uploaded-files');
        var files = fileInput.files;
        if (files.length > 0) {
            let fileNames = [];
            for (let i = 0; i < files.length; i++) {
                fileNames.push(files[i].name);
            }
            uploadedFiles.textContent = "Pièces ajoutées : " + fileNames.join(', ');
        } else {
            uploadedFiles.textContent = "Pièces ajoutées : ";
        }
    });
</script>

</body>
</html>
