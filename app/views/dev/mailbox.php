<?php
/**
 * Boîte mail de développement.
 *
 * Variables fournies par MailboxController :
 * - $mails   : e-mails simulés
 * - $flashes : messages flash de session
 * - $csrf    : jeton CSRF
 */
$mails = is_array($mails ?? null) ? $mails : [];
$flashes = is_array($flashes ?? null) ? $flashes : [];
$csrf = (string) ($csrf ?? '');
$pageTitle = 'Boîte mail de développement';
$showLoginButton = false;

ob_start();
?>
<section class="auth-card auth-card--wide" aria-labelledby="mailbox-title">
  <span class="auth-card__eyebrow"><?= icon('inbox') ?> Développement</span>
  <h1 class="auth-card__title" id="mailbox-title">Boîte mail de développement</h1>
  <p class="auth-card__sub">Les e-mails ne sont pas réellement envoyés. Ils sont enregistrés ici pour les tests.</p>

  <?php partial('flash', ['messages' => $flashes]); ?>

  <?php if ($mails === []): ?>
    <p class="mailbox-empty">Aucun e-mail simulé pour le moment.</p>
  <?php else: ?>
    <ul class="mail-list">
      <?php foreach ($mails as $mail): ?>
        <li class="mail-item">
          <p class="mail-item__subject"><strong><?= e((string) ($mail['subject'] ?? '')) ?></strong></p>
          <p class="mail-item__meta">À : <?= e((string) ($mail['to'] ?? '')) ?></p>
          <p class="mail-item__meta">Date : <?= e((string) ($mail['created_at'] ?? '')) ?></p>
          <p class="mail-item__body">
            <a href="<?= e((string) ($mail['body'] ?? '')) ?>">
              <?= e((string) ($mail['body'] ?? '')) ?>
            </a>
          </p>
        </li>
      <?php endforeach; ?>
    </ul>

    <form class="auth-form" method="post" action="<?= e(url('/boite-mail')) ?>" data-once>
      <input type="hidden" name="_token" value="<?= e($csrf) ?>">
      <button class="btn btn--danger btn--block" type="submit" data-loading="Suppression...">Vider la boîte</button>
    </form>
  <?php endif; ?>

  <div class="auth-card__foot">
    <p><a href="<?= e(url('/')) ?>">Retour à l'accueil</a></p>
  </div>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/auth.php';
