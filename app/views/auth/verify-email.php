<?php
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$message = $message ?? 'Lien de vérification invalide ou expiré.';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vérification de l'e-mail - CampusFlow</title>
</head>

<body>
    <main>
        <h1>Vérification de l'adresse e-mail</h1>

        <p role="alert"><?= $escape($message) ?></p>

        <p><a href="<?= $escape(BASE_URL . '/connexion') ?>">Aller à la connexion</a></p>
    </main>
</body>

</html>