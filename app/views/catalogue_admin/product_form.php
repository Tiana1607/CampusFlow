<?php
$values = is_array($values ?? null) ? $values : [];
$errors = is_array($errors ?? null) ? $errors : [];
$categories = is_array($categories ?? null) ? $categories : [];
$events = is_array($events ?? null) ? $events : [];
$id = (int) ($id ?? 0);
$editing = $id > 0;
$csrf = (string) ($csrf ?? '');
$pageTitle = $editing ? 'Modifier un produit' : 'Nouveau produit';
$activeNav = 'catalogue-admin';
$breadcrumbs = [
    ['label' => 'Tableau de bord', 'href' => url('/espace-administrateur')],
    ['label' => 'Catalogue', 'href' => url('/catalogue-admin')],
    ['label' => $pageTitle],
];
$eventValue = (string) ($values['evenement_id_input'] ?? $values['evenement_id'] ?? '');

ob_start();
?>
<div class="page-head">
    <div class="page-head__titles">
        <h1 class="page-title"><?= e($pageTitle) ?></h1>
        <p class="muted">Un billet est associé à un événement; un service reste indépendant du calendrier.</p>
    </div>
</div>

<section class="card card--pad">
    <?php if (!empty($errors['_form'])): ?>
        <p class="form-error" role="alert"><?= e((string) $errors['_form']) ?></p>
    <?php endif; ?>
    <form method="post" action="<?= e(url($editing ? '/catalogue-admin/produits/' . $id . '/modifier' : '/catalogue-admin/produits')) ?>">
        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
        <div class="form-grid">
            <div class="form-field">
                <label for="categorie_id">Catégorie <span aria-hidden="true">*</span></label>
                <select class="form-select" id="categorie_id" name="categorie_id" required
                    aria-invalid="<?= isset($errors['categorie_id']) ? 'true' : 'false' ?>">
                    <option value="">Choisir une catégorie</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>"
                            <?= (int) ($values['categorie_id'] ?? 0) === (int) $category['id'] ? 'selected' : '' ?>>
                            <?= e((string) $category['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['categorie_id'])): ?>
                    <p class="form-error"><?= e((string) $errors['categorie_id']) ?></p>
                <?php endif; ?>
            </div>
            <div class="form-field">
                <label for="nom">Nom <span aria-hidden="true">*</span></label>
                <input class="form-input" id="nom" name="nom" type="text" maxlength="150" required
                    value="<?= e((string) ($values['nom'] ?? '')) ?>"
                    aria-invalid="<?= isset($errors['nom']) ? 'true' : 'false' ?>">
                <?php if (isset($errors['nom'])): ?>
                    <p class="form-error"><?= e((string) $errors['nom']) ?></p>
                <?php endif; ?>
            </div>
            <div class="form-field">
                <label for="type">Type <span aria-hidden="true">*</span></label>
                <select class="form-select" id="type" name="type" required aria-invalid="<?= isset($errors['type']) ? 'true' : 'false' ?>">
                    <option value="">Choisir un type</option>
                    <option value="service" <?= ($values['type'] ?? '') === 'service' ? 'selected' : '' ?>>Service</option>
                    <option value="billet" <?= ($values['type'] ?? '') === 'billet' ? 'selected' : '' ?>>Billet</option>
                </select>
                <?php if (isset($errors['type'])): ?>
                    <p class="form-error"><?= e((string) $errors['type']) ?></p>
                <?php endif; ?>
            </div>
            <div class="form-field">
                <label for="evenement_id">Événement <span class="muted">(billet uniquement)</span></label>
                <select class="form-select" id="evenement_id" name="evenement_id"
                    aria-invalid="<?= isset($errors['evenement_id']) ? 'true' : 'false' ?>">
                    <option value="">Aucun événement</option>
                    <?php foreach ($events as $event): ?>
                        <option value="<?= (int) $event['id'] ?>" <?= $eventValue === (string) $event['id'] ? 'selected' : '' ?>>
                            <?= e((string) $event['titre']) ?>
                            · <?= e((string) $event['statut']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <p class="form-hint">Un événement ne peut avoir qu’un seul produit billet.</p>
                <?php if (isset($errors['evenement_id'])): ?>
                    <p class="form-error"><?= e((string) $errors['evenement_id']) ?></p>
                <?php endif; ?>
            </div>
            <div class="form-field">
                <label for="prix">Prix (MGA) <span aria-hidden="true">*</span></label>
                <input class="form-input" id="prix" name="prix" type="number" min="0" step="1" required
                    value="<?= e((string) ($values['prix_input'] ?? $values['prix'] ?? '')) ?>"
                    aria-invalid="<?= isset($errors['prix']) ? 'true' : 'false' ?>">
                <?php if (isset($errors['prix'])): ?>
                    <p class="form-error"><?= e((string) $errors['prix']) ?></p>
                <?php endif; ?>
            </div>
            <div class="form-field">
                <label for="statut">Statut</label>
                <select class="form-select" id="statut" name="statut">
                    <option value="actif" <?= ($values['statut'] ?? 'actif') === 'actif' ? 'selected' : '' ?>>Actif</option>
                    <option value="inactif" <?= ($values['statut'] ?? '') === 'inactif' ? 'selected' : '' ?>>Inactif</option>
                </select>
                <?php if (isset($errors['statut'])): ?>
                    <p class="form-error"><?= e((string) $errors['statut']) ?></p>
                <?php endif; ?>
            </div>
            <div class="form-field form-field--full">
                <label for="description">Description <span class="muted">(facultatif)</span></label>
                <textarea class="form-input" id="description" name="description" rows="4" maxlength="5000"
                    aria-invalid="<?= isset($errors['description']) ? 'true' : 'false' ?>"><?= e((string) ($values['description'] ?? '')) ?></textarea>
                <?php if (isset($errors['description'])): ?>
                    <p class="form-error"><?= e((string) $errors['description']) ?></p>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($editing): ?>
            <p class="form-hint section-gap--small">Pour conserver l’historique des commandes, les informations descriptives et le type d’un produit déjà vendu ne peuvent pas être modifiés.</p>
        <?php endif; ?>
        <div class="profile-form__actions section-gap--small">
            <a class="btn btn--secondary" href="<?= e(url('/catalogue-admin')) ?>">Annuler</a>
            <button class="btn btn--primary" type="submit"><?= icon('check') ?> <?= $editing ? 'Enregistrer' : 'Créer le produit' ?></button>
        </div>
    </form>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
