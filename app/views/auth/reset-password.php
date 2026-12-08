<?php
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$valid = $valid ?? false;
$error = $error ?? null;
$token = $token ?? '';
$flashes = $flashes ?? [];
$csrf = $csrf ?? '';
$nonce = $nonce ?? '';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouveau mot de passe - CampusFlow</title>
</head>

<body>
    <main>
        <h1>Nouveau mot de passe</h1>

        <?php foreach ($flashes as $flash): ?>
            <p role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>">
                <?= $escape((string) $flash['message']) ?>
            </p>
        <?php endforeach; ?>

        <?php if ($error !== null): ?>
            <p role="alert">
                <?= $escape($error) ?>
            </p>
        <?php endif; ?>

        <?php if (!$valid): ?>
            <p role="alert">Ce lien de réinitialisation est invalide ou expiré.</p>
            <p><a href="<?= $escape(BASE_URL . '/mot-de-passe-oublie') ?>">Demander un nouveau lien</a></p>
        <?php else: ?>
            <form method="post" action="<?= $escape(BASE_URL . '/reinitialiser-mot-de-passe') ?>" data-once>
                <input type="hidden" name="_token" value="<?= $escape($csrf) ?>">
                <input type="hidden" name="token" value="<?= $escape((string) $token) ?>">

                <div>
                    <label for="mot_de_passe">Nouveau mot de passe</label>
                    <input type="password" id="mot_de_passe" name="mot_de_passe" autocomplete="new-password" minlength="8"
                        required autofocus>
                </div>

                <div>
                    <label for="confirmation">Confirmation du mot de passe</label>
                    <input type="password" id="confirmation" name="confirmation" autocomplete="new-password" minlength="8"
                        required>
                </div>

                <button type="submit" data-loading="Enregistrement...">Enregistrer</button>
            </form>

            <p><a href="<?= $escape(BASE_URL . '/connexion') ?>">Retour à la connexion</a></p>
        <?php endif; ?>
    </main>

    <?php if ($valid): ?>
        <script src="<?= $escape(BASE_URL . '/js/forms.js') ?>" nonce="<?= $escape($nonce) ?>" defer></script>
    <?php endif; ?>
</body>

</html>