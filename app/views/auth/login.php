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

    <div class="form-field">
      <label class="form-label" for="mot_de_passe">Mot de passe</label>
      <input class="form-input" type="password" id="mot_de_passe" name="mot_de_passe" autocomplete="current-password" required>
    </div>

    <button class="btn btn--primary btn--block" type="submit"><?= icon('logout') ?> Se connecter</button>
  </form>

  <p class="auth-card__foot">Comptes de démonstration · mot de passe <code>password123</code></p>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/auth.php';
