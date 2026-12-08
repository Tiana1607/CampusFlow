<?php
/**
 * Pied de page commun.
 *
 * Variables attendues :
 * - $footerMinimal : masque les liens secondaires (écran de connexion)
 */
$footerMinimal = $footerMinimal ?? false;
?>
<footer class="footer">
  <div class="footer__inner">
    <p class="footer__brand">
      <span class="footer__mark" aria-hidden="true">C</span>
      CampusFlow <span class="footer__year">© <?= e(date('Y')) ?></span>
    </p>
    <p class="footer__meta"><?= e((string) ($nomEtablissement ?? 'CampusFlow University')) ?> · Antananarivo</p>

    <?php if (!$footerMinimal): ?>
      <nav class="footer__links" aria-label="Liens de pied de page">
        <span class="footer__unavailable" title="Cette page n’est pas encore disponible">Aide</span>
        <span class="footer__unavailable" title="Cette page n’est pas encore disponible">Confidentialité</span>
        <span class="footer__unavailable" title="Cette page n’est pas encore disponible">Accessibilité</span>
        <a class="to-top" href="#top" data-to-top><?= icon('arrow-up') ?> Retour en haut</a>
      </nav>
    <?php endif; ?>
  </div>
</footer>
