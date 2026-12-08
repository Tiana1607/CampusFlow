<?php
/**
 * Compte en attente de validation.
 *
 * Variables fournies par AuthController :
 * - $email   : adresse saisie à l'inscription (facultative)
 * - $flashes : messages flash de session
 * - $csrf    : jeton CSRF
 */
$email = (string) ($email ?? '');
$flashes = is_array($flashes ?? null) ? $flashes : [];
$pageTitle = 'Compte en attente';
$showLoginButton = false;

ob_start();
?>
<section class="state-card" aria-labelledby="pending-title">
  <span class="state-icon" aria-hidden="true"><?= icon('clock') ?></span>
  <h1 class="state-title" id="pending-title">Compte en attente de validation</h1>

  <?php partial('flash', ['messages' => $flashes]); ?>

  <p class="state-text">
    <?php if ($email !== ''): ?>
      Votre demande d’inscription pour <strong><?= e($email) ?></strong> a bien été enregistrée.
    <?php else: ?>
      Votre demande d’inscription a bien été enregistrée.
    <?php endif; ?>
  </p>

  <p class="state-text">
    Un administrateur doit maintenant valider votre compte et lui attribuer un rôle.
    Vous pourrez vous connecter dès que votre compte aura été approuvé.
  </p>

  <div class="state-actions">
    <a class="btn btn--primary" href="<?= e(url('/connexion')) ?>">Aller à la connexion</a>
    <a class="btn btn--secondary" href="<?= e(url('/')) ?>">Retour à l’accueil</a>
  </div>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/auth.php';
