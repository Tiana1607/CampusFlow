<?php
/** @var array<string, mixed>|\flight\util\Collection $user */
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$nomComplet = trim((string) $user['prenom'] . ' ' . (string) $user['nom']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accueil - CampusFlow</title>
</head>
<body>
    <main>
        <h1>Bienvenue sur CampusFlow</h1>

        <p>Bonjour <?= $escape($nomComplet) ?>.</p>
        <p>Vous êtes connecté avec l'adresse <?= $escape((string) $user['email']) ?>.</p>

        <form method="post" action="<?= $escape(BASE_URL . '/logout') ?>">
            <button type="submit">Se déconnecter</button>
        </form>
    </main>
</body>
</html>
