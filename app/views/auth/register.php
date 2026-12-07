<?php
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$old = $old ?? ['nom' => '', 'prenom' => '', 'email' => ''];
$flashes = $flashes ?? [];
$csrf = $csrf ?? '';
$nonce = $nonce ?? '';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - CampusFlow</title>
</head>

<body>
    <main>
        <h1>Créer un compte CampusFlow</h1>

        <?php foreach ($flashes as $flash): ?>
            <p role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>">
                <?= $escape((string) $flash['message']) ?>
            </p>
        <?php endforeach; ?>

        <?php if ($error !== null): ?>
            <p role="alert"><?= $escape($error) ?></p>
        <?php endif; ?>

        <form method="post" action="<?= $escape(BASE_URL . '/inscription') ?>" data-once>
            <input type="hidden" name="_token" value="<?= $escape($csrf) ?>">

            <div>
                <label for="nom">Nom</label>
                <input type="text" id="nom" name="nom" value="<?= $escape((string) $old['nom']) ?>"
                    autocomplete="family-name" required autofocus>
            </div>

            <div>
                <label for="prenom">Prénom</label>
                <input type="text" id="prenom" name="prenom" value="<?= $escape((string) $old['prenom']) ?>"
                    autocomplete="given-name" required>
            </div>

            <div>
                <label for="email">Adresse e-mail</label>
                <input type="email" id="email" name="email" value="<?= $escape((string) $old['email']) ?>"
                    autocomplete="email" required>
            </div>

            <div>
                <label for="mot_de_passe">Mot de passe</label>
                <input type="password" id="mot_de_passe" name="mot_de_passe" autocomplete="new-password" minlength="8"
                    required>
            </div>

            <div>
                <label for="confirmation">Confirmation du mot de passe</label>
                <input type="password" id="confirmation" name="confirmation" autocomplete="new-password" minlength="8"
                    required>
            </div>

            <button type="submit" data-loading="Inscription...">Créer mon compte</button>
        </form>

        <p>Déjà un compte ? <a href="<?= $escape(BASE_URL . '/connexion') ?>">Se connecter</a></p>
    </main>

    <script src="<?= $escape(BASE_URL . '/js/forms.js') ?>" nonce="<?= $escape($nonce) ?>" defer></script>
</body>

</html>