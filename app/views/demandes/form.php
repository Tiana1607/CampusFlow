<?php
$values = is_array($values ?? null) ? $values : [];
$errors = is_array($errors ?? null) ? $errors : [];
$formError = is_string($formError ?? null) ? $formError : '';
$csrf = (string) ($csrf ?? '');
$values = array_merge(['type' => '', 'objet' => '', 'description' => ''], $values);
$typeLabels = [
    'attestation' => 'Attestation',
    'certificat' => 'Certificat',
    'changement_groupe' => 'Changement de groupe',
    'autre' => 'Autre',
];

$pageTitle = 'Nouvelle demande';
$activeNav = 'demandes';
$breadcrumbs = [
    ['label' => 'Mes demandes', 'href' => url('/demandes')],
    ['label' => $pageTitle, 'href' => null],
];

ob_start();
?>
<div class="page-head">
    <div class="page-head__titles">
        <span class="hero__eyebrow"><?= icon('file') ?> CampusFlow</span>
        <h1 class="hero__title"><?= e($pageTitle) ?></h1>
        <p class="hero__text">Décrivez votre demande afin qu’un responsable puisse l’étudier.</p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--ghost" href="<?= e(url('/demandes')) ?>">Retour à mes demandes</a>
    </div>
</div>

<section class="card card--pad">
    <?php if ($formError !== ''): ?>
        <div class="flash flash--error" role="alert">
            <span class="flash__icon" aria-hidden="true"><?= icon('error') ?></span>
            <div class="flash__body">
                <p class="flash__label">Erreur</p>
                <p class="flash__msg"><?= e($formError) ?></p>
            </div>
        </div>
    <?php endif; ?>

    <form class="auth-form" method="post" action="<?= e(url('/demandes/nouvelle')) ?>">
        <input type="hidden" name="_token" value="<?= e($csrf) ?>">

        <div class="form-grid">
            <div class="form-field form-field--full">
                <label class="form-label" for="type">Type de demande</label>
                <select class="form-input" id="type" name="type" required
                    <?= isset($errors['type']) ? 'aria-invalid="true"' : '' ?>>
                    <option value="">Choisir un type</option>
                    <?php foreach ($typeLabels as $value => $label): ?>
                        <option value="<?= e($value) ?>" <?= $values['type'] === $value ? 'selected' : '' ?>>
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['type'])): ?>
                    <p class="form-error" role="alert"><?= e($errors['type']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-field form-field--full">
                <label class="form-label" for="objet">Objet</label>
                <input class="form-input" type="text" id="objet" name="objet"
                    value="<?= e((string) $values['objet']) ?>" maxlength="150" required autofocus
                    <?= isset($errors['objet']) ? 'aria-invalid="true"' : '' ?>>
                <?php if (isset($errors['objet'])): ?>
                    <p class="form-error" role="alert"><?= e($errors['objet']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-field form-field--full">
                <label class="form-label" for="description">Description</label>
                <textarea class="form-input" id="description" name="description" rows="7"
                    maxlength="5000" required <?= isset($errors['description']) ? 'aria-invalid="true"' : '' ?>><?= e((string) $values['description']) ?></textarea>
                <?php if (isset($errors['description'])): ?>
                    <p class="form-error" role="alert"><?= e($errors['description']) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="hero__actions">
            <button class="btn btn--primary" type="submit" data-loading="Envoi…">
                <?= icon('check') ?> Envoyer la demande
            </button>
            <a class="btn btn--secondary" href="<?= e(url('/demandes')) ?>">Annuler</a>
        </div>
    </form>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
