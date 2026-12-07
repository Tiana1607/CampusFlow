<?php
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$nomComplet = trim((string) $user['prenom'] . ' ' . (string) $user['nom']);
$flashes = $flashes ?? [];
$csrf = $csrf ?? '';
$nonce = $nonce ?? '';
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

        <?php foreach ($flashes as $flash): ?>
            <p role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>">
                <?= $escape((string) $flash['message']) ?>
            </p>
        <?php endforeach; ?>

        <p>Bonjour <?= $escape($nomComplet) ?>.</p>
        <p>Rôle : administrateur</p>
        <p>Adresse e-mail : <?= $escape((string) $user['email']) ?></p>

        <form method="post" action="<?= $escape(BASE_URL . '/deconnexion') ?>" data-once>
            <input type="hidden" name="_token" value="<?= $escape($csrf) ?>">
            <button type="submit" data-loading="Déconnexion...">Se déconnecter</button>
        </form>
    </main>

    <script src="<?= $escape(BASE_URL . '/js/forms.js') ?>" nonce="<?= $escape($nonce) ?>" defer></script>
</body>

</html>