<?php
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$sent = $sent ?? false;
$error = $error ?? null;
$email = $email ?? '';
$flashes = $flashes ?? [];
$csrf = $csrf ?? '';
$nonce = $nonce ?? '';
$mailDev = $mailDev ?? false;
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mot de passe oublié - CampusFlow</title>
</head>

<body>
    <main>
        <h1>Mot de passe oublié</h1>

        <?php foreach ($flashes as $flash): ?>
            <p role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>">
                <?= $escape((string) $flash['message']) ?>
            </p>
        <?php endforeach; ?>

        <?php if ($sent): ?>
            <p role="status">Si un compte existe avec cette adresse, un lien de réinitialisation a été généré.</p>

            <?php if ($mailDev): ?>
                <p><a href="<?= $escape(BASE_URL . '/boite-mail') ?>">Ouvrir la boîte mail de développement</a></p>
            <?php endif; ?>

            <p><a href="<?= $escape(BASE_URL . '/connexion') ?>">Retour à la connexion</a></p>
        <?php else: ?>
            <?php if ($error !== null): ?>
                <p role="alert">
                    <?= $escape($error) ?>
                </p>
            <?php endif; ?>

            <form method="post" action="<?= $escape(BASE_URL . '/mot-de-passe-oublie') ?>" data-once>
                <input type="hidden" name="_token" value="<?= $escape($csrf) ?>">

                <div>
                    <label for="email">Adresse e-mail</label>
                    <input type="email" id="email" name="email" value="<?= $escape((string) $email) ?>" autocomplete="email"
                        required autofocus>
                </div>

                <button type="submit" data-loading="Envoi...">Recevoir un lien</button>
            </form>

            <p><a href="<?= $escape(BASE_URL . '/connexion') ?>">Retour à la connexion</a></p>
        <?php endif; ?>
    </main>

    <?php if (!$sent): ?>
        <script src="<?= $escape(BASE_URL . '/js/forms.js') ?>" nonce="<?= $escape($nonce) ?>" defer></script>
    <?php endif; ?>
</body>

</html>