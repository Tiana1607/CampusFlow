<?php
/**
 * Page d'erreur conviviale (403 / 404).
 *
 * Variables attendues :
 * - $code    : code HTTP (404 par défaut)
 * - $title   : titre principal (facultatif)
 * - $message : texte explicatif (facultatif)
 */
$code = (int) ($code ?? 404);
$forbidden = $code === 403;

$title = $title ?? ($forbidden
    ? 'Vous n’avez pas accès à cette page'
    : 'Cette page n’existe pas');

$message = $message ?? ($forbidden
    ? 'Votre compte ne dispose pas des droits nécessaires pour consulter cette page. Si vous pensez qu’il s’agit d’une erreur, contactez l’administration.'
    : 'La page demandée a peut-être été déplacée ou supprimée. Vérifiez l’adresse ou revenez à l’accueil.');

ob_start();
?>
<section class="state-card<?= $forbidden ? ' state-card--403' : '' ?>" aria-labelledby="error-title">
  <span class="state-icon" aria-hidden="true"><?= icon($forbidden ? 'lock' : 'search') ?></span>
  <p class="state-code" aria-hidden="true"><?= $code ?></p>
  <h1 class="state-title" id="error-title"><?= e($title) ?></h1>
  <p class="state-text"><?= e($message) ?></p>
  <div class="state-actions">
    <a class="btn btn--primary" href="<?= e(url('/')) ?>">
      <?= icon('home') ?> Retour à l’accueil
    </a>
    <button class="btn btn--secondary" type="button" data-back>
      <?= icon('chevron-left') ?> Page précédente
    </button>
  </div>
</section>
<?php
$content = ob_get_clean();
$pageTitle = $title;
$showLoginButton = false;
require __DIR__ . '/../layouts/auth.php';