<?php
$corbeille = (bool) ($corbeille ?? false);
$categories = is_array($categories ?? null) ? $categories : [];
$products = is_array($products ?? null) ? $products : [];
$csrf = (string) ($csrf ?? '');
$pageTitle = $corbeille ? 'Corbeille du catalogue' : 'Gestion du catalogue';
$activeNav = 'catalogue-admin';
$breadcrumbs = [
    ['label' => 'Tableau de bord', 'href' => url('/espace-administrateur')],
    ['label' => 'Catalogue'],
    ['label' => $corbeille ? 'Corbeille' : 'Gestion'],
];

ob_start();
?>
<div class="page-head">
    <div class="page-head__titles">
        <span class="hero__eyebrow"><?= icon('file') ?> Administration</span>
        <h1 class="hero__title"><?= e($pageTitle) ?></h1>
        <p class="hero__text">
            <?= $corbeille
                ? 'Restaurez les catégories et produits déplacés dans la corbeille.'
                : 'Gérez les catégories, les services et les billets proposés aux étudiants.' ?>
        </p>
    </div>
    <div class="page-head__actions">
        <?php if ($corbeille): ?>
            <a class="btn btn--secondary" href="<?= e(url('/catalogue-admin')) ?>">
                <?= icon('chevron-left') ?> Retour au catalogue
            </a>
        <?php else: ?>
            <a class="btn btn--secondary" href="<?= e(url('/catalogue-admin?mode=corbeille')) ?>">
                <?= icon('trash') ?> Corbeille
            </a>
            <a class="btn btn--secondary" href="<?= e(url('/catalogue-admin/categories/nouvelle')) ?>">
                <?= icon('plus') ?> Nouvelle catégorie
            </a>
            <a class="btn btn--primary" href="<?= e(url('/catalogue-admin/produits/nouveau')) ?>">
                <?= icon('plus') ?> Nouveau produit
            </a>
        <?php endif; ?>
    </div>
</div>

<section class="card" aria-labelledby="catalogue-categories-title">
    <div class="card__head">
        <div>
            <h2 class="card__title" id="catalogue-categories-title"><?= $corbeille ? 'Catégories supprimées' : 'Catégories' ?></h2>
            <p class="card__sub"><?= count($categories) ?> catégorie<?= count($categories) === 1 ? '' : 's' ?></p>
        </div>
    </div>
    <div class="card__body">
        <?php if ($categories === []): ?>
            <?php partial('empty_state', [
                'icon' => 'file',
                'title' => $corbeille ? 'Aucune catégorie dans la corbeille' : 'Aucune catégorie',
                'text' => $corbeille ? 'Les catégories supprimées apparaîtront ici.' : 'Créez une catégorie pour organiser les produits.',
                'action' => !$corbeille ? ['label' => 'Créer une catégorie', 'href' => url('/catalogue-admin/categories/nouvelle'), 'icon' => 'plus'] : null,
            ]); ?>
        <?php else: ?>
            <div class="table-wrap" role="region" aria-label="Catégories du catalogue" tabindex="0">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nom</th>
                            <th>Description</th>
                            <th>Produits</th>
                            <?php if (!$corbeille): ?><th>Statut</th><?php endif; ?>
                            <th class="table__actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $category): ?>
                            <?php $id = (int) $category['id']; ?>
                            <tr>
                                <td data-label="Nom"><span class="table__title"><?= e((string) $category['nom']) ?></span></td>
                                <td data-label="Description"><?= e((string) ($category['description'] ?? '—')) ?></td>
                                <td data-label="Produits"><?= (int) ($category['produits'] ?? 0) ?></td>
                                <?php if (!$corbeille): ?>
                                    <td data-label="Statut">
                                        <span class="badge <?= $category['statut'] === 'actif' ? 'badge--success' : 'badge--neutral' ?>">
                                            <?= $category['statut'] === 'actif' ? 'Active' : 'Inactive' ?>
                                        </span>
                                    </td>
                                <?php endif; ?>
                                <td class="table__actions" data-label="Actions">
                                    <div class="feed__actions">
                                        <?php if ($corbeille): ?>
                                            <form method="post" action="<?= e(url('/catalogue-admin/categories/' . $id . '/restaurer')) ?>">
                                                <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                                                <button class="btn btn--secondary btn--sm" type="submit"><?= icon('check') ?> Restaurer</button>
                                            </form>
                                        <?php else: ?>
                                            <a class="btn btn--secondary btn--sm" href="<?= e(url('/catalogue-admin/categories/' . $id . '/modifier')) ?>">
                                                <?= icon('edit') ?> Modifier
                                            </a>
                                            <form method="post" action="<?= e(url('/catalogue-admin/categories/' . $id . '/statut')) ?>">
                                                <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                                                <input type="hidden" name="statut" value="<?= $category['statut'] === 'actif' ? 'inactif' : 'actif' ?>">
                                                <button class="btn btn--ghost btn--sm" type="submit">
                                                    <?= $category['statut'] === 'actif' ? 'Désactiver' : 'Activer' ?>
                                                </button>
                                            </form>
                                            <button class="btn btn--danger-outline btn--sm" type="button" data-modal-open
                                                data-confirm-action="<?= e(url('/catalogue-admin/categories/' . $id . '/supprimer')) ?>"
                                                data-confirm-title="Déplacer cette catégorie dans la corbeille ?"
                                                data-confirm-text="La catégorie ne pourra être supprimée que si aucun produit actif ne lui est rattaché."
                                                data-confirm-label="Déplacer dans la corbeille">
                                                <?= icon('trash') ?> Supprimer
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>

<div class="section-space" aria-hidden="true"></div>

<section class="card" aria-labelledby="catalogue-products-title">
    <div class="card__head">
        <div>
            <h2 class="card__title" id="catalogue-products-title"><?= $corbeille ? 'Produits supprimés' : 'Services et billets' ?></h2>
            <p class="card__sub"><?= count($products) ?> produit<?= count($products) === 1 ? '' : 's' ?></p>
        </div>
    </div>
    <div class="card__body">
        <?php if ($products === []): ?>
            <?php partial('empty_state', [
                'icon' => 'file',
                'title' => $corbeille ? 'Aucun produit dans la corbeille' : 'Aucun produit au catalogue',
                'text' => $corbeille ? 'Les produits supprimés apparaîtront ici.' : 'Ajoutez un service ou un billet pour commencer.',
                'action' => !$corbeille ? ['label' => 'Créer un produit', 'href' => url('/catalogue-admin/produits/nouveau'), 'icon' => 'plus'] : null,
            ]); ?>
        <?php else: ?>
            <div class="table-wrap" role="region" aria-label="Produits du catalogue" tabindex="0">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Produit</th>
                            <th>Catégorie</th>
                            <th>Type / événement</th>
                            <th>Prix</th>
                            <?php if (!$corbeille): ?><th>Statut</th><?php endif; ?>
                            <th class="table__actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                            <?php
                            $id = (int) $product['id'];
                            $isActive = $product['statut'] === 'actif';
                            $isTicket = $product['type'] === 'billet';
                            ?>
                            <tr>
                                <td data-label="Produit">
                                    <span class="table__title"><?= e((string) $product['nom']) ?></span>
                                    <?php if (!empty($product['description'])): ?>
                                        <span class="table__sub"><?= e((string) $product['description']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Catégorie"><?= e((string) $product['categorie_nom']) ?></td>
                                <td data-label="Type / événement">
                                    <span class="badge <?= $isTicket ? 'badge--info' : 'badge--neutral' ?>"><?= $isTicket ? 'Billet' : 'Service' ?></span>
                                    <?php if ($isTicket && !empty($product['evenement_titre'])): ?>
                                        <span class="table__sub"><?= e((string) $product['evenement_titre']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Prix"><?= number_format((int) $product['prix'], 0, ',', ' ') ?> MGA</td>
                                <?php if (!$corbeille): ?>
                                    <td data-label="Statut">
                                        <span class="badge <?= $isActive ? 'badge--success' : 'badge--neutral' ?>"><?= $isActive ? 'Actif' : 'Inactif' ?></span>
                                    </td>
                                <?php endif; ?>
                                <td class="table__actions" data-label="Actions">
                                    <div class="feed__actions">
                                        <?php if ($corbeille): ?>
                                            <form method="post" action="<?= e(url('/catalogue-admin/produits/' . $id . '/restaurer')) ?>">
                                                <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                                                <button class="btn btn--secondary btn--sm" type="submit"><?= icon('check') ?> Restaurer</button>
                                            </form>
                                        <?php else: ?>
                                            <a class="btn btn--secondary btn--sm" href="<?= e(url('/catalogue-admin/produits/' . $id . '/modifier')) ?>">
                                                <?= icon('edit') ?> Modifier
                                            </a>
                                            <form method="post" action="<?= e(url('/catalogue-admin/produits/' . $id . '/statut')) ?>">
                                                <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                                                <input type="hidden" name="statut" value="<?= $isActive ? 'inactif' : 'actif' ?>">
                                                <button class="btn btn--ghost btn--sm" type="submit"><?= $isActive ? 'Désactiver' : 'Activer' ?></button>
                                            </form>
                                            <button class="btn btn--danger-outline btn--sm" type="button" data-modal-open
                                                data-confirm-action="<?= e(url('/catalogue-admin/produits/' . $id . '/supprimer')) ?>"
                                                data-confirm-title="Déplacer ce produit dans la corbeille ?"
                                                data-confirm-text="Un produit déjà référencé par une commande ne peut pas être supprimé. Vous pourrez le restaurer si la suppression est possible."
                                                data-confirm-label="Déplacer dans la corbeille">
                                                <?= icon('trash') ?> Supprimer
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
