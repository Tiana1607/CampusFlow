<?php

$email = (string) ($email ?? '');
$cooldown = max(0, (int) ($cooldown ?? 0));
$flashes = is_array($flashes ?? null) ? $flashes : [];
$csrf = (string) ($csrf ?? '');
$pageTitle = 'Vérifiez votre e-mail';
$showLoginButton = false;

ob_start();
?>
<section class="state-card" aria-labelledby="pending-title">
  <span class="state-icon" aria-hidden="true"><?= icon('message') ?></span>
  <h1 class="state-title" id="pending-title">Vérifiez votre adresse e-mail</h1>

  <?php partial('flash', ['messages' => $flashes]); ?>

  <p class="state-text">
    <?php if ($email !== ''): ?>
      Un e-mail de confirmation a été envoyé à <strong><?= e($email) ?></strong>.
    <?php else: ?>
      Un e-mail de confirmation vous a été envoyé.
    <?php endif; ?>
  </p>

  <p class="state-text">
    Ouvrez le lien contenu dans cet e-mail pour activer votre compte.
    Vous serez alors connecté automatiquement à votre espace.
  </p>

  <p class="state-text muted">
    Le lien est valable 24 heures. Pensez à vérifier vos spams.
  </p>

  <form class="auth-form" method="post" action="<?= e(url('/renvoyer-verification')) ?>"
    data-once data-resend-cooldown="<?= $cooldown ?>">
    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
    <input type="hidden" name="email" value="<?= e($email) ?>">

    <button class="btn btn--secondary btn--block" type="submit" data-loading="Envoi...">
      <?= icon('message') ?> <span data-cooldown-label>Renvoyer l’e-mail de confirmation</span>
    </button>

    <p class="form-hint" data-cooldown-hint aria-live="polite" <?= $cooldown > 0 ? '' : 'hidden' ?>></p>
  </form>

  <div class="state-actions">
    <a class="btn btn--ghost" href="<?= e(url('/connexion')) ?>">Aller à la connexion</a>
    <a class="btn btn--ghost" href="<?= e(url('/')) ?>">Retour à l’accueil</a>
  </div>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/auth.php';
