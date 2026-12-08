<?php
/**
 * En-tête applicatif : recherche, notifications et menu utilisateur.
 *
 * Variables attendues :
 * - $user : utilisateur connecté
 */
$role = (string) ($user['role'] ?? 'etudiant');
$prenom = trim((string) ($user['prenom'] ?? ''));
$nom = trim((string) ($user['nom'] ?? ''));
$nomComplet = trim($prenom . ' ' . $nom);
$email = (string) ($user['email'] ?? '');
$avatar = initials($prenom, $nom);
$roleLabel = role_label($role);

$csrf = (string) ($csrf ?? '');

if ($csrf === '') {
  $csrf = \app\utils\Session::csrfToken();
}

$notificationCount = (int) ($notificationCount ?? 0);
$recentNotifications = is_array($recentNotifications ?? null) ? $recentNotifications : [];
?>
<header class="topbar">
  <button class="iconbtn topbar__burger" type="button" data-sidebar-toggle aria-controls="sidebar" aria-expanded="false"
    aria-label="Ouvrir le menu">
    <?= icon('menu') ?>
  </button>

  <a class="brand topbar__brand" href="<?= e(url('/')) ?>" aria-label="CampusFlow, retour au tableau de bord">
    <span class="brand__mark" aria-hidden="true"><img src="<?= e(asset('img/logo.png')) ?>" alt=""></span>
    <span class="brand__text"><span class="brand__name">CampusFlow</span><span
        class="brand__sub">Université</span></span>
  </a>

  <div class="topbar__search">
    <div class="search" role="search">
      <?= icon('search') ?>
      <input type="search" placeholder="Rechercher un cours, une annonce…" aria-label="Rechercher sur CampusFlow">
      <kbd>⌘K</kbd>
    </div>
  </div>

  <div class="topbar__right">
    <a class="iconbtn topbar__help" href="#" aria-label="Aide et support"><?= icon('help') ?></a>

    <div class="dropdown-wrap" data-dropdown>
      <button class="iconbtn iconbtn--outline" type="button" data-dropdown-toggle aria-haspopup="true"
        aria-expanded="false"
        aria-label="Notifications, <?= $notificationCount ?> non lue<?= $notificationCount > 1 ? 's' : '' ?>">
        <?= icon('bell') ?>
        <?php if ($notificationCount > 0): ?>
          <span class="notif-badge"><?= $notificationCount > 9 ? '9+' : $notificationCount ?></span>
        <?php endif; ?>
      </button>
      <div class="menu-pop" hidden>
        <div class="menu-pop__head">
          <strong>Notifications</strong>
          <span><?= $notificationCount ?> non lue<?= $notificationCount > 1 ? 's' : '' ?></span>
        </div>

        <?php if ($recentNotifications === []): ?>
          <p class="menu-pop__item">Aucune notification pour le moment.</p>
        <?php else: ?>
          <?php foreach ($recentNotifications as $notification): ?>
            <?php $nonLue = (int) $notification['lu'] === 0; ?>
            <a class="menu-pop__item" href="<?= e(url('/notifications')) ?>">
              <?= icon('bell') ?>
              <span><?= e(excerpt((string) $notification['message'], 70)) ?></span>
              <?php if ($nonLue): ?>
                <span class="menu-pop__badge">•</span>
              <?php endif; ?>
            </a>
          <?php endforeach; ?>
        <?php endif; ?>

        <div class="menu-pop__divider"></div>
        <a class="menu-pop__item" href="<?= e(url('/notifications')) ?>">
          <?= icon('arrow-right') ?> Voir toutes les notifications
        </a>
      </div>
    </div>

    <div class="dropdown-wrap" data-dropdown>
      <button class="user__btn" type="button" data-dropdown-toggle aria-haspopup="true" aria-expanded="false">
        <span class="user__meta">
          <span class="user__name"><?= e($nomComplet !== '' ? $nomComplet : 'Mon compte') ?></span>
          <span class="user__role"><?= e($roleLabel) ?></span>
        </span>
        <span class="user__avatar" aria-hidden="true"><?= e($avatar !== '' ? $avatar : 'CF') ?></span>
        <?= icon('chevron-down', 'user__chev') ?>
      </button>
      <div class="menu-pop" hidden>
        <div class="menu-pop__head">
          <strong><?= e($nomComplet !== '' ? $nomComplet : 'Mon compte') ?></strong>
          <span><?= e($email) ?></span>
        </div>
        <a class="menu-pop__item" href="<?= e(url('/profil')) ?>"><?= icon('user') ?> Mon profil</a>
        <?php if ($role === 'admin'): ?>
          <a class="menu-pop__item" href="<?= e(url('/parametres')) ?>"><?= icon('settings') ?> Paramètres</a>
        <?php endif; ?>
        <a class="menu-pop__item" href="<?= e(url('/notifications')) ?>">
          <?= icon('bell') ?> Notifications
          <?php if ($notificationCount > 0): ?>
            <span class="menu-pop__badge"><?= $notificationCount ?></span>
          <?php endif; ?>
        </a>
        <div class="menu-pop__divider"></div>
        <form method="post" action="<?= e(url('/deconnexion')) ?>">
          <input type="hidden" name="_token" value="<?= e((string) ($csrf ?? '')) ?>">
          <button class="menu-pop__item menu-pop__item--danger" type="submit"><?= icon('logout') ?> Déconnexion</button>
        </form>
      </div>
    </div>
  </div>
</header>