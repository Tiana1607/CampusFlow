<?php
$salles = is_array($salles ?? null) ? $salles : [];
$batiments = is_array($batiments ?? null) ? $batiments : [];
$filters = is_array($filters ?? null) ? $filters : [];
$canManage = (bool) ($canManage ?? false);
$total = (int) ($total ?? 0);
$page = (int) ($page ?? 1);
$pages = (int) ($pages ?? 1);
$csrf = (string) ($csrf ?? '');

$filters = array_merge([
    'q' => '',
    'batiment' => '',
    'statut' => '',
    'tri' => 'nom',
    'ordre' => 'asc',
    'page' => 1,
], $filters);

$statutLabels = [
    'disponible' => 'Disponible',
    'indisponible' => 'Indisponible',
    'maintenance' => 'Maintenance',
];

$statutBadges = [
    'disponible' => 'badge--success',
    'indisponible' => 'badge--danger',
    'maintenance' => 'badge--warning',
];

$hasFilters = $filters['q'] !== '' || $filters['batiment'] !== '' || $filters['statut'] !== '';

$query = array_filter([
    'q' => (string) $filters['q'],
    'batiment' => (string) $filters['batiment'],
    'statut' => (string) $filters['statut'],
    'tri' => (string) $filters['tri'],
    'ordre' => (string) $filters['ordre'],
], static fn($value) => $value !== '');

$sortLink = static function (string $column) use ($filters, $query): string {
    $order = ($filters['tri'] === $column && $filters['ordre'] === 'asc') ? 'desc' : 'asc';
    $next = $query;
    $next['tri'] = $column;
    $next['ordre'] = $order;

    return url('/salles') . '?' . http_build_query($next);
};

$sortArrow = static function (string $column) use ($filters): string {
    if ($filters['tri'] !== $column) {
        return '';
    }

    return $filters['ordre'] === 'asc' ? ' ↑' : ' ↓';
};

$pageTitle = 'Salles';
$activeNav = 'salles';
$breadcrumbs = [['label' => 'Salles', 'href' => null]];

ob_start();
?>
<div class="page-head">
    <div class="page-head__titles">
        <span class="hero__eyebrow">
            <?= icon('building') ?> CampusFlow
        </span>
        <h1 class="hero__title">Salles</h1>
        <p class="hero__text">
            <?= $total ?> salle
            <?= $total > 1 ? 's' : '' ?> au total.
        </p>
    </div>

    <div class="page-head__actions">
        <?php if ($canManage): ?>
            <a class="btn btn--primary" href="<?= e(url('/salle-creer')) ?>">
                <?= icon('plus') ?> Nouvelle salle
            </a>
        <?php endif; ?>
    </div>
</div>

<form class="toolbar" method="get" action="<?= e(url('/salles')) ?>" role="search">
    <input class="form-input toolbar__search" type="search" name="q" value="<?= e((string) $filters['q']) ?>"
        placeholder="Rechercher une salle…" aria-label="Rechercher une salle">

    <div class="toolbar__group">
        <select class="form-select" name="batiment" aria-label="Filtrer par bâtiment">
            <option value="">Tous les bâtiments</option>
            <?php foreach ($batiments as $batiment): ?>
                <option value="<?= e((string) $batiment) ?>" <?= $filters['batiment'] === (string) $batiment ? 'selected' : '' ?>>
                    <?= e((string) $batiment) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select class="form-select" name="statut" aria-label="Filtrer par statut">
            <option value="">Tous les statuts</option>
            <?php foreach ($statutLabels as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= $filters['statut'] === $value ? 'selected' : '' ?>>
                    <?= e($label) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <input type="hidden" name="tri" value="<?= e((string) $filters['tri']) ?>">
        <input type="hidden" name="ordre" value="<?= e((string) $filters['ordre']) ?>">

        <button class="btn btn--secondary btn--sm" type="submit">
            <?= icon('filter') ?> Filtrer
        </button>
        <a class="btn btn--ghost btn--sm" href="<?= e(url('/salles')) ?>">Réinitialiser</a>
    </div>
</form>

<div class="section-space" aria-hidden="true"></div>

<?php if ($salles === []): ?>
    <?php partial('empty_state', [
        'icon' => 'building',
        'title' => $hasFilters ? 'Aucune salle ne correspond' : 'Aucune salle pour le moment',
        'text' => $hasFilters
            ? 'Modifiez votre recherche ou réinitialisez les filtres.'
            : 'Créez une première salle pour commencer.',
        'action' => $canManage
            ? [
                'label' => $hasFilters ? 'Réinitialiser les filtres' : 'Nouvelle salle',
                'href' => $hasFilters ? url('/salles') : url('/salle-creer'),
                'icon' => $hasFilters ? 'filter' : 'plus',
            ]
            : null,
    ]); ?>
<?php else: ?>
    <section class="card" aria-labelledby="salles-list-title">
        <div class="card__head">
            <div>
                <h2 class="card__title" id="salles-list-title">Liste des salles</h2>
                <p class="card__sub"><?= $total ?> salle<?= $total > 1 ? 's' : '' ?></p>
            </div>
        </div>
        <div class="card__body">
          <div class="table-wrap" role="region" aria-label="Liste des salles" tabindex="0">
            <table class="table">
                <thead>
                    <tr>
                        <th><a href="<?= e($sortLink('nom')) ?>">Salle
                                <?= $sortArrow('nom') ?>
                            </a></th>
                        <th><a href="<?= e($sortLink('batiment')) ?>">Bâtiment
                                <?= $sortArrow('batiment') ?>
                            </a></th>
                        <th><a href="<?= e($sortLink('capacite')) ?>">Capacité
                                <?= $sortArrow('capacite') ?>
                            </a></th>
                        <th><a href="<?= e($sortLink('statut')) ?>">Statut
                                <?= $sortArrow('statut') ?>
                            </a></th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($salles as $salle): ?>
                        <?php
                        $statut = (string) $salle['statut'];
                        $badge = $statutBadges[$statut] ?? 'badge--neutral';
                        $label = $statutLabels[$statut] ?? ucfirst($statut);
                        ?>
                        <tr>
                            <td data-label="Salle">
                                <span class="table__title">
                                    <?= e((string) $salle['nom']) ?>
                                </span>
                            </td>
                            <td data-label="Bâtiment">
                                <?= e((string) $salle['batiment']) ?>
                            </td>
                            <td data-label="Capacité">
                                <?= (int) $salle['capacite'] ?> places
                            </td>
                            <td data-label="Statut">
                                <span class="badge <?= e($badge) ?>">
                                    <?= e($label) ?>
                                </span>
                            </td>
                            <td class="table__actions" data-label="Actions">
                                <a class="btn btn--ghost btn--sm btn--icon"
                                    href="<?= e(url('/salle?id=' . (int) $salle['id'])) ?>"
                                    aria-label="Voir <?= e((string) $salle['nom']) ?>">
                                    <?= icon('eye') ?>
                                </a>

                                <?php if ($canManage): ?>
                                    <a class="btn btn--ghost btn--sm btn--icon"
                                        href="<?= e(url('/salle-modifier?id=' . (int) $salle['id'])) ?>"
                                        aria-label="Modifier <?= e((string) $salle['nom']) ?>">
                                        <?= icon('edit') ?>
                                    </a>

                                    <form method="post" action="<?= e(url('/salle-supprimer')) ?>"
                                        data-confirm="Supprimer la salle <?= e((string) $salle['nom']) ?> ?">
                                        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $salle['id'] ?>">
                                        <button class="btn btn--danger-outline btn--sm btn--icon" type="submit"
                                            aria-label="Supprimer <?= e((string) $salle['nom']) ?>">
                                            <?= icon('trash') ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
          </div>
        </div>
    </section>

    <?php partial('pagination', [
        'page' => $page,
        'pages' => $pages,
        'label' => 'Pagination des salles',
        'urlFor' => static function (int $target) use ($query): string {
        $next = $query;
        $next['page'] = $target;

        return url('/salles') . '?' . http_build_query($next);
    },
    ]); ?>
<?php endif; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';