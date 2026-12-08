<?php
/**
 * Écran de connexion.
 *
 * Variables fournies par AuthController :
 * - $error   : message d'erreur éventuel
 * - $email   : adresse saisie
 * - $flashes : messages flash de session
 * - $csrf    : jeton CSRF
 */
$error = $error ?? null;
$notice = $notice ?? null;
$email = (string) ($email ?? '');
$flashes = is_array($flashes ?? null) ? $flashes : [];
$csrf = (string) ($csrf ?? '');
$pageTitle = 'Connexion';
$showLoginButton = false;

ob_start();
?>
<section class="auth-card" aria-labelledby="login-title">
  <h1 class="auth-card__title" id="login-title">Connexion à CampusFlow</h1>

  <?php partial('flash', ['messages' => $flashes]); ?>

  <?php if ($error !== null && $error !== ''): ?>
    <div class="flash flash--error flash--auth" role="alert">
      <span class="flash__icon" aria-hidden="true"><?= icon('error') ?></span>
      <div class="flash__body">
        <p class="flash__label">Erreur</p>
        <p class="flash__msg"><?= e($error) ?></p>
      </div>
    </div>
  <?php endif; ?>

  <?php if ($notice !== null && $notice !== ''): ?>
    <div class="flash flash--info flash--auth" role="status">
      <span class="flash__icon" aria-hidden="true"><?= icon('info') ?></span>
      <div class="flash__body">
        <p class="flash__label">Information</p>
        <p class="flash__msg"><?= e($notice) ?></p>
      </div>
    </div>
  <?php endif; ?>

  <form class="auth-form" method="post" action="<?= e(url('/connexion')) ?>" data-once>
    <input type="hidden" name="_token" value="<?= e($csrf) ?>">

    <div class="form-field">
      <label class="form-label" for="email">Adresse e-mail</label>
      <input class="form-input" type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email"
        required autofocus>
    </div>

    <div class="form-field">
      <label class="form-label" for="mot_de_passe">Mot de passe</label>
      <input class="form-input" type="password" id="mot_de_passe" name="mot_de_passe"
        autocomplete="current-password" required>
    </div>

    <button class="btn btn--primary btn--block" type="submit" data-loading="Connexion...">Se connecter</button>
  </form>

  <div class="auth-card__foot">
    <p><a href="<?= e(url('/mot-de-passe-oublie')) ?>">Mot de passe oublié ?</a></p>
    <p>Pas encore de compte ? <a href="<?= e(url('/inscription')) ?>">Créer un compte</a></p>
  </div>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/auth.php';
