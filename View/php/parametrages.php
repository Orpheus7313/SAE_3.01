<?php
include_once __DIR__ . '/../../Representation/utils/verify_connexion.php';
include_once __DIR__ . '/../../Model/Bdd.php';
require_once __DIR__ . '/../../Representation/logger.php';


if ($_SESSION['role'] !== 'ENSEIGNANT_RESPONSABLE') {
    die('Accès interdit');
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['nom_motif'])) {
    $nom = trim($_POST['nom_motif']);
    $stmt = $pdo->prepare("INSERT INTO motifs (nom) VALUES (:nom)");
    if ($stmt->execute(['nom' => $nom])) {
        $message = "Motif ajouté avec succès !";
    } else {
        $message = "Erreur lors de l'ajout.";
    }
}
logAction($pdo, 'Parametrages','Modification motifs');

?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Paramétrages - Université Polytechnique</title>
    <link rel="stylesheet" href="/View/css/global.css">
    <link rel="stylesheet" href="/View/css/parametrages.css">
    <script src="/View/js/activePage.js"></script>
</head>
<body>
<?php include_once(__DIR__ . '/components/header.php') ?>
<main class="main-content">
    <h1 class="page-title">Paramétrages</h1>

    <section class="param-section">
        <h2>Paramètres généraux</h2>

        <h3> Ajouter un motif pour les justificatifs </h3>
        <?php if ($message): ?>
            <p class="message"><?= htmlspecialchars($message) ?></p>
        <?php endif; ?>
        <form method="POST" action="">
            <label for="nom_motif"> Motif : </label>
            <input type="text" id="nom_motif" name="nom_motif" required>
            <button type="submit" class="btn-primary">Ajouter</button>
        </form>

        <h3> Ajouter un motif pour les commentaires </h3>
        <?php if ($message): ?>
            <p class="message"><?= htmlspecialchars($message) ?></p>
        <?php endif; ?>
        <form method="POST" action="">
            <label for="nom_motif"> Motif : </label>
            <input type="text" id="nom_motif" name="nom_motif" required>
            <button type="submit" class="btn-primary">Ajouter</button>
        </form>

    </section>
</main>

<?php include_once(__DIR__ . '/components/footer.php') ?>

</body>
</html>
    <script src="/View/js/parametrages.js"></script>
</html>


