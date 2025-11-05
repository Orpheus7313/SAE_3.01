<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Test Envoi de Mail</title>
</head>
<body>
<h2>Formulaire de test - Envoi demail avec PHPMailer</h2>
<form method="POST" action="MailJustificatif.php">
    <label>Nom :</label><br>
    <input type="text" name="name" required><br><br>

    <label>Email :</label><br>
    <input type="email" name="email" required><br><br>

    <label>Sujet :</label><br>
    <input type="text" name="subject" required><br><br>

    <label>Message :</label><br>
    <textarea name="message" rows="5" cols="40" required></textarea><br><br>

    <button type="submit">Envoyer</button>
</form>
</body>
</html>
