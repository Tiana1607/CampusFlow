<?php

$email = (string) ($email ?? '');
$error = $error ?? null;
$notice = $notice ?? null;
$cooldown = max(0, (int) ($cooldown ?? 0));
$flashes = is_array($flashes ?? null) ? $flashes : [];
$csrf = (string) ($csrf ?? '');
$pageTitle = 'Renvoyer la confirmation';
$showLoginButton = false;
$authBackground = true;

ob_start();
?>
<section class="auth-card" aria-labelledby="resend-title">
  <h1 class="auth-card__title" id="resend-title">Renvoyer l’e-mail de confirmation</h1>

  <p class="muted form-intro">
    Saisissez l’adresse utilisée lors de l’inscription. Si le compte n’est pas encore
    confirmé, un nouveau lien vous sera envoyé.
  </p>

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

  <form class="auth-form" method="post" action="<?= e(url('/renvoyer-verification')) ?>"
    data-once data-resend-cooldown="<?= $cooldown ?>">
    <input type="hidden" name="_token" value="<?= e($csrf) ?>">

    <div class="form-field">
      <label class="form-label" for="email">Adresse e-mail</label>
      <input class="form-input" type="email" id="email" name="email" value="<?= e($email) ?>"
        autocomplete="email" required autofocus>
    </div>

    <button class="btn btn--primary btn--block" type="submit" data-loading="Envoi...">
      <?= icon('message') ?> <span data-cooldown-label>Renvoyer le lien</span>
    </button>

    <p class="form-hint" data-cooldown-hint aria-live="polite" <?= $cooldown > 0 ? '' : 'hidden' ?>></p>
  </form>

  <div class="auth-card__foot">
    <p>Déjà confirmé ? <a href="<?= e(url('/connexion')) ?>">Se connecter</a></p>
    <p><a href="<?= e(url('/inscription')) ?>">Créer un compte</a></p>
  </div>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/auth.php';
