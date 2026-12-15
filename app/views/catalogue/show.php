<?php
$produit = is_array($produit ?? null) ? $produit : [];
$canManage = (bool) ($canManage ?? false);
$csrf = (string) ($csrf ?? '');
$pageTitle = (string) ($produit['nom'] ?? 'Produit');
$activeNav = 'catalogue';
$breadcrumbs = [['label' => 'Catalogue', 'href' => url('/catalogue')], ['label' => $pageTitle, 'href' => null]];

ob_start();
?>
<div class="page-head">
    <div class="page-head__titles">
        <span class="hero__eyebrow"><?= ($produit['type'] ?? '') === 'billet' ? 'Billet' : 'Service' ?></span>
        <h1 class="hero__title"><?= e($pageTitle) ?></h1>
        <p class="hero__text"><?= e((string) ($produit['description'] ?? 'Aucune description.')) ?></p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--secondary" href="<?= e(url('/catalogue')) ?>">Retour</a>
        <?php if ($canManage && empty($produit['deleted_at'])): ?>
            <a class="btn btn--primary" href="<?= e(url('/catalogue-modifier?id=' . (int) $produit['id'])) ?>">Modifier</a>
        <?php endif; ?>
    </div>
</div>

<section class="card card--pad">
    <dl class="detail-list">
        <div><dt>Catégorie</dt><dd><?= e((string) ($produit['categorie_nom'] ?? '')) ?></dd></div>
        <div><dt>Type</dt><dd><?= ($produit['type'] ?? '') === 'billet' ? 'Billet' : 'Service' ?></dd></div>
        <div><dt>Prix</dt><dd><?= number_format((int) ($produit['prix'] ?? 0), 0, ',', ' ') ?> MGA</dd></div>
        <div><dt>Statut</dt><dd><?= ($produit['statut'] ?? '') === 'actif' ? 'Actif' : 'Inactif' ?></dd></div>
        <?php if (($produit['type'] ?? '') === 'billet'): ?>
            <div><dt>Événement</dt><dd><?= e((string) ($produit['evenement_titre'] ?? '')) ?></dd></div>
            <div><dt>Date</dt><dd><?= e((string) ($produit['evenement_date_debut'] ?? '')) ?> → <?= e((string) ($produit['evenement_date_fin'] ?? '')) ?></dd></div>
            <div><dt>Lieu</dt><dd><?= e((string) ($produit['evenement_lieu'] ?? '')) ?></dd></div>
            <div><dt>Capacité événement</dt><dd><?= (int) ($produit['evenement_capacite'] ?? 0) ?></dd></div>
        <?php endif; ?>
    </dl>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
