<?php
$users = is_array($users ?? null) ? $users : [];
$filters = is_array($filters ?? null) ? $filters : [];
$total = (int) ($total ?? 0);
$page = max(1, (int) ($page ?? 1));
$pages = max(1, (int) ($pages ?? 1));
$csrf = (string) ($csrf ?? '');
$pendingCount = (int) ($pendingCount ?? 0);
$demandesCount = (int) ($demandesCount ?? 0);

$filters = array_merge([
    'q' => '',
    'role' => '',
    'statut' => '',
    'etat' => '',
    'tri' => 'nom',
    'ordre' => 'asc',
], $filters);

$roleLabels = [
    'etudiant' => 'Étudiant',
    'responsable' => 'Responsable',
    'admin' => 'Administrateur',
];

$roleBadges = [
    'etudiant' => 'badge--neutral',
    'responsable' => 'badge--info',
    'admin' => 'badge--warning',
];

$statutLabels = [
    'en_attente' => 'En attente',
    'approuve' => 'Approuvé',
    'refuse' => 'Refusé',
];

$hasFilters = $filters['q'] !== '' || $filters['role'] !== ''
    || $filters['statut'] !== '' || $filters['etat'] !== '';

$query = array_filter([
    'q' => (string) $filters['q'],
    'role' => (string) $filters['role'],
    'statut' => (string) $filters['statut'],
    'etat' => (string) $filters['etat'],
    'tri' => (string) $filters['tri'],
    'ordre' => (string) $filters['ordre'],
], static fn ($value) => $value !== '');

$sortLink = static function (string $column) use ($filters, $query): string {
    $order = ($filters['tri'] === $column && $filters['ordre'] === 'asc') ? 'desc' : 'asc';
    $next = $query;
    $next['tri'] = $column;
    $next['ordre'] = $order;

    return url('/utilisateurs') . '?' . http_build_query($next);
};

$sortArrow = static function (string $column) use ($filters): string {
    if ($filters['tri'] !== $column) {
        return '';
    }

    return $filters['ordre'] === 'asc' ? ' ↑' : ' ↓';
};

$pageTitle = 'Utilisateurs';
$activeNav = 'utilisateurs';
$breadcrumbs = [['label' => 'Utilisateurs', 'href' => null]];

ob_start();
?>
<div class="page-head">
    <div class="page-head__titles">
        <span class="hero__eyebrow"><?= icon('users') ?> Administration</span>
        <h1 class="hero__title">Utilisateurs</h1>
        <p class="hero__text">
            <?= $total ?> compte<?= $total > 1 ? 's' : '' ?> au total.
        </p>
    </div>

    <div class="page-head__actions">
        <a class="btn btn--primary" href="<?= e(url('/utilisateurs-en-attente')) ?>">
            <?= icon('clock') ?> Comptes en attente
            <?php if ($pendingCount > 0): ?>
                <span class="nav-badge"><?= $pendingCount ?></span>
            <?php endif; ?>
        </a>
        <a class="btn btn--secondary" href="<?= e(url('/demandes-compte')) ?>">
            <?= icon('file') ?> Demandes
            <?php if ($demandesCount > 0): ?>
                <span class="nav-badge"><?= $demandesCount ?></span>
            <?php endif; ?>
        </a>
        <a class="btn btn--ghost" href="<?= e(url('/utilisateurs-corbeille')) ?>">
            <?= icon('trash') ?> Corbeille
        </a>
    </div>
</div>

<form class="toolbar" method="get" action="<?= e(url('/utilisateurs')) ?>">
    <input class="form-input toolbar__search" type="search" name="q"
        value="<?= e((string) $filters['q']) ?>" placeholder="Rechercher un nom ou un e-mail…"
        aria-label="Rechercher un utilisateur">

    <div class="toolbar__group">
        <select class="form-select" name="role" aria-label="Filtrer par rôle">
            <option value="">Tous les rôles</option>
            <?php foreach ($roleLabels as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= $filters['role'] === $value ? 'selected' : '' ?>>
                    <?= e($label) ?>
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

        <select class="form-select" name="etat" aria-label="Filtrer par état">
            <option value="">Tous les états</option>
            <option value="actif" <?= $filters['etat'] === 'actif' ? 'selected' : '' ?>>Actifs</option>
            <option value="inactif" <?= $filters['etat'] === 'inactif' ? 'selected' : '' ?>>Inactifs</option>
        </select>

        <input type="hidden" name="tri" value="<?= e((string) $filters['tri']) ?>">
        <input type="hidden" name="ordre" value="<?= e((string) $filters['ordre']) ?>">

        <button class="btn btn--secondary btn--sm" type="submit">
            <?= icon('filter') ?> Filtrer
        </button>
        <a class="btn btn--ghost btn--sm" href="<?= e(url('/utilisateurs')) ?>">Réinitialiser</a>
    </div>
</form>

<div class="section-space" aria-hidden="true"></div>

<?php if ($users === []): ?>
    <?php partial('empty_state', [
        'icon' => 'users',
        'title' => $hasFilters ? 'Aucun compte ne correspond' : 'Aucun compte pour le moment',
        'text' => $hasFilters
            ? 'Modifiez votre recherche ou réinitialisez les filtres.'
            : 'Les nouveaux comptes apparaîtront ici après leur inscription.',
        'action' => $hasFilters
            ? ['label' => 'Réinitialiser les filtres', 'href' => url('/utilisateurs'), 'icon' => 'filter']
            : ['label' => 'Voir les comptes en attente', 'href' => url('/utilisateurs-en-attente'), 'icon' => 'clock'],
    ]); ?>
<?php else: ?>
    <section class="card" aria-labelledby="users-list-title">
        <div class="card__head">
            <div>
                <h2 class="card__title" id="users-list-title">Comptes utilisateurs</h2>
                <p class="card__sub"><?= $total ?> compte<?= $total > 1 ? 's' : '' ?></p>
            </div>
        </div>
        <div class="card__body">
          <div class="table-wrap" role="region" aria-label="Liste des utilisateurs" tabindex="0">
            <table class="table">
                <thead>
                    <tr>
                        <th><a href="<?= e($sortLink('nom')) ?>">Nom<?= $sortArrow('nom') ?></a></th>
                        <th><a href="<?= e($sortLink('email')) ?>">E-mail<?= $sortArrow('email') ?></a></th>
                        <th><a href="<?= e($sortLink('role')) ?>">Rôle<?= $sortArrow('role') ?></a></th>
                        <th>Groupe</th>
                        <th><a href="<?= e($sortLink('statut')) ?>">Statut<?= $sortArrow('statut') ?></a></th>
                        <th>Activation</th>
                        <th class="table__actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $account): ?>
                        <?php
                        $id = (int) $account['id'];
                        $isSelf = (int) ($user['id'] ?? 0) === $id;
                        $actif = (int) $account['actif'] === 1;
                        $role = (string) $account['role'];
                        $statut = (string) $account['statut'];
                        $nomComplet = trim((string) $account['prenom'] . ' ' . (string) $account['nom']);
                        ?>
                        <tr>
                            <td data-label="Nom">
                                <span class="table__title"><?= e($nomComplet) ?></span>
                                <?php if ($isSelf): ?>
                                    <span class="badge badge--sun">Vous</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="E-mail"><?= e((string) $account['email']) ?></td>
                            <td data-label="Rôle">
                                <span class="badge <?= e($roleBadges[$role] ?? 'badge--neutral') ?>">
                                    <?= e($roleLabels[$role] ?? ucfirst($role)) ?>
                                </span>
                            </td>
                            <td data-label="Groupe"><?= e((string) ($account['groupe'] ?: '—')) ?></td>
                            <td data-label="Statut">
                                <span class="badge <?= e(statut_badge($statut)) ?>">
                                    <?= e(statut_label($statut)) ?>
                                </span>
                            </td>
                            <td data-label="Activation">
                                <span class="badge <?= $actif ? 'badge--success' : 'badge--neutral' ?>">
                                    <?= $actif ? 'Actif' : 'Inactif' ?>
                                </span>
                            </td>
                            <td class="table__actions" data-label="Actions">
                                <a class="btn btn--ghost btn--sm btn--icon"
                                    href="<?= e(url('/utilisateur?id=' . $id)) ?>"
                                    aria-label="Voir <?= e($nomComplet) ?>">
                                    <?= icon('eye') ?>
                                </a>

                                <?php if (!$isSelf && $statut === 'approuve'): ?>
                                    <form method="post" action="<?= e(url('/utilisateur-statut')) ?>"
                                        <?php if ($actif): ?>data-confirm="Désactiver le compte de <?= e($nomComplet) ?> ?"<?php endif; ?>>
                                        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                                        <input type="hidden" name="id" value="<?= $id ?>">
                                        <button class="btn btn--danger-outline btn--sm btn--icon" type="submit"
                                            aria-label="<?= $actif ? 'Désactiver' : 'Activer' ?> <?= e($nomComplet) ?>">
                                            <?= icon($actif ? 'x' : 'check') ?>
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <?php if (!$isSelf): ?>
                                    <form method="post" action="<?= e(url('/utilisateur-supprimer')) ?>"
                                        data-confirm="Supprimer le compte de <?= e($nomComplet) ?> ?">
                                        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                                        <input type="hidden" name="id" value="<?= $id ?>">
                                        <button class="btn btn--danger-outline btn--sm btn--icon" type="submit"
                                            aria-label="Supprimer <?= e($nomComplet) ?>">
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
        'baseUrl' => url('/utilisateurs'),
        'query' => $query,
        'label' => 'Pagination des utilisateurs',
    ]); ?>
<?php endif; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
