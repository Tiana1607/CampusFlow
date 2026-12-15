<?php

$role = (string) ($user['role'] ?? 'etudiant');
$activeNav = $activeNav ?? 'dashboard';
$notificationCount = (int) ($notificationCount ?? 0);

$dashboardUrls = [
  'etudiant' => url('/espace-etudiant'),
  'responsable' => url('/espace-responsable'),
  'admin' => url('/espace-administrateur'),
];
$dashboardUrl = $dashboardUrls[$role] ?? url('/');

$pilotage = [
  ['key' => 'dashboard', 'label' => 'Tableau de bord', 'icon' => 'home', 'href' => $dashboardUrl],
  ['key' => 'annonces', 'label' => 'Annonces', 'icon' => 'megaphone', 'href' => $role === 'etudiant' ? url('/annonces') : ($role === 'responsable' ? url('/gestion-annonces') : '#')],
  ['key' => 'evenements', 'label' => 'Événements', 'icon' => 'calendar', 'href' => in_array($role, ['etudiant', 'responsable'], true) ? url('/evenements') : '#'],
  ['key' => 'emploi-du-temps', 'label' => 'Emploi du temps', 'icon' => 'clock', 'href' => url('/emploi-du-temps')],
];
$pilotage = array_values(array_filter(
  $pilotage,
  static fn(array $item): bool => $item['href'] !== '#'
));

$pilotage[] = [
  'key' => 'catalogue',
  'label' => 'Catalogue',
  'icon' => 'file',
  'href' => url('/catalogue'),
];

$pilotage[] = [
  'key' => 'commandes',
  'label' => $role === 'etudiant' ? 'Mes commandes' : 'Commandes',
  'icon' => 'clipboard',
  'href' => url('/commandes'),
];

if ($role !== 'admin') {
  $pilotage[] = [
    'key' => 'salles',
    'label' => 'Salles',
    'icon' => 'building',
    'href' => url('/salles'),
  ];
}

$compte = [
  [
    'key' => 'notifications',
    'label' => 'Notifications',
    'icon' => 'bell',
    'href' => url('/notifications'),
    'badge' => $notificationCount > 0 ? (string) $notificationCount : null,
  ],
  ['key' => 'profil', 'label' => 'Profil', 'icon' => 'user', 'href' => url('/profil')],
];

if ($role === 'admin') {
  $compte[] = [
    'key' => 'parametres',
    'label' => 'Paramètres',
    'icon' => 'settings',
    'href' => url('/parametres'),
  ];
}

$groups = [
  ['title' => 'Pilotage', 'items' => $pilotage],
];

if ($role === 'admin') {
  $groups[] = [
    'title' => 'Administration',
    'items' => [
      ['key' => 'catalogue-admin', 'label' => 'Catalogue', 'icon' => 'file', 'href' => url('/catalogue-admin')],
      ['key' => 'utilisateurs', 'label' => 'Utilisateurs', 'icon' => 'users', 'href' => url('/utilisateurs')],
      [
        'key' => 'utilisateurs-en-attente',
        'label' => 'Comptes en attente',
        'icon' => 'clock',
        'href' => url('/utilisateurs-en-attente'),
        'badge' => ($pendingUsers ?? 0) > 0 ? (string) $pendingUsers : null,
      ],
      [
        'key' => 'demandes-compte',
        'label' => 'Demandes de compte',
        'icon' => 'file',
        'href' => url('/demandes-compte'),
        'badge' => ($pendingDemandes ?? 0) > 0 ? (string) $pendingDemandes : null,
      ],
      ['key' => 'salles', 'label' => 'Salles & bâtiments', 'icon' => 'building', 'href' => url('/salles')],
      ['key' => 'emails-bloques', 'label' => 'E-mails bloqués', 'icon' => 'shield', 'href' => url('/emails-bloques')],
      ['key' => 'journal', 'label' => 'Journal d’activité', 'icon' => 'chart', 'href' => url('/journal')],
    ],
  ];
}

$groups[] = ['title' => 'Mon compte', 'items' => $compte];

?>
<aside class="sidebar" id="sidebar" aria-label="Navigation latérale">
  <div class="sidebar__head">
    <a class="brand" href="<?= e(url('/')) ?>" aria-label="CampusFlow, retour au tableau de bord">
      <span class="brand__mark" aria-hidden="true"><img src="<?= e(asset('img/logo.png')) ?>" alt=""></span>
      <span class="brand__text"><span class="brand__name">CampusFlow</span><span
          class="brand__sub">Université</span></span>
    </a>
    <button class="sidebar__collapse" type="button" data-sidebar-collapse aria-pressed="false"
      aria-label="Réduire le menu">
      <?= icon('chevron-left') ?>
    </button>
  </div>

  <nav class="sidebar__nav" aria-label="Navigation principale">
    <?php foreach ($groups as $group): ?>
      <div class="nav-group">
        <p class="nav-group__title"><?= e($group['title']) ?></p>
        <ul class="nav-list">
          <?php foreach ($group['items'] as $item): ?>
            <li>
              <a class="nav-item" href="<?= e($item['href']) ?>" <?= $item['key'] === $activeNav ? ' aria-current="page"' : '' ?>>
                <?= icon($item['icon']) ?>
                <span class="nav-label"><?= e($item['label']) ?></span>
                <?php if (!empty($item['badge'])): ?>
                  <span class="nav-badge"><?= e($item['badge']) ?></span>
                <?php endif; ?>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endforeach; ?>
  </nav>
</aside>