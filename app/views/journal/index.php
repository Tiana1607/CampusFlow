<?php
$entrees = is_array($entrees ?? null) ? $entrees : [];
$filters = is_array($filters ?? null) ? $filters : [];
$utilisateurs = is_array($utilisateurs ?? null) ? $utilisateurs : [];
$actions = is_array($actions ?? null) ? $actions : [];
$total = (int) ($total ?? 0);
$page = max(1, (int) ($page ?? 1));
$pages = max(1, (int) ($pages ?? 1));
$parPage = (int) ($parPage ?? 20);

$filters = array_merge([
    'user_id' => 0,
    'action' => '',
    'date' => '',
], $filters);

$hasFilters = (int) $filters['user_id'] > 0
    || $filters['action'] !== ''
    || $filters['date'] !== '';

$pageTitle = 'Journal d’activité';
$activeNav = 'journal';
$breadcrumbs = [['label' => 'Journal d’activité', 'href' => null]];
$objetLabels = [
    'user' => 'Utilisateur',
    'cours' => 'Cours',
    'annonce' => 'Annonce',
    'demande' => 'Demande',
    'parametres' => 'Paramètres',
    'salle' => 'Salle',
    'evenement' => 'Événement',
];

$query = array_filter([
    'user_id' => (int) $filters['user_id'] > 0 ? (string) (int) $filters['user_id'] : '',
    'action' => (string) $filters['action'],
    'date' => (string) $filters['date'],
], static fn ($value) => $value !== '');

ob_start();
?>
<div class="page-head">
    <div class="page-head__titles">
        <span class="hero__eyebrow"><?= icon('chart') ?> Administration</span>
        <h1 class="hero__title">Journal d’activité</h1>
        <p class="hero__text">
            <?= $total ?> entrée<?= $total > 1 ? 's' : '' ?>, <?= $parPage ?> par page.
        </p>
    </div>

    <div class="page-head__actions">
        <a class="btn btn--secondary" href="<?= e(url('/utilisateurs')) ?>">
            <?= icon('users') ?> Utilisateurs
        </a>
        <a class="btn btn--ghost" href="<?= e(url('/parametres')) ?>">
            <?= icon('settings') ?> Paramètres
        </a>
    </div>
</div>

<form class="toolbar" method="get" action="<?= e(url('/journal')) ?>">
    <div class="toolbar__group">
        <select class="form-select" name="user_id" aria-label="Filtrer par utilisateur">
            <option value="0">Tous les utilisateurs</option>
            <?php foreach ($utilisateurs as $utilisateur): ?>
                <?php $label = trim((string) $utilisateur['prenom'] . ' ' . (string) $utilisateur['nom']); ?>
                <option value="<?= (int) $utilisateur['id'] ?>"
                    <?= (int) $filters['user_id'] === (int) $utilisateur['id'] ? 'selected' : '' ?>>
                    <?= e($label !== '' ? $label : (string) $utilisateur['email']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select class="form-select" name="action" aria-label="Filtrer par action">
            <option value="">Toutes les actions</option>
            <?php foreach ($actions as $action): ?>
                <option value="<?= e((string) $action['action']) ?>"
                    <?= $filters['action'] === (string) $action['action'] ? 'selected' : '' ?>>
                    <?= e(\app\models\Journal::actionLabel((string) $action['action'])) ?>
                    (<?= (int) $action['total'] ?>)
                </option>
            <?php endforeach; ?>
        </select>

        <input class="form-input" type="date" name="date" value="<?= e((string) $filters['date']) ?>"
            aria-label="Filtrer par date">

        <button class="btn btn--secondary btn--sm" type="submit">
            <?= icon('filter') ?> Filtrer
        </button>
        <a class="btn btn--ghost btn--sm" href="<?= e(url('/journal')) ?>">Réinitialiser</a>
    </div>
</form>

<div class="section-space" aria-hidden="true"></div>

<?php if ($entrees === []): ?>
    <?php partial('empty_state', [
        'icon' => 'chart',
        'title' => $hasFilters ? 'Aucune entrée ne correspond' : 'Aucune activité enregistrée',
        'text' => $hasFilters
            ? 'Modifiez vos filtres ou réinitialisez la recherche.'
            : 'Les actions des utilisateurs apparaîtront ici.',
        'action' => $hasFilters
            ? ['label' => 'Réinitialiser les filtres', 'href' => url('/journal'), 'icon' => 'filter']
            : null,
    ]); ?>
<?php else: ?>
    <section class="card" aria-labelledby="journal-list-title">
        <div class="card__head">
            <div>
                <h2 class="card__title" id="journal-list-title">Activité récente</h2>
                <p class="card__sub"><?= $total ?> entrée<?= $total > 1 ? 's' : '' ?></p>
            </div>
        </div>
        <div class="card__body">
          <div class="table-wrap" role="region" aria-label="Journal d’activité" tabindex="0">
            <table class="table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Utilisateur</th>
                        <th>Action</th>
                        <th>Objet</th>
                        <th>Détails</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($entrees as $entree): ?>
                        <?php
                        $timestamp = strtotime((string) $entree['created_at']);
                        $utilisateur = trim((string) ($entree['prenom'] ?? '') . ' ' . (string) ($entree['nom'] ?? ''));
                        $objetType = (string) ($entree['objet_type'] ?? '');
                        $objetId = (int) ($entree['objet_id'] ?? 0);
                        ?>
                        <tr>
                            <td data-label="Date">
                                <span class="table__title">
                                    <?= $timestamp !== false ? e(date_fr($timestamp)) : e((string) $entree['created_at']) ?>
                                </span>
                                <?php if ($timestamp !== false): ?>
                                    <span class="table__sub"><?= e(date('H:i', $timestamp)) ?></span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Utilisateur">
                                <?php if ((int) ($entree['user_id'] ?? 0) > 0): ?>
                                    <a class="table__title" href="<?= e(url('/utilisateur?id=' . (int) $entree['user_id'])) ?>">
                                        <?= e($utilisateur !== '' ? $utilisateur : (string) ($entree['email'] ?? '')) ?>
                                    </a>
                                    <?php if (!empty($entree['email']) && $utilisateur !== ''): ?>
                                        <span class="table__sub"><?= e((string) $entree['email']) ?></span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="muted">Système</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Action">
                                <span class="badge badge--info">
                                    <?= e(\app\models\Journal::actionLabel((string) $entree['action'])) ?>
                                </span>
                            </td>
                            <td data-label="Objet">
                                <?php if ($objetType === 'user' && $objetId > 0): ?>
                                    <a href="<?= e(url('/utilisateur?id=' . $objetId)) ?>">Utilisateur #<?= $objetId ?></a>
                                <?php elseif ($objetType === 'cours' && $objetId > 0): ?>
                                    <a href="<?= e(url('/cours?id=' . $objetId)) ?>">Cours #<?= $objetId ?></a>
                                <?php elseif ($objetType !== ''): ?>
                                    <?= e($objetLabels[$objetType] ?? ucfirst(str_replace('_', ' ', $objetType))) ?>
                                    <?php if ($objetId > 0): ?>
                                        #<?= $objetId ?>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Détails">
                                <?php if (!empty($entree['details'])): ?>
                                    <?= e((string) $entree['details']) ?>
                                <?php else: ?>
                                    <span class="muted">—</span>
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
        'baseUrl' => url('/journal'),
        'query' => $query,
        'label' => 'Pagination du journal d’activité',
    ]); ?>
<?php endif; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
