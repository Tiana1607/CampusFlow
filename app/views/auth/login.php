<?php
/** @var string|null $error */
/** @var string $email */
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - CampusFlow</title>
</head>
<body>
    <main>
        <h1>Connexion à CampusFlow</h1>

        <?php if ($error !== null): ?>
            <p role="alert"><?= $escape($error) ?></p>
        <?php endif; ?>

        <form method="post" action="<?= $escape(BASE_URL . '/login') ?>">
            <div>
                <label for="email">Adresse e-mail</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= $escape($email) ?>"
                    autocomplete="email"
                    required
                    autofocus
                >
            </div>

            <div>
                <label for="mot_de_passe">Mot de passe</label>
                <input
                    type="password"
                    id="mot_de_passe"
                    name="mot_de_passe"
                    autocomplete="current-password"
                    required
                >
            </div>

            <button type="submit">Se connecter</button>
        </form>
    </main>
</body>
</html>
