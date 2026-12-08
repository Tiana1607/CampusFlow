<?php
/**
 * Confirmation d'inscription.
 *
 * Variables fournies par AuthController :
 * - $email : adresse du compte créé
 * - $link  : lien de vérification (mode développement)
 */
$email = (string) ($email ?? '');
$link = (string) ($link ?? '');
$pageTitle = 'Compte créé';
$showLoginButton = false;

ob_start();
?>
<section class="state-card" aria-labelledby="register-success-title">
  <span class="state-icon" aria-hidden="true"><?= icon('check') ?></span>
  <h1 class="state-title" id="register-success-title">Compte créé</h1>

  <p class="state-text">
    Votre compte a bien été créé avec l'adresse
    <?= e($email) ?>.
  </p>
  <p class="state-text">Un e-mail de vérification doit être confirmé. En développement, utilisez ce lien :</p>

  <p class="state-text">
    <a href="<?= e($link) ?>">
      <?= e($link) ?>
    </a>
  </p>

  <div class="state-actions">
    <a class="btn btn--primary" href="<?= e(url('/connexion')) ?>">Aller à la connexion</a>
  </div>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/auth.php';
