<?php
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$flashes = $flashes ?? [];
$csrf = $csrf ?? '';
$nonce = $nonce ?? '';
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

        <?php foreach ($flashes as $flash): ?>
            <p role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>">
                <?= $escape((string) $flash['message']) ?>
            </p>
        <?php endforeach; ?>

        <?php if ($error !== null): ?>
            <p role="alert"><?= $escape($error) ?></p>
        <?php endif; ?>

        <form method="post" action="<?= $escape(BASE_URL . '/connexion') ?>" data-once>
            <input type="hidden" name="_token" value="<?= $escape($csrf) ?>">

            <div>
                <label for="email">Adresse e-mail</label>
                <input type="email" id="email" name="email" value="<?= $escape($email) ?>" autocomplete="email" required
                    autofocus>
            </div>

            <div>
                <label for="mot_de_passe">Mot de passe</label>
                <input type="password" id="mot_de_passe" name="mot_de_passe" autocomplete="current-password" required>
            </div>

            <button type="submit" data-loading="Connexion...">Se connecter</button>
        </form>
        <p><a href="<?= $escape(BASE_URL . '/mot-de-passe-oublie') ?>">Mot de passe oublié ?</a></p>
        <p>Pas encore de compte ? <a href="<?= $escape(BASE_URL . '/inscription') ?>">Créer un compte</a></p>
    </main>

    <script src="<?= $escape(BASE_URL . '/js/forms.js') ?>" nonce="<?= $escape($nonce) ?>" defer></script>
</body>

</html>