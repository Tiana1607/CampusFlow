<?php
/**
 * Annonces créées par le responsable connecté.
 *
 * Variables fournies par AnnonceController :
 * - $user, $annonces, $modeGestion
 */
$annonces = isset($annonces) && is_array($annonces) ? $annonces : [];
$modeGestion = (bool) ($modeGestion ?? false);
$pageTitle = $modeGestion ? 'Gestion des annonces' : 'Annonces';
$activeNav = 'annonces';
$breadcrumbs = [
    ['label' => 'Tableau de bord', 'href' => url('/espace-responsable')],
];
if ($modeGestion) {
    $breadcrumbs[] = ['label' => 'Annonces', 'href' => url('/gestion-annonces')];
    $breadcrumbs[] = ['label' => 'Gestion des annonces'];
} else {
    $breadcrumbs[] = ['label' => 'Annonces'];
}

ob_start();
?>
<div class="page-head">
  <div class="page-head__titles">
    <h1 class="page-title">Annonces</h1>
    <p class="muted"><?= $modeGestion ? 'Modifiez vos annonces ou créez-en une nouvelle.' : 'Consultez les annonces que vous avez publiées ou enregistrées en brouillon.' ?></p>
  </div>
  <div class="page-head__actions">
    <?php if ($modeGestion): ?>
      <a class="btn btn--secondary" href="<?= e(url('/gestion-annonces')) ?>">
        <?= icon('chevron-left') ?> Terminer la gestion
      </a>
      <a class="btn btn--primary" href="<?= e(url('/gestion-annonces/nouvelle')) ?>">
        <?= icon('plus') ?> Nouvelle annonce
      </a>
    <?php else: ?>
      <a class="btn btn--primary" href="<?= e(url('/gestion-annonces?mode=gestion')) ?>">
        <?= icon('edit') ?> Gérer les annonces
      </a>
    <?php endif; ?>
  </div>
</div>

<?php if ($annonces === []): ?>
  <?php partial('empty_state', [
      'icon' => 'megaphone',
      'title' => 'Aucune annonce',
      'text' => $modeGestion
          ? 'Créez une annonce pour informer les étudiants.'
          : 'Vos annonces publiées ou en brouillon apparaîtront ici.',
      'action' => $modeGestion
          ? ['label' => 'Créer une annonce', 'href' => url('/gestion-annonces/nouvelle'), 'icon' => 'plus', 'class' => 'btn--primary']
          : null,
  ]); ?>
<?php else: ?>
  <section class="card" aria-labelledby="annonces-titre">
    <div class="card__head">
      <div>
        <h2 class="card__title" id="annonces-titre"><?= $modeGestion ? 'Mes annonces à gérer' : 'Mes annonces' ?></h2>
        <p class="card__sub"><?= count($annonces) ?> annonce<?= count($annonces) > 1 ? 's' : '' ?></p>
      </div>
    </div>
    <div class="card__body">
      <div class="feed">
        <?php foreach ($annonces as $annonce): ?>
          <?php
            $id = (int) ($annonce['id'] ?? 0);
            $statut = (string) ($annonce['statut'] ?? '');
            $publiee = $statut === 'publie';
            $datePublication = (string) ($annonce['published_at'] ?? '');
            $publishedAt = $datePublication !== '' ? strtotime($datePublication) : false;
          ?>
          <article class="feed__item">
            <span class="feed__icon" aria-hidden="true"><?= icon('megaphone') ?></span>
            <div class="feed__body">
              <h3 class="feed__title"><?= e((string) ($annonce['titre'] ?? '')) ?></h3>
              <p class="feed__meta">
                <span class="badge <?= $publiee ? 'badge--success' : 'badge--neutral' ?>"><?= $publiee ? 'Publiée' : 'Brouillon' ?></span>
                <?php if ($publishedAt !== false): ?>
                  <span class="dot" aria-hidden="true"></span>
                  <time datetime="<?= e(date('c', $publishedAt)) ?>"><?= e(date_fr($publishedAt)) ?></time>
                <?php endif; ?>
              </p>
            </div>
            <?php if ($modeGestion): ?>
              <div class="feed__actions">
                <a class="btn btn--secondary btn--sm" href="<?= e(url('/gestion-annonces/' . $id . '/modifier')) ?>">
                  <?= icon('edit') ?> Modifier
                </a>
              </div>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
<?php endif; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
