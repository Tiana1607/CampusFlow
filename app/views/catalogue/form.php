<?php
$produit = is_array($produit ?? null) ? $produit : null;
$values = is_array($values ?? null) ? $values : [];
$errors = is_array($errors ?? null) ? $errors : [];
$categories = is_array($categories ?? null) ? $categories : [];
$evenements = is_array($evenements ?? null) ? $evenements : [];
$error = $error ?? null;
$csrf = (string) ($csrf ?? '');
$isEdit = $produit !== null;
$pageTitle = $isEdit ? 'Modifier un article' : 'Nouvel article';
$activeNav = 'catalogue';
$breadcrumbs = [
    ['label' => 'Catalogue', 'href' => url('/catalogue')],
    ['label' => $pageTitle, 'href' => null],
];
$action = $isEdit ? url('/catalogue-modifier?id=' . (int) $produit['id']) : url('/catalogue-creer');

ob_start();
?>
<div class="page-head">
    <div class="page-head__titles">
        <span class="hero__eyebrow"><?= icon('file') ?> Catalogue</span>
        <h1 class="hero__title"><?= e($pageTitle) ?></h1>
        <p class="hero__text">Service ou billet du campus. Les billets doivent être liés à un événement.</p>
    </div>
</div>

<?php if (is_string($error) && $error !== ''): ?>
    <div class="flash flash--error" role="alert"><div class="flash__body"><p class="flash__msg"><?= e($error) ?></p></div></div>
<?php endif; ?>

<form class="card card--pad stack" method="post" action="<?= e($action) ?>" data-once>
    <input type="hidden" name="_token" value="<?= e($csrf) ?>">

    <div class="form-field">
        <label class="form-label" for="nom">Nom</label>
        <input class="form-input" id="nom" name="nom" type="text" maxlength="120" required value="<?= e((string) ($values['nom'] ?? '')) ?>">
        <?php if (!empty($errors['nom'])): ?><p class="form-error"><?= e((string) $errors['nom']) ?></p><?php endif; ?>
    </div>

    <div class="form-field">
        <label class="form-label" for="description">Description</label>
        <textarea class="form-input" id="description" name="description" rows="3"><?= e((string) ($values['description'] ?? '')) ?></textarea>
    </div>

    <div class="form-grid">
        <div class="form-field">
            <label class="form-label" for="categorie_id">Catégorie</label>
            <select class="form-select" id="categorie_id" name="categorie_id" required>
                <option value="">Choisir…</option>
                <?php foreach ($categories as $categorie): ?>
                    <option value="<?= (int) $categorie['id'] ?>" <?= (int) ($values['categorie_id'] ?? 0) === (int) $categorie['id'] ? 'selected' : '' ?>><?= e((string) $categorie['nom']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (!empty($errors['categorie_id'])): ?><p class="form-error"><?= e((string) $errors['categorie_id']) ?></p><?php endif; ?>
        </div>

        <div class="form-field">
            <label class="form-label" for="type">Type</label>
            <select class="form-select" id="type" name="type" required>
                <option value="service" <?= ($values['type'] ?? '') === 'service' ? 'selected' : '' ?>>Service</option>
                <option value="billet" <?= ($values['type'] ?? '') === 'billet' ? 'selected' : '' ?>>Billet</option>
            </select>
            <?php if (!empty($errors['type'])): ?><p class="form-error"><?= e((string) $errors['type']) ?></p><?php endif; ?>
        </div>
    </div>

    <div class="form-grid">
        <div class="form-field">
            <label class="form-label" for="prix">Prix (MGA)</label>
            <input class="form-input" id="prix" name="prix" type="number" min="0" step="1" required value="<?= e((string) ($values['prix'] ?? '')) ?>">
            <?php if (!empty($errors['prix'])): ?><p class="form-error"><?= e((string) $errors['prix']) ?></p><?php endif; ?>
        </div>

        <div class="form-field">
            <label class="form-label" for="statut">Statut</label>
            <select class="form-select" id="statut" name="statut">
                <option value="actif" <?= ($values['statut'] ?? '') === 'actif' ? 'selected' : '' ?>>Actif</option>
                <option value="inactif" <?= ($values['statut'] ?? '') === 'inactif' ? 'selected' : '' ?>>Inactif</option>
            </select>
            <?php if (!empty($errors['statut'])): ?><p class="form-error"><?= e((string) $errors['statut']) ?></p><?php endif; ?>
        </div>
    </div>

    <div class="form-field">
        <label class="form-label" for="evenement_id">Événement (obligatoire pour un billet)</label>
        <select class="form-select" id="evenement_id" name="evenement_id">
            <option value="0">Aucun (service)</option>
            <?php foreach ($evenements as $evenement): ?>
                <option value="<?= (int) $evenement['id'] ?>" <?= (int) ($values['evenement_id'] ?? 0) === (int) $evenement['id'] ? 'selected' : '' ?>>
                    <?= e((string) $evenement['titre']) ?> (<?= e((string) $evenement['date_debut']) ?>, cap. <?= (int) $evenement['capacite'] ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (!empty($errors['evenement_id'])): ?><p class="form-error"><?= e((string) $errors['evenement_id']) ?></p><?php endif; ?>
    </div>

    <?php if (!empty($errors['global'])): ?><p class="form-error"><?= e((string) $errors['global']) ?></p><?php endif; ?>

    <div class="form-actions">
        <a class="btn btn--ghost" href="<?= e(url('/catalogue')) ?>">Annuler</a>
        <button class="btn btn--primary" type="submit" data-loading="Enregistrement..."><?= $isEdit ? 'Enregistrer' : 'Créer l’article' ?></button>
    </div>
</form>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
