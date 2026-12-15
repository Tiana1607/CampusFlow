<?php
$values = is_array($values ?? null) ? $values : [];
$errors = is_array($errors ?? null) ? $errors : [];
$id = (int) ($id ?? 0);
$editing = $id > 0;
$csrf = (string) ($csrf ?? '');
$pageTitle = $editing ? 'Modifier une catégorie' : 'Nouvelle catégorie';
$activeNav = 'catalogue-admin';
$breadcrumbs = [
    ['label' => 'Tableau de bord', 'href' => url('/espace-administrateur')],
    ['label' => 'Catalogue', 'href' => url('/catalogue-admin')],
    ['label' => $pageTitle],
];

ob_start();
?>
<div class="page-head">
    <div class="page-head__titles">
        <h1 class="page-title"><?= e($pageTitle) ?></h1>
        <p class="muted">Les catégories permettent de classer les services et billets du catalogue.</p>
    </div>
</div>

<section class="card card--pad">
    <?php if (!empty($errors['_form'])): ?>
        <p class="form-error" role="alert"><?= e((string) $errors['_form']) ?></p>
    <?php endif; ?>
    <form method="post" action="<?= e(url($editing ? '/catalogue-admin/categories/' . $id . '/modifier' : '/catalogue-admin/categories')) ?>">
        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
        <div class="form-grid">
            <div class="form-field form-field--full">
                <label for="nom">Nom <span aria-hidden="true">*</span></label>
                <input class="form-input" id="nom" name="nom" type="text" maxlength="120" required
                    value="<?= e((string) ($values['nom'] ?? '')) ?>"
                    aria-invalid="<?= isset($errors['nom']) ? 'true' : 'false' ?>"
                    aria-describedby="<?= isset($errors['nom']) ? 'nom-error' : 'nom-help' ?>">
                <?php if (isset($errors['nom'])): ?>
                    <p class="form-error" id="nom-error"><?= e((string) $errors['nom']) ?></p>
                <?php else: ?>
                    <p class="form-hint" id="nom-help">Nom visible dans le catalogue étudiant.</p>
                <?php endif; ?>
            </div>
            <div class="form-field form-field--full">
                <label for="description">Description <span class="muted">(facultatif)</span></label>
                <textarea class="form-input" id="description" name="description" rows="4" maxlength="2000"
                    aria-invalid="<?= isset($errors['description']) ? 'true' : 'false' ?>"><?= e((string) ($values['description'] ?? '')) ?></textarea>
                <?php if (isset($errors['description'])): ?>
                    <p class="form-error"><?= e((string) $errors['description']) ?></p>
                <?php endif; ?>
            </div>
        </div>
        <div class="profile-form__actions section-gap--small">
            <a class="btn btn--secondary" href="<?= e(url('/catalogue-admin')) ?>">Annuler</a>
            <button class="btn btn--primary" type="submit"><?= icon('check') ?> <?= $editing ? 'Enregistrer' : 'Créer la catégorie' ?></button>
        </div>
    </form>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
