<?php

/**
 * Layout visiteur (connexion).
 *
 * Variables attendues :
 * - $content   : HTML de la carte de connexion
 * - $pageTitle : titre du document
 */
$content = $content ?? '';
$pageTitle = $pageTitle ?? 'Connexion';
$showLoginButton = $showLoginButton ?? true;

require __DIR__ . '/head.php';
?>
<div class="auth<?= !empty($authBackground) ? ' auth--register' : '' ?>">
  <header class="topbar topbar--visitor">
    <a class="brand topbar__brand" href="<?= e(url('/connexion')) ?>" aria-label="CampusFlow, page de connexion">
      <span class="brand__mark" aria-hidden="true"><img src="<?= e(asset('img/logo.png')) ?>" alt=""></span>
      <span class="brand__text"><span class="brand__name">CampusFlow</span><span class="brand__sub">Université</span></span>
    </a>
    <?php if ($showLoginButton): ?>
      <div class="topbar__right">
        <a class="btn btn--secondary btn--sm" href="<?= e(url('/connexion')) ?>">Connexion</a>
      </div>
    <?php endif; ?>
  </header>

  <main class="auth__main" id="contenu">
    <?= $content ?>
  </main>

  <?php $footerMinimal = true;
  require __DIR__ . '/footer.php'; ?>
</div>

<script src="<?= e(asset('js/campusflow.js')) ?>" nonce="<?= e(csp_nonce()) ?>"></script>
</body>

</html>