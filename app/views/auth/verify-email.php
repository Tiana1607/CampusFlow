<?php

$state = (string) ($state ?? 'invalid');
$message = (string) ($message ?? '');
$email = (string) ($email ?? '');
$flashes = is_array($flashes ?? null) ? $flashes : [];
$csrf = (string) ($csrf ?? '');
$isSuccess = $state === 'success';
$pageTitle = $isSuccess ? 'Adresse confirmée' : 'Confirmation impossible';
$showLoginButton = false;

ob_start();
?>
<section class="state-card" aria-labelledby="verify-title">
  <span class="state-icon <?= $isSuccess ? 'state-icon--success' : 'state-icon--danger' ?>" aria-hidden="true">
    <?= icon($isSuccess ? 'check' : 'alert') ?>
  </span>

  <h1 class="state-title" id="verify-title">
    <?= $isSuccess ? 'Adresse e-mail confirmée' : 'Confirmation impossible' ?>
  </h1>

  <?php partial('flash', ['messages' => $flashes]); ?>

  <?php if ($message !== ''): ?>
    <p class="state-text"><?= e($message) ?></p>
  <?php endif; ?>

  <?php if ($email !== ''): ?>
    <p class="state-text muted">Adresse concernée : <strong><?= e($email) ?></strong></p>
  <?php endif; ?>

  <?php if ($isSuccess): ?>
    <div class="state-actions">
      <a class="btn btn--primary" href="<?= e(url('/connexion')) ?>">Se connecter</a>
      <a class="btn btn--secondary" href="<?= e(url('/')) ?>">Retour à l’accueil</a>
    </div>
  <?php else: ?>
    <p class="state-text">
      Vous pouvez demander un nouvel e-mail de confirmation. Si le problème persiste,
      contactez l’administration.
    </p>

    <?php if ($email !== ''): ?>
      <form class="auth-form" method="post" action="<?= e(url('/renvoyer-verification')) ?>" data-once>
        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
        <input type="hidden" name="email" value="<?= e($email) ?>">
        <button class="btn btn--primary btn--block" type="submit" data-loading="Envoi...">
          <?= icon('message') ?> Renvoyer l’e-mail
        </button>
      </form>
    <?php else: ?>
      <div class="state-actions">
        <a class="btn btn--primary" href="<?= e(url('/renvoyer-verification')) ?>">Renvoyer l’e-mail</a>
      </div>
    <?php endif; ?>

    <div class="state-actions">
      <a class="btn btn--ghost" href="<?= e(url('/connexion')) ?>">Aller à la connexion</a>
      <a class="btn btn--ghost" href="<?= e(url('/')) ?>">Retour à l’accueil</a>
    </div>
  <?php endif; ?>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/auth.php';
