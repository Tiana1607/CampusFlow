<?php
/**
 * Liste des annonces publiées (étudiant).
 *
 * Variables fournies par AnnonceController :
 * - $user, $annonces, $recherche, $tri, $page, $pages, $total
 */

// Valeurs de repli : la vue reste utilisable même si une variable manque,
// ce qui évite les avertissements « Undefined variable » de PHP.
$annonces = isset($annonces) && is_array($annonces) ? $annonces : [];
$recherche = trim((string) ($recherche ?? ''));
$tri = ($tri ?? 'recent') === 'ancien' ? 'ancien' : 'recent';
$page = max(1, (int) ($page ?? 1));
$pages = max(1, (int) ($pages ?? 1));
$total = (int) ($total ?? count($annonces));

$pageTitle = 'Annonces';
$activeNav = 'annonces';
$breadcrumbs = [
    ['label' => 'Tableau de bord', 'href' => url('/espace-etudiant')],
    ['label' => 'Annonces'],
];

$queryConservee = ['tri' => $tri];
if ($recherche !== '') {
    $queryConservee['recherche'] = $recherche;
}

ob_start();
?>
<div class="page-head">
  <div class="page-head__titles">
    <h1 class="page-title">Annonces</h1>
  </div>
</div>

<div class="stack">
  <form class="toolbar" method="get" action="<?= e(url('/annonces')) ?>" role="search">
    <label class="search search--toolbar toolbar__search">
      <?= icon('search') ?>
      <span class="sr-only">Rechercher une annonce</span>
      <input type="search" name="recherche" value="<?= e($recherche) ?>" placeholder="Rechercher une annonce…">
    </label>

    <div class="toolbar__group">
      <label class="sr-only" for="tri">Trier par date</label>
      <select class="form-select" id="tri" name="tri">
        <option value="recent"<?= $tri === 'recent' ? ' selected' : '' ?>>Plus récentes</option>
        <option value="ancien"<?= $tri === 'ancien' ? ' selected' : '' ?>>Plus anciennes</option>
      </select>
      <button class="btn btn--primary btn--sm" type="submit"><?= icon('filter') ?> Appliquer</button>
    </div>
  </form>

  <?php if ($annonces === []): ?>
    <?php partial('empty_state', [
        'icon' => 'megaphone',
        'title' => $recherche !== '' ? 'Aucune annonce trouvée' : 'Aucune annonce pour le moment',
        'text' => $recherche !== ''
            ? 'Essayez un autre mot-clé ou effacez la recherche.'
            : 'Les annonces publiées apparaîtront ici.',
        'action' => $recherche !== ''
            ? ['label' => 'Effacer la recherche', 'href' => url('/annonces'), 'icon' => 'x', 'class' => 'btn--soft']
            : null,
    ]); ?>
  <?php else: ?>
    <section class="card" aria-labelledby="annonces-titre">
      <div class="card__head">
        <div>
          <h2 class="card__title" id="annonces-titre">Annonces publiées</h2>
          <p class="card__sub"><?= (int) $total ?> annonce<?= $total > 1 ? 's' : '' ?></p>
        </div>
      </div>

      <div class="card__body">
        <div class="feed">
          <?php foreach ($annonces as $annonce): ?>
            <?php
              $datePublication = (string) ($annonce['published_at'] ?? '');
              $publishedAt = $datePublication !== '' ? strtotime($datePublication) : false;
              $iso = $publishedAt !== false ? date('c', $publishedAt) : '';
            ?>
            <article class="feed__item">
              <span class="feed__icon" aria-hidden="true"><?= icon('megaphone') ?></span>
              <div class="feed__body">
                <h3 class="feed__title">
                  <a href="<?= e(url('/annonces/' . (int) ($annonce['id'] ?? 0))) ?>">
                    <?= e((string) ($annonce['titre'] ?? '')) ?>
                  </a>
                </h3>
                <p class="feed__meta">
                  <?php if ($publishedAt !== false): ?>
                    <time datetime="<?= e($iso) ?>"><?= e(date_fr($publishedAt)) ?></time>
                  <?php endif; ?>
                </p>
                <p class="feed__excerpt"><?= e(excerpt((string) ($annonce['contenu'] ?? ''), 160)) ?></p>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <?php partial('pagination', [
        'page' => $page,
        'pages' => $pages,
        'baseUrl' => url('/annonces'),
        'query' => $queryConservee,
        'label' => 'Pagination des annonces',
    ]); ?>
  <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';