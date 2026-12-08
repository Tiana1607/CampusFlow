<?php
/**
 * Layout applicatif (utilisateur connecté).
 *
 * Variables attendues :
 * - $content     : HTML du contenu de la page
 * - $user        : utilisateur connecté
 * - $pageTitle   : titre du document
 * - $activeNav   : clé de navigation active
 * - $breadcrumbs : fil d'Ariane facultatif
 */
$content = $content ?? '';
$user = $user ?? [];
$pageTitle = $pageTitle ?? 'Tableau de bord';
$activeNav = $activeNav ?? 'dashboard';
$breadcrumbs = $breadcrumbs ?? [];
// Les contrôleurs fournissent déjà $flashes (Session::flashes()).
$flashMessages = is_array($flashes ?? null) ? $flashes : flash_take();

$notificationCount = 0;
$recentNotifications = [];

if (!empty($user['id'])) {
  $notificationModel = new \app\models\Notification(\Flight::db());
  $notificationCount = $notificationModel->unreadCount((int) $user['id']);
  $recentNotifications = $notificationModel->recentForUser((int) $user['id'], 3);
}

$pendingUsers = 0;
$pendingDemandes = 0;

if (($user['role'] ?? '') === 'admin') {
  $pendingUsers = (new \app\models\User(\Flight::db()))->pendingCount();
  $pendingDemandes = (new \app\models\DemandeCompte(\Flight::db()))->pendingCount();
}

require __DIR__ . '/head.php';
?>
<div class="app">
  <?php require __DIR__ . '/menu.php'; ?>
  <div class="sidebar-overlay" data-sidebar-close aria-hidden="true"></div>

  <div class="app-main">
    <?php require __DIR__ . '/header.php'; ?>

    <main class="page" id="contenu">
      <div class="page__inner">
        <?php partial('flash', ['messages' => $flashMessages]); ?>
        <?php partial('breadcrumb', ['items' => $breadcrumbs]); ?>
        <?= $content ?>
      </div>
    </main>

    <?php require __DIR__ . '/footer.php'; ?>
  </div>
</div>

<script src="<?= e(asset('js/campusflow.js')) ?>" nonce="<?= e(csp_nonce()) ?>"></script>
</body>

</html>