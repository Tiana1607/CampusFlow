<?php
$produits = is_array($produits ?? null) ? $produits : [];
$categories = is_array($categories ?? null) ? $categories : [];
$filters = is_array($filters ?? null) ? $filters : [];
$canManage = (bool) ($canManage ?? false);
$total = (int) ($total ?? 0);
$page = (int) ($page ?? 1);
$pages = (int) ($pages ?? 1);
$csrf = (string) ($csrf ?? '');

$filters = array_merge(['q' => '', 'categorie_id' => 0, 'type' => '', 'statut' => '', 'tri' => 'recent', 'corbeille' => false, 'page' => 1], $filters);
$hasFilters = $filters['q'] !== '' || (int) $filters['categorie_id'] > 0 || $filters['type'] !== '' || $filters['statut'] !== '' || !empty($filters['corbeille']);

$query = array_filter([
    'q' => (string) $filters['q'],
    'categorie_id' => (int) $filters['categorie_id'] > 0 ? (int) $filters['categorie_id'] : '',
    'type' => (string) $filters['type'],
    'statut' => (string) $filters['statut'],
    'tri' => (string) $filters['tri'],
    'corbeille' => !empty($filters['corbeille']) ? '1' : '',
], static fn($value) => $value !== '' && $value !== false);

$pageTitle = 'Catalogue';
$activeNav = 'catalogue';
$breadcrumbs = [['label' => 'Catalogue', 'href' => null]];

ob_start();
?>
<div class="page-head">
    <div class="page-head__titles">
        <span class="hero__eyebrow"><?= icon('file') ?> CampusFlow</span>
        <h1 class="hero__title">Catalogue</h1>
        <p class="hero__text"><?= $total ?> article<?= $total > 1 ? 's' : '' ?>. Services et billets du campus.</p>
    </div>
    <div class="page-head__actions">
        <?php if ($canManage): ?>
            <a class="btn btn--primary" href="<?= e(url('/catalogue-creer')) ?>"><?= icon('plus') ?> Nouvel article</a>
        <?php endif; ?>
    </div>
</div>

<form class="toolbar" method="get" action="<?= e(url('/catalogue')) ?>" role="search">
    <input class="form-input toolbar__search" type="search" name="q" value="<?= e((string) $filters['q']) ?>" placeholder="Rechercher un article…" aria-label="Rechercher un article">
    <div class="toolbar__group">
        <select class="form-select" name="categorie_id" aria-label="Filtrer par catégorie">
            <option value="">Toutes les catégories</option>
            <?php foreach ($categories as $categorie): ?>
                <option value="<?= (int) $categorie['id'] ?>" <?= (int) $filters['categorie_id'] === (int) $categorie['id'] ? 'selected' : '' ?>><?= e((string) $categorie['nom']) ?></option>
            <?php endforeach; ?>
        </select>
        <select class="form-select" name="type" aria-label="Filtrer par type">
            <option value="">Tous les types</option>
            <option value="service" <?= $filters['type'] === 'service' ? 'selected' : '' ?>>Services</option>
            <option value="billet" <?= $filters['type'] === 'billet' ? 'selected' : '' ?>>Billets</option>
        </select>
        <?php if ($canManage): ?>
            <select class="form-select" name="statut" aria-label="Filtrer par statut">
                <option value="">Tous les statuts</option>
                <option value="actif" <?= $filters['statut'] === 'actif' ? 'selected' : '' ?>>Actif</option>
                <option value="inactif" <?= $filters['statut'] === 'inactif' ? 'selected' : '' ?>>Inactif</option>
            </select>
            <select class="form-select" name="corbeille" aria-label="Affichage">
                <option value="" <?= empty($filters['corbeille']) ? 'selected' : '' ?>>Actifs</option>
                <option value="1" <?= !empty($filters['corbeille']) ? 'selected' : '' ?>>Corbeille</option>
            </select>
        <?php endif; ?>
        <select class="form-select" name="tri" aria-label="Trier">
            <option value="recent" <?= $filters['tri'] === 'recent' ? 'selected' : '' ?>>Plus récents</option>
            <option value="nom" <?= $filters['tri'] === 'nom' ? 'selected' : '' ?>>Nom</option>
            <option value="prix_asc" <?= $filters['tri'] === 'prix_asc' ? 'selected' : '' ?>>Prix croissant</option>
            <option value="prix_desc" <?= $filters['tri'] === 'prix_desc' ? 'selected' : '' ?>>Prix décroissant</option>
        </select>
        <button class="btn btn--secondary btn--sm" type="submit"><?= icon('filter') ?> Filtrer</button>
        <a class="btn btn--ghost btn--sm" href="<?= e(url('/catalogue')) ?>">Réinitialiser</a>
    </div>
</form>

<div class="section-space" aria-hidden="true"></div>

<?php if ($produits === []): ?>
    <?php partial('empty_state', [
        'icon' => 'inbox',
        'title' => $hasFilters ? 'Aucun résultat' : 'Aucun article',
        'text' => $hasFilters ? 'Aucun article ne correspond à ces filtres.' : 'Le catalogue ne contient pas encore d’article.',
    ]); ?>
<?php else: ?>
    <div class="table-wrap" role="region" aria-label="Catalogue" tabindex="0">
        <table class="table">
            <thead>
                <tr>
                    <th>Article</th>
                    <th>Type</th>
                    <th>Catégorie</th>
                    <th>Prix</th>
                    <th>Statut</th>
                    <th class="table__actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($produits as $produit): ?>
                    <tr>
                        <td data-label="Article">
                            <span class="table__title"><?= e((string) $produit['nom']) ?></span>
                            <?php if (($produit['type'] ?? '') === 'billet' && !empty($produit['evenement_titre'])): ?>
                                <div class="muted"><?= icon('calendar') ?> <?= e((string) $produit['evenement_titre']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td data-label="Type">
                            <span class="badge <?= $produit['type'] === 'billet' ? 'badge--info' : 'badge--neutral' ?>">
                                <?= $produit['type'] === 'billet' ? 'Billet' : 'Service' ?>
                            </span>
                        </td>
                        <td data-label="Catégorie"><?= e((string) ($produit['categorie_nom'] ?? '')) ?></td>
                        <td data-label="Prix"><?= number_format((int) $produit['prix'], 0, ',', ' ') ?> MGA</td>
                        <td data-label="Statut">
                            <?php if (!empty($produit['deleted_at'])): ?>
                                <span class="badge badge--danger">Supprimé</span>
                            <?php else: ?>
                                <span class="badge <?= $produit['statut'] === 'actif' ? 'badge--success' : 'badge--warning' ?>">
                                    <?= $produit['statut'] === 'actif' ? 'Actif' : 'Inactif' ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="table__actions" data-label="Actions">
                            <a class="btn btn--ghost btn--sm btn--icon" href="<?= e(url('/catalogue-produit?id=' . (int) $produit['id'])) ?>" aria-label="Voir <?= e((string) $produit['nom']) ?>">
                                <?= icon('eye') ?>
                            </a>
                            <?php if ($canManage && empty($produit['deleted_at'])): ?>
                                <a class="btn btn--ghost btn--sm btn--icon" href="<?= e(url('/catalogue-modifier?id=' . (int) $produit['id'])) ?>" aria-label="Modifier <?= e((string) $produit['nom']) ?>">
                                    <?= icon('edit') ?>
                                </a>
                                <form method="post" action="<?= e(url('/catalogue-statut')) ?>">
                                    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $produit['id'] ?>">
                                    <input type="hidden" name="statut" value="<?= $produit['statut'] === 'actif' ? 'inactif' : 'actif' ?>">
                                    <button class="btn btn--ghost btn--sm btn--icon" type="submit" aria-label="<?= $produit['statut'] === 'actif' ? 'Désactiver' : 'Activer' ?> <?= e((string) $produit['nom']) ?>" title="<?= $produit['statut'] === 'actif' ? 'Désactiver' : 'Activer' ?>">
                                        <?= icon($produit['statut'] === 'actif' ? 'x' : 'check') ?>
                                    </button>
                                </form>
                                <form method="post" action="<?= e(url('/catalogue-supprimer')) ?>" data-confirm="Supprimer « <?= e((string) $produit['nom']) ?> » ?">
                                    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $produit['id'] ?>">
                                    <button class="btn btn--danger-outline btn--sm btn--icon" type="submit" aria-label="Supprimer <?= e((string) $produit['nom']) ?>">
                                        <?= icon('trash') ?>
                                    </button>
                                </form>
                            <?php elseif ($canManage && !empty($produit['deleted_at'])): ?>
                                <form method="post" action="<?= e(url('/catalogue-restaurer')) ?>">
                                    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $produit['id'] ?>">
                                    <button class="btn btn--secondary btn--sm" type="submit">Restaurer</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($pages > 1): ?>
        <nav class="pagination" aria-label="Pagination">
            <?php for ($i = 1; $i <= $pages; $i++): ?>
                <?php $q = $query; $q['page'] = $i; ?>
                <a class="btn btn--sm <?= $i === $page ? 'btn--primary' : 'btn--ghost' ?>" href="<?= e(url('/catalogue') . '?' . http_build_query($q)) ?>" <?= $i === $page ? 'aria-current="page"' : '' ?>><?= $i ?></a>
            <?php endfor; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
