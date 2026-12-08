<?php
$users = is_array($users ?? null) ? $users : [];
$filters = is_array($filters ?? null) ? $filters : [];
$total = (int) ($total ?? 0);
$page = max(1, (int) ($page ?? 1));
$pages = max(1, (int) ($pages ?? 1));
$csrf = (string) ($csrf ?? '');

$filters = array_merge([
    'q' => '',
    'role' => '',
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

$hasFilters = $filters['q'] !== '' || $filters['role'] !== '' || $filters['etat'] !== '';

$query = array_filter([
    'q' => (string) $filters['q'],
    'role' => (string) $filters['role'],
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
        <a class="btn btn--secondary" href="<?= e(url('/utilisateurs-corbeille')) ?>">
            <?= icon('trash') ?> Corbeille
        </a>
        <a class="btn btn--primary" href="<?= e(url('/utilisateur-creer')) ?>">
            <?= icon('plus') ?> Nouveau compte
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

<div style="height: 16px"></div>

<?php if ($users === []): ?>
    <?php partial('empty_state', [
        'icon' => 'users',
        'title' => $hasFilters ? 'Aucun compte ne correspond' : 'Aucun compte pour le moment',
        'text' => $hasFilters
            ? 'Modifiez votre recherche ou réinitialisez les filtres.'
            : 'Créez un premier compte pour commencer.',
        'action' => $hasFilters
            ? ['label' => 'Réinitialiser les filtres', 'href' => url('/utilisateurs'), 'icon' => 'filter']
            : ['label' => 'Nouveau compte', 'href' => url('/utilisateur-creer'), 'icon' => 'plus'],
    ]); ?>
<?php else: ?>
    <div class="card">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th><a href="<?= e($sortLink('nom')) ?>">Nom<?= $sortArrow('nom') ?></a></th>
                        <th><a href="<?= e($sortLink('email')) ?>">E-mail<?= $sortArrow('email') ?></a></th>
                        <th><a href="<?= e($sortLink('role')) ?>">Rôle<?= $sortArrow('role') ?></a></th>
                        <th>Groupe</th>
                        <th>État</th>
                        <th>Vérifié</th>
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
                        $nomComplet = trim((string) $account['prenom'] . ' ' . (string) $account['nom']);
                        ?>
                        <tr>
                            <td>
                                <span class="table__title"><?= e($nomComplet) ?></span>
                                <?php if ($isSelf): ?>
                                    <span class="badge badge--sun">Vous</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e((string) $account['email']) ?></td>
                            <td>
                                <span class="badge <?= e($roleBadges[$role] ?? 'badge--neutral') ?>">
                                    <?= e($roleLabels[$role] ?? ucfirst($role)) ?>
                                </span>
                            </td>
                            <td><?= e((string) ($account['groupe'] ?: '—')) ?></td>
                            <td>
                                <span class="badge <?= $actif ? 'badge--success' : 'badge--danger' ?>">
                                    <?= $actif ? 'Actif' : 'Inactif' ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge <?= (int) $account['email_verifie'] === 1 ? 'badge--success' : 'badge--warning' ?>">
                                    <?= (int) $account['email_verifie'] === 1 ? 'Vérifié' : 'En attente' ?>
                                </span>
                            </td>
                            <td class="table__actions">
                                <a class="btn btn--ghost btn--sm btn--icon"
                                    href="<?= e(url('/utilisateur?id=' . $id)) ?>"
                                    aria-label="Voir <?= e($nomComplet) ?>">
                                    <?= icon('eye') ?>
                                </a>

                                <a class="btn btn--ghost btn--sm btn--icon"
                                    href="<?= e(url('/utilisateur-modifier?id=' . $id)) ?>"
                                    aria-label="Modifier <?= e($nomComplet) ?>">
                                    <?= icon('edit') ?>
                                </a>

                                <?php if (!$isSelf): ?>
                                    <form method="post" action="<?= e(url('/utilisateur-statut')) ?>"
                                        <?php if ($actif): ?>data-confirm="Désactiver le compte de <?= e($nomComplet) ?> ?"<?php endif; ?>>
                                        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                                        <input type="hidden" name="id" value="<?= $id ?>">
                                        <button class="btn btn--ghost btn--sm btn--icon" type="submit"
                                            aria-label="<?= $actif ? 'Désactiver' : 'Activer' ?> <?= e($nomComplet) ?>">
                                            <?= icon($actif ? 'x' : 'check') ?>
                                        </button>
                                    </form>

                                    <form method="post" action="<?= e(url('/utilisateur-supprimer')) ?>"
                                        data-confirm="Supprimer le compte de <?= e($nomComplet) ?> ?">
                                        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                                        <input type="hidden" name="id" value="<?= $id ?>">
                                        <button class="btn btn--ghost btn--sm btn--icon" type="submit"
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