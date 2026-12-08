<?php
/**
 * Liste des annonces, mode gestion ou corbeille du responsable connecté.
 *
 * Variables fournies par AnnonceController :
 * - $user, $annonces, $mode, $csrf
 */
$annonces = isset($annonces) && is_array($annonces) ? $annonces : [];
$mode = is_string($mode ?? null) ? $mode : 'liste';
$modeGestion = $mode === 'gestion';
$corbeille = $mode === 'corbeille';
$csrf = is_string($csrf ?? null) ? $csrf : '';
$pageTitle = $corbeille ? 'Corbeille des annonces' : ($modeGestion ? 'Gestion des annonces' : 'Annonces');
$activeNav = 'annonces';
$breadcrumbs = [
    ['label' => 'Tableau de bord', 'href' => url('/espace-responsable')],
];
if ($modeGestion || $corbeille) {
    $breadcrumbs[] = ['label' => 'Annonces', 'href' => url('/gestion-annonces')];
    $breadcrumbs[] = ['label' => 'Gestion des annonces', 'href' => url('/gestion-annonces?mode=gestion')];
    if ($corbeille) {
        $breadcrumbs[] = ['label' => 'Corbeille'];
    }
} else {
    $breadcrumbs[] = ['label' => 'Annonces'];
}

ob_start();
?>
<div class="page-head">
  <div class="page-head__titles">
    <h1 class="page-title"><?= e($pageTitle) ?></h1>
    <p class="muted">
      <?php if ($corbeille): ?>
        Les annonces supprimées peuvent être restaurées.
      <?php elseif ($modeGestion): ?>
        Modifiez vos annonces, supprimez-les ou créez-en une nouvelle.
      <?php else: ?>
        Consultez les annonces que vous avez publiées ou enregistrées en brouillon.
      <?php endif; ?>
    </p>
  </div>
  <div class="page-head__actions">
    <?php if ($corbeille): ?>
      <a class="btn btn--secondary" href="<?= e(url('/gestion-annonces?mode=gestion')) ?>">
        <?= icon('chevron-left') ?> Retour à la gestion
      </a>
    <?php elseif ($modeGestion): ?>
      <a class="btn btn--secondary" href="<?= e(url('/gestion-annonces')) ?>">
        <?= icon('chevron-left') ?> Terminer la gestion
      </a>
      <a class="btn btn--secondary" href="<?= e(url('/gestion-annonces?mode=corbeille')) ?>">
        <?= icon('trash') ?> Corbeille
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
      'title' => $corbeille ? 'La corbeille est vide' : 'Aucune annonce',
      'text' => $corbeille
          ? 'Les annonces supprimées apparaîtront ici.'
          : ($modeGestion
              ? 'Créez une annonce pour informer les étudiants.'
              : 'Vos annonces publiées ou en brouillon apparaîtront ici.'),
      'action' => $modeGestion
          ? ['label' => 'Créer une annonce', 'href' => url('/gestion-annonces/nouvelle'), 'icon' => 'plus', 'class' => 'btn--primary']
          : null,
  ]); ?>
<?php else: ?>
  <section class="card" aria-labelledby="annonces-titre">
    <div class="card__head">
      <div>
        <h2 class="card__title" id="annonces-titre">
          <?= $corbeille ? 'Annonces supprimées' : ($modeGestion ? 'Mes annonces à gérer' : 'Mes annonces') ?>
        </h2>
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
            $dateSuppression = (string) ($annonce['deleted_at'] ?? '');
            $deletedAt = $dateSuppression !== '' ? strtotime($dateSuppression) : false;
          ?>
          <article class="feed__item">
            <span class="feed__icon" aria-hidden="true"><?= icon('megaphone') ?></span>
            <div class="feed__body">
              <h3 class="feed__title"><?= e((string) ($annonce['titre'] ?? '')) ?></h3>
              <p class="feed__meta">
                <?php if ($corbeille): ?>
                  <span class="badge badge--neutral">Dans la corbeille</span>
                  <?php if ($deletedAt !== false): ?>
                    <span class="dot" aria-hidden="true"></span>
                    <time datetime="<?= e(date('c', $deletedAt)) ?>">Supprimée le <?= e(date_fr($deletedAt)) ?></time>
                  <?php endif; ?>
                <?php else: ?>
                  <span class="badge <?= $publiee ? 'badge--success' : 'badge--neutral' ?>"><?= $publiee ? 'Publiée' : 'Brouillon' ?></span>
                  <?php if ($publishedAt !== false): ?>
                    <span class="dot" aria-hidden="true"></span>
                    <time datetime="<?= e(date('c', $publishedAt)) ?>"><?= e(date_fr($publishedAt)) ?></time>
                  <?php endif; ?>
                <?php endif; ?>
              </p>
            </div>
            <?php if ($corbeille): ?>
              <form method="post" action="<?= e(url('/gestion-annonces/' . $id . '/restaurer')) ?>">
                <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                <button class="btn btn--secondary btn--sm" type="submit">
                  <?= icon('check') ?> Restaurer
                </button>
              </form>
            <?php elseif ($modeGestion): ?>
              <div class="feed__actions">
                <a class="btn btn--secondary btn--sm" href="<?= e(url('/gestion-annonces/' . $id . '/modifier')) ?>">
                  <?= icon('edit') ?> Modifier
                </a>
                <button class="btn btn--danger btn--sm" type="button" data-modal-open
                    data-confirm-action="<?= e(url('/gestion-annonces/' . $id . '/supprimer')) ?>">
                  <?= icon('trash') ?> Supprimer
                </button>
              </div>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
<?php endif; ?>
<?php if ($modeGestion): ?>
  <?php partial('confirm_modal', [
      'id' => 'confirmModal',
      'title' => 'Déplacer cette annonce dans la corbeille ?',
      'text' => 'L’annonce sera masquée aux étudiants. Vous pourrez la restaurer depuis la corbeille.',
      'confirmLabel' => 'Déplacer dans la corbeille',
      'action' => '#',
      'csrf' => $csrf,
  ]); ?>
<?php endif; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
