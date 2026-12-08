<?php
/**
 * Écran de connexion.
 *
 * Variables fournies par AuthController :
 * - $error : message d'erreur éventuel
 * - $email : adresse saisie
 */
$error = $error ?? null;
$email = (string) ($email ?? '');
$pageTitle = 'Connexion';

ob_start();
?>
<section class="auth-card" aria-labelledby="login-title">
  <span class="auth-card__eyebrow"><?= icon('graduation') ?> CampusFlow</span>
  <h1 class="auth-card__title" id="login-title">Connexion à votre espace</h1>
  <p class="auth-card__sub">Retrouvez vos annonces, vos événements et votre emploi du temps en un seul endroit.</p>

  <?php if ($error !== null && $error !== ''): ?>
    <div class="flash flash--error flash--auth" role="alert">
      <span class="flash__icon" aria-hidden="true"><?= icon('error') ?></span>
      <div class="flash__body">
        <p class="flash__label">Erreur</p>
        <p class="flash__msg"><?= e($error) ?></p>
      </div>
    </div>
  <?php endif; ?>

  <form class="auth-form" method="post" action="<?= e(url('/connexion')) ?>">
    <div class="form-field">
      <label class="form-label" for="email">Adresse e-mail</label>
      <input class="form-input" type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" required autofocus>
    </div>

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
