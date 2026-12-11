<?php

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
        <p class="flash__label">Demande envoyée</p>
        <p class="flash__msg">
          Si un compte approuvé correspond à cette adresse, un lien de réinitialisation
          vient d’être envoyé. Pensez à vérifier vos courriers indésirables.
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

    <p class="muted form-intro">
      Saisissez l’adresse e-mail de votre compte. Vous recevrez un lien permettant
      de choisir un nouveau mot de passe.
    </p>

    <form class="auth-form" method="post" action="<?= e(url('/mot-de-passe-oublie')) ?>" data-once>
      <input type="hidden" name="_token" value="<?= e($csrf) ?>">

      <div class="form-field">
        <label class="form-label" for="email">Adresse e-mail</label>
        <input class="form-input" type="email" id="email" name="email" value="<?= e($email) ?>"
          autocomplete="email" required autofocus>
      </div>

      <button class="btn btn--primary btn--block" type="submit" data-loading="Envoi...">
        Envoyer le lien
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
