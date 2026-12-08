<?php
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$values = $values ?? ['nom' => '', 'prenom' => '', 'email' => '', 'langue' => 'fr', 'notifications' => 1];
$profileError = $profileError ?? null;
$passwordError = $passwordError ?? null;
$flashes = $flashes ?? [];
$csrf = $csrf ?? '';
$nonce = $nonce ?? '';
$dashboardUrl = $dashboardUrl ?? BASE_URL . '/';
$mailDev = $mailDev ?? false;
$emailVerifie = (int) ($user['email_verifie'] ?? 0) === 1;
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon profil - CampusFlow</title>
</head>

<body>
    <main>
        <h1>Mon profil</h1>

        <?php foreach ($flashes as $flash): ?>
            <p role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>">
                <?= $escape((string) $flash['message']) ?>
            </p>
        <?php endforeach; ?>

        <p>Rôle :
            <?= $escape((string) $user['role']) ?>
        </p>
        <p>
            Adresse e-mail :
            <?= $emailVerifie ? 'vérifiée' : 'non vérifiée' ?>
        </p>

        <?php if (!$emailVerifie && $mailDev): ?>
            <p>
                <a href="<?= $escape(BASE_URL . '/boite-mail') ?>">Ouvrir la boîte mail de développement</a>
            </p>
        <?php endif; ?>

        <h2>Informations et préférences</h2>

        <?php if ($profileError !== null): ?>
            <p role="alert">
                <?= $escape($profileError) ?>
            </p>
        <?php endif; ?>

        <form method="post" action="<?= $escape(BASE_URL . '/profil') ?>" data-once>
            <input type="hidden" name="_token" value="<?= $escape($csrf) ?>">

            <div>
                <label for="nom">Nom</label>
                <input type="text" id="nom" name="nom" value="<?= $escape((string) $values['nom']) ?>"
                    autocomplete="family-name" required>
            </div>

            <div>
                <label for="prenom">Prénom</label>
                <input type="text" id="prenom" name="prenom" value="<?= $escape((string) $values['prenom']) ?>"
                    autocomplete="given-name" required>
            </div>

            <div>
                <label for="email">Adresse e-mail</label>
                <input type="email" id="email" name="email" value="<?= $escape((string) $values['email']) ?>"
                    autocomplete="email" required>
            </div>

            <div>
                <label for="langue">Langue</label>
                <select id="langue" name="langue">
                    <option value="fr" <?= $values['langue'] === 'fr' ? 'selected' : '' ?>>Français</option>
                    <option value="en" <?= $values['langue'] === 'en' ? 'selected' : '' ?>>English</option>
                </select>
            </div>

            <div>
                <label>
                    <input type="checkbox" name="notifications" value="1" <?= (int) $values['notifications'] === 1 ? 'checked' : '' ?>>
                    Recevoir les notifications
                </label>
            </div>

            <button type="submit" data-loading="Enregistrement...">Enregistrer</button>
        </form>

        <h2>Changer de mot de passe</h2>

        <?php if ($passwordError !== null): ?>
            <p role="alert">
                <?= $escape($passwordError) ?>
            </p>
        <?php endif; ?>

        <form method="post" action="<?= $escape(BASE_URL . '/profil-mot-de-passe') ?>" data-once>
            <input type="hidden" name="_token" value="<?= $escape($csrf) ?>">

            <div>
                <label for="mot_de_passe_actuel">Mot de passe actuel</label>
                <input type="password" id="mot_de_passe_actuel" name="mot_de_passe_actuel"
                    autocomplete="current-password" required>
            </div>

            <div>
                <label for="nouveau_mot_de_passe">Nouveau mot de passe</label>
                <input type="password" id="nouveau_mot_de_passe" name="nouveau_mot_de_passe" autocomplete="new-password"
                    minlength="8" required>
            </div>

            <div>
                <label for="confirmation">Confirmation</label>
                <input type="password" id="confirmation" name="confirmation" autocomplete="new-password" minlength="8"
                    required>
            </div>

            <button type="submit" data-loading="Modification...">Modifier le mot de passe</button>
        </form>

        <p><a href="<?= $escape($dashboardUrl) ?>">Retour à mon espace</a></p>
    </main>

    <script src="<?= $escape(BASE_URL . '/js/forms.js') ?>" nonce="<?= $escape($nonce) ?>" defer></script>
</body>

</html>