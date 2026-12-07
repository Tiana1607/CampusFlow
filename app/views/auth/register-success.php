<?php
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Compte créé - CampusFlow</title>
</head>

<body>
    <main>
        <h1>Compte créé</h1>

        <p>Votre compte a bien été créé avec l'adresse
            <?= $escape($email) ?>.
        </p>
        <p>Un e-mail de vérification doit être confirmé. En développement, utilisez ce lien :</p>

        <p>
            <a href="<?= $escape($link) ?>">
                <?= $escape($link) ?>
            </a>
        </p>

        <p><a href="<?= $escape(BASE_URL . '/connexion') ?>">Aller à la connexion</a></p>
    </main>
</body>

</html>