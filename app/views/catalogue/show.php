<?php
$produit = is_array($produit ?? null) ? $produit : [];
$canManage = (bool) ($canManage ?? false);
$csrf = (string) ($csrf ?? '');
$pageTitle = (string) ($produit['nom'] ?? 'Produit');
$activeNav = 'catalogue';
$breadcrumbs = [['label' => 'Catalogue', 'href' => url('/catalogue')], ['label' => $pageTitle, 'href' => null]];

$statut = (string) ($produit['statut'] ?? 'actif');
$type = (string) ($produit['type'] ?? 'service');

ob_start();
?>
<div class="page-head">
    <div class="page-head__titles">
        <span class="hero__eyebrow"><?= icon('file') ?> CampusFlow</span>
        <h1 class="hero__title"><?= e($pageTitle) ?></h1>
        <p class="hero__text">
            <span class="badge <?= $type === 'billet' ? 'badge--info' : 'badge--neutral' ?>"><?= $type === 'billet' ? 'Billet' : 'Service' ?></span>
            <span class="badge <?= $statut === 'actif' ? 'badge--success' : 'badge--warning' ?>"><?= $statut === 'actif' ? 'Actif' : 'Inactif' ?></span>
        </p>
    </div>
    <div class="page-head__actions">
        <?php if ($canManage && empty($produit['deleted_at'])): ?>
            <a class="btn btn--primary" href="<?= e(url('/catalogue-modifier?id=' . (int) $produit['id'])) ?>">
                <?= icon('edit') ?> Modifier
            </a>
        <?php endif; ?>
        <a class="btn btn--secondary" href="<?= e(url('/catalogue')) ?>">Retour</a>
    </div>
</div>

<section class="grid grid--main">
    <div class="stack">
        <section class="card card--pad">
            <h2 class="card__title">Informations</h2>
            <div class="account-list">
                <p><span class="muted">Nom :</span> <strong><?= e((string) ($produit['nom'] ?? '')) ?></strong></p>
                <p><span class="muted">Type :</span> <strong><?= $type === 'billet' ? 'Billet' : 'Service' ?></strong></p>
                <p><span class="muted">Catégorie :</span> <strong><?= e((string) ($produit['categorie_nom'] ?? '')) ?></strong></p>
                <p><span class="muted">Prix :</span> <strong><?= number_format((int) ($produit['prix'] ?? 0), 0, ',', ' ') ?> MGA</strong></p>
                <p><span class="muted">Statut :</span>
                    <?php if (!empty($produit['deleted_at'])): ?>
                        <span class="badge badge--danger">Supprimé</span>
                    <?php else: ?>
                        <span class="badge <?= $statut === 'actif' ? 'badge--success' : 'badge--warning' ?>"><?= $statut === 'actif' ? 'Actif' : 'Inactif' ?></span>
                    <?php endif; ?>
                </p>
                <p><span class="muted">Description :</span> <?= e((string) ($produit['description'] ?? '')) !== '' ? e((string) $produit['description']) : '<span class="muted">Aucune description.</span>' ?></p>
            </div>
        </section>

        <?php if ($type === 'billet'): ?>
            <section class="card card--pad">
                <h2 class="card__title">Événement associé</h2>
                <div class="account-list">
                    <p><span class="muted">Titre :</span> <strong><?= e((string) ($produit['evenement_titre'] ?? '')) ?></strong></p>
                    <p><span class="muted">Début :</span> <?= e((string) ($produit['evenement_date_debut'] ?? '')) ?></p>
                    <p><span class="muted">Fin :</span> <?= e((string) ($produit['evenement_date_fin'] ?? '')) ?></p>
                    <p><span class="muted">Lieu :</span> <?= e((string) ($produit['evenement_lieu'] ?? '')) ?></p>
                    <p><span class="muted">Capacité :</span> <?= (int) ($produit['evenement_capacite'] ?? 0) ?> place(s)</p>
                </div>
            </section>
        <?php endif; ?>
    </div>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
