<?php
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$nomComplet = trim((string) $user['prenom'] . ' ' . (string) $user['nom']);
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espace administrateur - CampusFlow</title>
</head>

<body>
    <main>
        <h1>Espace administrateur</h1>
        <p>Bonjour
            <?= $escape($nomComplet) ?>.
        </p>
        <p>Rôle : administrateur</p>
        <p>Adresse e-mail :
            <?= $escape((string) $user['email']) ?>
        </p>

        <form method="post" action="<?= $escape(BASE_URL . '/deconnexion') ?>">
            <button type="submit">Se déconnecter</button>
        </form>
    </main>
</body>

</html>