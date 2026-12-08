<?php
/**
 * Résultat de la vérification d'e-mail.
 *
 * Variables fournies par EmailVerificationController :
 * - $message : message à afficher
 */
$message = $message ?? 'Lien de vérification invalide ou expiré.';
$pageTitle = "Vérification de l'e-mail";
$showLoginButton = false;

ob_start();
?>
<section class="state-card" aria-labelledby="verify-title">
  <span class="state-icon" aria-hidden="true"><?= icon('lock') ?></span>
  <h1 class="state-title" id="verify-title">Vérification de l'adresse e-mail</h1>

  <p class="state-text" role="alert"><?= e($message) ?></p>

  <div class="state-actions">
    <a class="btn btn--primary" href="<?= e(url('/connexion')) ?>">Aller à la connexion</a>
  </div>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/auth.php';
