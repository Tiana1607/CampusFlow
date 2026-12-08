<?php
/**
 * Liste des événements visibles ou espace de gestion pour les responsables.
 *
 * Variables fournies par EvenementController :
 * - $user, $evenements, $recherche, $statut, $periode, $tri, $page, $pages, $total
 */

// Valeurs de repli : la vue reste utilisable même si une variable manque.
$evenements = isset($evenements) && is_array($evenements) ? $evenements : [];
$recherche = trim((string) ($recherche ?? ''));

$statut = (string) ($statut ?? 'tous');
if (!in_array($statut, ['tous', 'publie', 'annule', 'termine'], true)) {
    $statut = 'tous';
}

$periode = (string) ($periode ?? 'toutes');
if (!in_array($periode, ['toutes', 'avenir', 'passes'], true)) {
    $periode = 'toutes';
}

$tri = (string) ($tri ?? 'prochain');
if (!in_array($tri, ['prochain', 'recent'], true)) {
    $tri = 'prochain';
}
$page = max(1, (int) ($page ?? 1));
$pages = max(1, (int) ($pages ?? 1));
$total = (int) ($total ?? count($evenements));
$mode = is_string($mode ?? null) ? $mode : 'liste';
$modeGestion = $mode === 'gestion';
$corbeille = $mode === 'corbeille';
$csrf = is_string($csrf ?? null) ? $csrf : '';

$pageTitle = $corbeille ? 'Corbeille des événements' : ($modeGestion ? 'Gestion des événements' : 'Événements');
$activeNav = 'evenements';
$isResponsable = ($user['role'] ?? '') === 'responsable';
$breadcrumbs = [
    ['label' => 'Tableau de bord', 'href' => url($isResponsable ? '/espace-responsable' : '/espace-etudiant')],
];
if ($modeGestion || $corbeille) {
    $breadcrumbs[] = ['label' => 'Événements', 'href' => url('/evenements')];
    $breadcrumbs[] = ['label' => 'Gestion des événements', 'href' => url('/evenements?mode=gestion')];
    if ($corbeille) {
        $breadcrumbs[] = ['label' => 'Corbeille'];
    }
} else {
    $breadcrumbs[] = ['label' => 'Événements'];
}

$queryConservee = ['tri' => $tri];
if ($recherche !== '') {
    $queryConservee['recherche'] = $recherche;
}
if ($statut !== 'tous') {
    $queryConservee['statut'] = $statut;
}
if ($periode !== 'toutes') {
    $queryConservee['periode'] = $periode;
}

$filtresActifs = $recherche !== '' || $statut !== 'tous' || $periode !== 'toutes';

$statuts = [
    'brouillon' => ['label' => 'Brouillon', 'class' => 'badge--neutral'],
    'publie' => ['label' => 'Publié', 'class' => 'badge--success'],
    'annule' => ['label' => 'Annulé', 'class' => 'badge--danger'],
    'termine' => ['label' => 'Terminé', 'class' => 'badge--neutral'],
];

$moisCourts = [
    1 => 'JANV', 2 => 'FÉVR', 3 => 'MARS', 4 => 'AVR', 5 => 'MAI', 6 => 'JUIN',
    7 => 'JUIL', 8 => 'AOÛT', 9 => 'SEPT', 10 => 'OCT', 11 => 'NOV', 12 => 'DÉC',
];

ob_start();
?>
<div class="page-head">
  <div class="page-head__titles">
    <h1 class="page-title"><?= e($pageTitle) ?></h1>
    <p class="muted">
      <?php if ($corbeille): ?>
        Les événements supprimés peuvent être restaurés.
      <?php elseif ($modeGestion): ?>
        Gérez le statut, les détails et la suppression de vos événements.
      <?php endif; ?>
    </p>
  </div>
  <?php if ($corbeille || $modeGestion || $isResponsable): ?>
    <div class="page-head__actions">
    <?php if ($corbeille): ?>
      <a class="btn btn--secondary" href="<?= e(url('/evenements?mode=gestion')) ?>">
        <?= icon('chevron-left') ?> Retour à la gestion
      </a>
    <?php elseif ($modeGestion): ?>
      <a class="btn btn--secondary" href="<?= e(url('/evenements')) ?>">
        <?= icon('chevron-left') ?> Terminer la gestion
      </a>
      <a class="btn btn--secondary" href="<?= e(url('/evenements?mode=corbeille')) ?>">
        <?= icon('trash') ?> Corbeille
      </a>
      <a class="btn btn--primary" href="<?= e(url('/evenements/nouveau')) ?>">
        <?= icon('plus') ?> Nouvel événement
      </a>
    <?php elseif ($isResponsable): ?>
      <a class="btn btn--primary" href="<?= e(url('/evenements?mode=gestion')) ?>">
        <?= icon('edit') ?> Gérer les événements
      </a>
    <?php endif; ?>
    </div>
  <?php endif; ?>
</div>

<div class="stack">
  <?php if (!$modeGestion && !$corbeille): ?>
  <form class="toolbar" method="get" action="<?= e(url('/evenements')) ?>" role="search">
    <label class="search search--toolbar toolbar__search">
      <?= icon('search') ?>
      <span class="sr-only">Rechercher un événement</span>
      <input type="search" name="recherche" value="<?= e($recherche) ?>" placeholder="Rechercher un événement…">
    </label>

    <div class="toolbar__group">
      <label class="sr-only" for="statut">Filtrer par statut</label>
      <select class="form-select" id="statut" name="statut">
        <option value="tous"<?= $statut === 'tous' ? ' selected' : '' ?>>Tous les statuts</option>
        <option value="publie"<?= $statut === 'publie' ? ' selected' : '' ?>>Publiés</option>
        <option value="annule"<?= $statut === 'annule' ? ' selected' : '' ?>>Annulés</option>
        <option value="termine"<?= $statut === 'termine' ? ' selected' : '' ?>>Terminés</option>
      </select>

      <label class="sr-only" for="periode">Filtrer par période</label>
      <select class="form-select" id="periode" name="periode">
        <option value="toutes"<?= $periode === 'toutes' ? ' selected' : '' ?>>Toutes les dates</option>
        <option value="avenir"<?= $periode === 'avenir' ? ' selected' : '' ?>>À venir</option>
        <option value="passes"<?= $periode === 'passes' ? ' selected' : '' ?>>Passés</option>
      </select>

      <label class="sr-only" for="tri">Trier les événements</label>
      <select class="form-select" id="tri" name="tri">
        <option value="prochain"<?= $tri === 'prochain' ? ' selected' : '' ?>>Prochains d’abord</option>
        <option value="recent"<?= $tri === 'recent' ? ' selected' : '' ?>>Plus récents d’abord</option>
      </select>

      <button class="btn btn--primary btn--sm" type="submit"><?= icon('filter') ?> Appliquer</button>
    </div>
  </form>
  <?php endif; ?>

  <?php if ($evenements === []): ?>
    <?php partial('empty_state', [
        'icon' => 'calendar',
        'title' => $corbeille
            ? 'La corbeille est vide'
            : ($modeGestion
                ? 'Aucun événement à gérer'
                : ($filtresActifs ? 'Aucun événement trouvé' : 'Aucun événement pour le moment')),
        'text' => $corbeille
            ? 'Les événements supprimés apparaîtront ici.'
            : ($modeGestion
                ? 'Créez un événement pour le publier sur le campus.'
                : ($filtresActifs
                    ? 'Essayez un autre mot-clé ou modifiez les filtres.'
                    : 'Les événements publiés apparaîtront ici.')),
        'action' => $modeGestion
            ? ['label' => 'Nouvel événement', 'href' => url('/evenements/nouveau'), 'icon' => 'plus', 'class' => 'btn--primary']
            : ($filtresActifs && !$corbeille
                ? ['label' => 'Réinitialiser les filtres', 'href' => url('/evenements'), 'icon' => 'x', 'class' => 'btn--soft']
                : null),
    ]); ?>
  <?php else: ?>
    <section class="card" aria-labelledby="evenements-titre">
      <div class="card__head">
        <div>
          <h2 class="card__title" id="evenements-titre">
            <?= $corbeille ? 'Événements supprimés' : ($modeGestion ? 'Mes événements à gérer' : 'Liste des événements') ?>
          </h2>
          <p class="card__sub"><?= (int) $total ?> événement<?= $total > 1 ? 's' : '' ?></p>
        </div>
      </div>

      <div class="card__body">
        <?php foreach ($evenements as $evenement): ?>
          <?php
            $titre = (string) ($evenement['titre'] ?? '');
            $description = (string) ($evenement['description'] ?? '');
            $lieu = (string) ($evenement['lieu'] ?? '');
            $statutEvenement = (string) ($evenement['statut'] ?? '');
            $debutTexte = (string) ($evenement['date_debut'] ?? '');
            $finTexte = (string) ($evenement['date_fin'] ?? '');
            $debut = $debutTexte !== '' ? strtotime($debutTexte) : false;
            $fin = $finTexte !== '' ? strtotime($finTexte) : false;
            $iso = $debut !== false ? date('c', $debut) : '';
            $inscrits = (int) ($evenement['inscrits'] ?? 0);
            $capacite = (int) ($evenement['capacite'] ?? 0);
            $dateSuppression = (string) ($evenement['deleted_at'] ?? '');
            $deletedAt = $dateSuppression !== '' ? strtotime($dateSuppression) : false;
            $complet = $capacite > 0 && $inscrits >= $capacite && $statutEvenement === 'publie';
            $badge = $statuts[$statutEvenement] ?? ['label' => 'Événement', 'class' => 'badge--neutral'];
            $dateClass = $statutEvenement === 'annule' ? ' event__date--pink' : ($statutEvenement === 'publie' ? ' event__date--cyan' : '');
          ?>
          <article class="event">
            <div class="event__date<?= $dateClass ?>" aria-hidden="true">
              <?php if ($debut !== false): ?>
                <span class="event__day"><?= e(date('j', $debut)) ?></span>
                <span class="event__month"><?= e($moisCourts[(int) date('n', $debut)] ?? '') ?></span>
              <?php else: ?>
                <span class="event__day">—</span>
              <?php endif; ?>
            </div>

            <div class="event__body">
              <h3 class="event__title">
                <?php if (!$corbeille && $statutEvenement !== 'brouillon'): ?>
                  <a href="<?= e(url('/evenements/' . (int) ($evenement['id'] ?? 0))) ?>"><?= e($titre) ?></a>
                <?php else: ?>
                  <?= e($titre) ?>
                <?php endif; ?>
              </h3>
              <p class="event__meta">
                <?php if ($debut !== false): ?>
                  <time datetime="<?= e($iso) ?>"><?= icon('calendar') ?> <?= e(date_fr($debut)) ?></time>
                <?php endif; ?>
                <?php if ($debut !== false && $fin !== false): ?>
                  <?php $memeJour = date('Y-m-d', $debut) === date('Y-m-d', $fin); ?>
                  <span class="dot" aria-hidden="true"></span>
                  <?php if ($memeJour): ?>
                    <span><?= icon('clock') ?> <?= e(date('H:i', $debut)) ?>–<?= e(date('H:i', $fin)) ?></span>
                  <?php else: ?>
                    <span><?= icon('clock') ?> Jusqu’au <?= e(date_fr($fin)) ?> à <?= e(date('H:i', $fin)) ?></span>
                  <?php endif; ?>
                <?php endif; ?>
                <?php if ($lieu !== ''): ?>
                  <span class="dot" aria-hidden="true"></span>
                  <span><?= icon('map-pin') ?> <?= e($lieu) ?></span>
                <?php endif; ?>
              </p>
              <p class="event__meta">
                <span class="badge <?= e($badge['class']) ?> badge--dot"><?= e($badge['label']) ?></span>
                <?php if ($corbeille): ?>
                  <span class="badge badge--neutral">Dans la corbeille</span>
                  <?php if ($deletedAt !== false): ?>
                    <span class="dot" aria-hidden="true"></span>
                    <time datetime="<?= e(date('c', $deletedAt)) ?>">Supprimé le <?= e(date_fr($deletedAt)) ?></time>
                  <?php endif; ?>
                <?php endif; ?>
                <?php if ($complet): ?>
                  <span class="badge badge--warning"><?= icon('users') ?> Complet</span>
                <?php elseif ($capacite > 0): ?>
                  <span><?= icon('users') ?> <?= $inscrits ?> / <?= $capacite ?> inscrit<?= $capacite > 1 ? 's' : '' ?></span>
                <?php endif; ?>
              </p>
              <?php if ($description !== ''): ?>
                <p class="event__desc"><?= e(excerpt($description, 150)) ?></p>
              <?php endif; ?>
            </div>
            <?php if ($corbeille): ?>
              <div class="event__actions">
                <form method="post" action="<?= e(url('/evenements/' . (int) ($evenement['id'] ?? 0) . '/restaurer')) ?>">
                  <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                  <button class="btn btn--secondary btn--sm" type="submit">
                    <?= icon('check') ?> Restaurer
                  </button>
                </form>
              </div>
            <?php elseif ($modeGestion): ?>
              <div class="event__actions">
                <a class="btn btn--secondary btn--sm" href="<?= e(url('/evenements/' . (int) ($evenement['id'] ?? 0) . '/modifier')) ?>">
                  <?= icon('edit') ?> Modifier
                </a>
                <button class="btn btn--danger btn--sm" type="button" data-modal-open
                    data-confirm-action="<?= e(url('/evenements/' . (int) ($evenement['id'] ?? 0) . '/supprimer')) ?>">
                  <?= icon('trash') ?> Supprimer
                </button>
              </div>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    </section>

    <?php if (!$modeGestion && !$corbeille) partial('pagination', [
        'page' => $page,
        'pages' => $pages,
        'baseUrl' => url('/evenements'),
        'query' => $queryConservee,
        'label' => 'Pagination des événements',
    ]); ?>
  <?php endif; ?>
</div>
<?php if ($modeGestion): ?>
  <?php partial('confirm_modal', [
      'id' => 'confirmModal',
      'title' => 'Déplacer cet événement dans la corbeille ?',
      'text' => 'L’événement sera masqué aux étudiants. Vous pourrez le restaurer depuis la corbeille.',
      'confirmLabel' => 'Déplacer dans la corbeille',
      'action' => '#',
      'csrf' => $csrf,
  ]); ?>
<?php endif; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
