<?php
/**
 * Menu latéral.
 *
 * Variables attendues :
 * - $user      : utilisateur connecté
 * - $activeNav : clé de l'entrée active (dashboard par défaut)
 */
$role = (string) ($user['role'] ?? 'etudiant');
$activeNav = $activeNav ?? 'dashboard';

$dashboardUrls = [
  'etudiant' => url('/espace-etudiant'),
  'responsable' => url('/espace-responsable'),
  'admin' => url('/espace-administrateur'),
];
$dashboardUrl = $dashboardUrls[$role] ?? url('/');

$pilotage = [
<<<<<<< HEAD
  ['key' => 'dashboard', 'label' => 'Tableau de bord', 'icon' => 'home', 'href' => $dashboardUrl],
  ['key' => 'annonces', 'label' => 'Annonces', 'icon' => 'megaphone', 'href' => $role === 'etudiant' ? url('/annonces') : '#'],
  ['key' => 'evenements', 'label' => 'Événements', 'icon' => 'calendar', 'href' => in_array($role, ['etudiant', 'responsable'], true) ? url('/evenements') : '#'],
  ['key' => 'emploi-du-temps', 'label' => 'Emploi du temps', 'icon' => 'clock', 'href' => '#'],
=======
    ['key' => 'dashboard', 'label' => 'Tableau de bord', 'icon' => 'home', 'href' => $dashboardUrl],
    ['key' => 'annonces', 'label' => 'Annonces', 'icon' => 'megaphone', 'href' => $role === 'etudiant' ? url('/annonces') : ($role === 'responsable' ? url('/gestion-annonces') : '#')],
    ['key' => 'evenements', 'label' => 'Événements', 'icon' => 'calendar', 'href' => in_array($role, ['etudiant', 'responsable'], true) ? url('/evenements') : '#'],
    ['key' => 'emploi-du-temps', 'label' => 'Emploi du temps', 'icon' => 'clock', 'href' => '#'],
>>>>>>> DEV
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
  ['key' => 'notifications', 'label' => 'Notifications', 'icon' => 'bell', 'href' => '#', 'badge' => '3'],
  ['key' => 'profil', 'label' => 'Profil', 'icon' => 'user', 'href' => url('/profil')],
  ['key' => 'parametres', 'label' => 'Paramètres', 'icon' => 'settings', 'href' => '#'],
];

$groups = [
  ['title' => 'Pilotage', 'items' => $pilotage],
];

if ($role === 'responsable') {
    $groups[] = [
        'title' => 'Gestion',
        'items' => [
            ['key' => 'gestion-evenements', 'label' => 'Gestion événements', 'icon' => 'calendar', 'href' => '#'],
            ['key' => 'demandes', 'label' => 'Demandes', 'icon' => 'file', 'href' => '#', 'badge' => '5'],
            ['key' => 'signalements', 'label' => 'Signalements', 'icon' => 'alert', 'href' => '#', 'badge' => '3'],
            ['key' => 'planning', 'label' => 'Planning / salles', 'icon' => 'building', 'href' => '#'],
        ],
    ];
}

if ($role === 'admin') {
  $groups[] = [
    'title' => 'Administration',
    'items' => [
      ['key' => 'utilisateurs', 'label' => 'Utilisateurs', 'icon' => 'users', 'href' => '#'],
      ['key' => 'roles', 'label' => 'Rôles & permissions', 'icon' => 'shield', 'href' => '#'],
      ['key' => 'salles', 'label' => 'Salles & bâtiments', 'icon' => 'building', 'href' => url('/salles')],
      ['key' => 'signalements', 'label' => 'Signalements', 'icon' => 'alert', 'href' => '#', 'badge' => '3'],
      ['key' => 'journal', 'label' => 'Journal d’activité', 'icon' => 'chart', 'href' => '#'],
    ],
  ];
}

$groups[] = ['title' => 'Mon compte', 'items' => $compte];

$cards = [
  'etudiant' => [
    'icon' => 'sparkles',
    'title' => 'Ne rien manquer',
    'text' => 'Suivez les annonces, les événements et l’avancement de vos demandes.',
    'action' => 'Voir mes notifications',
  ],
  'responsable' => [
    'icon' => 'alert',
    'title' => '3 signalements à suivre',
    'text' => 'Un signalement urgent attend une prise en charge dans le bâtiment A.',
    'action' => 'Ouvrir les signalements',
  ],
  'admin' => [
    'icon' => 'shield',
    'title' => '4 comptes actifs',
    'text' => 'Les comptes de démonstration sont opérationnels et à jour.',
    'action' => 'Gérer les comptes',
  ],
];

$card = $cards[$role] ?? $cards['etudiant'];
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

  <div class="sidebar-card">
    <span class="sidebar-card__icon" aria-hidden="true"><?= icon($card['icon']) ?></span>
    <p class="sidebar-card__title"><?= e($card['title']) ?></p>
    <p class="sidebar-card__text"><?= e($card['text']) ?></p>
    <a class="btn btn--soft btn--sm btn--block" href="#"><?= e($card['action']) ?></a>
  </div>
</aside>