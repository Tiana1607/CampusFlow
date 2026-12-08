<?php
/**
 * Choix d'un nouveau mot de passe.
 *
 * Variables fournies par PasswordResetController :
 * - $valid   : lien de réinitialisation valide
 * - $error   : message d'erreur éventuel
 * - $token   : jeton de réinitialisation
 * - $flashes : messages flash de session
 * - $csrf    : jeton CSRF
 */
$valid = $valid ?? false;
$error = $error ?? null;
$token = (string) ($token ?? '');
$flashes = is_array($flashes ?? null) ? $flashes : [];
$csrf = (string) ($csrf ?? '');
$pageTitle = 'Nouveau mot de passe';
$showLoginButton = false;

ob_start();
?>
<section class="auth-card" aria-labelledby="reset-title">
  <h1 class="auth-card__title" id="reset-title">Nouveau mot de passe</h1>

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

  <?php if (!$valid): ?>
    <div class="flash flash--error flash--auth" role="alert">
      <span class="flash__icon" aria-hidden="true"><?= icon('lock') ?></span>
      <div class="flash__body">
        <p class="flash__label">Lien invalide</p>
        <p class="flash__msg">Ce lien de réinitialisation est invalide ou expiré.</p>
      </div>
    </div>

    <div class="auth-card__foot">
      <p><a href="<?= e(url('/mot-de-passe-oublie')) ?>">Demander un nouveau lien</a></p>
    </div>
  <?php else: ?>
    <form class="auth-form" method="post" action="<?= e(url('/reinitialiser-mot-de-passe')) ?>" data-once>
      <input type="hidden" name="_token" value="<?= e($csrf) ?>">
      <input type="hidden" name="token" value="<?= e($token) ?>">

      <div class="form-field">
        <label class="form-label" for="mot_de_passe">Nouveau mot de passe</label>
        <input class="form-input" type="password" id="mot_de_passe" name="mot_de_passe"
          autocomplete="new-password" minlength="8" required autofocus>
      </div>

      <div class="form-field">
        <label class="form-label" for="confirmation">Confirmation du mot de passe</label>
        <input class="form-input" type="password" id="confirmation" name="confirmation"
          autocomplete="new-password" minlength="8" required>
      </div>

      <button class="btn btn--primary btn--block" type="submit" data-loading="Enregistrement...">Enregistrer</button>
    </form>

    <div class="auth-card__foot">
      <p><a href="<?= e(url('/connexion')) ?>">Retour à la connexion</a></p>
    </div>
  <?php endif; ?>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/auth.php';
