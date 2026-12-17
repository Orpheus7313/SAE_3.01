<?php
// View/php/eval_students.php
require_once __DIR__ . '/components/header.php';
?>
<div class="container">
    <h1>Étudiants absents pour le cours</h1>
    <?php if (empty($absents)): ?>
        <p>Aucun étudiant absent pour ce cours.</p>
    <?php else: ?>
        <table class="table">
            <thead><tr><th>INE/ID</th><th>Nom</th><th>Prénom</th><th>id_absence</th></tr></thead>
            <tbody>
            <?php foreach ($absents as $s): ?>
                <tr>
                    <td><?= htmlspecialchars($s['id_utilisateur']) ?></td>
                    <td><?= htmlspecialchars($s['nom']) ?></td>
                    <td><?= htmlspecialchars($s['prenom']) ?></td>
                    <td><?= htmlspecialchars($s['id_absence']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/components/footer.php';

