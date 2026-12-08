<?php
/**
 * Demande de réinitialisation du mot de passe.
 *
 * L'utilisateur saisit lui-même son nouveau mot de passe. La demande est
 * transmise à un administrateur qui l'accepte ou la refuse sans voir le secret.
 *
 * Variables fournies par PasswordRequestController :
 * - $sent    : demande envoyée
 * - $error   : message d'erreur éventuel
 * - $email   : adresse saisie
 * - $flashes : messages flash de session
 * - $csrf    : jeton CSRF
 */
$sent = (bool) ($sent ?? false);
$error = $error ?? null;
$email = (string) ($email ?? '');
$flashes = is_array($flashes ?? null) ? $flashes : [];
$csrf = (string) ($csrf ?? '');
$pageTitle = 'Mot de passe oublié';
$showLoginButton = false;

ob_start();
?>
<section class="auth-card" aria-labelledby="forgot-title">
  <h1 class="auth-card__title" id="forgot-title">Mot de passe oublié</h1>

  <?php partial('flash', ['messages' => $flashes]); ?>

  <?php if ($sent): ?>
    <div class="flash flash--success flash--auth" role="status">
      <span class="flash__icon" aria-hidden="true"><?= icon('check') ?></span>
      <div class="flash__body">
        <p class="flash__label">Demande transmise</p>
        <p class="flash__msg">
          Si un compte approuvé correspond à cette adresse, votre demande a été transmise
          à l’administration. Votre mot de passe sera modifié après validation.
        </p>
      </div>
    </div>

    <div class="auth-card__foot">
      <p><a href="<?= e(url('/connexion')) ?>">Retour à la connexion</a></p>
    </div>
  <?php else: ?>
    <?php if ($error !== null && $error !== ''): ?>
      <div class="flash flash--error flash--auth" role="alert">
        <span class="flash__icon" aria-hidden="true"><?= icon('error') ?></span>
        <div class="flash__body">
          <p class="flash__label">Erreur</p>
          <p class="flash__msg"><?= e($error) ?></p>
        </div>
      </div>
    <?php endif; ?>

    <p class="muted" style="margin-top: 0">
      Saisissez votre adresse et le nouveau mot de passe souhaité. Un administrateur
      devra valider la demande avant que le changement ne prenne effet.
    </p>

    <form class="auth-form" method="post" action="<?= e(url('/mot-de-passe-oublie')) ?>" data-once>
      <input type="hidden" name="_token" value="<?= e($csrf) ?>">

      <div class="form-field">
        <label class="form-label" for="email">Adresse e-mail</label>
        <input class="form-input" type="email" id="email" name="email" value="<?= e($email) ?>"
          autocomplete="email" required autofocus>
      </div>

      <div class="form-field">
        <label class="form-label" for="mot_de_passe">Nouveau mot de passe</label>
        <input class="form-input" type="password" id="mot_de_passe" name="mot_de_passe"
          autocomplete="new-password" minlength="8" required>
      </div>

      <div class="form-field">
        <label class="form-label" for="confirmation">Confirmation du mot de passe</label>
        <input class="form-input" type="password" id="confirmation" name="confirmation"
          autocomplete="new-password" minlength="8" required>
      </div>

      <button class="btn btn--primary btn--block" type="submit" data-loading="Envoi...">
        Envoyer la demande
      </button>
    </form>

    <div class="auth-card__foot">
      <p><a href="<?= e(url('/connexion')) ?>">Retour à la connexion</a></p>
    </div>
  <?php endif; ?>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/auth.php';
