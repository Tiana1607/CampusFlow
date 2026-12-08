<?php
$salle = is_array($salle ?? null) ? $salle : null;
$values = is_array($values ?? null) ? $values : [];
$errors = is_array($errors ?? null) ? $errors : [];
$statuts = is_array($statuts ?? null) ? $statuts : ['disponible', 'indisponible', 'maintenance'];
$formError = $formError ?? null;
$csrf = (string) ($csrf ?? '');
$isEdit = $salle !== null;

$values = array_merge([
    'nom' => '',
    'batiment' => '',
    'capacite' => '',
    'statut' => 'disponible',
], $values);

$statutLabels = [
    'disponible' => 'Disponible',
    'indisponible' => 'Indisponible',
    'maintenance' => 'Maintenance',
];

$action = $isEdit ? url('/salle-modifier') : url('/salle-creer');
$cancelUrl = $isEdit ? url('/salle?id=' . (int) $salle['id']) : url('/salles');
$title = $isEdit ? 'Modifier la salle' : 'Nouvelle salle';

$pageTitle = $title;
$activeNav = 'salles';
$breadcrumbs = [
    ['label' => 'Salles', 'href' => url('/salles')],
    ['label' => $title, 'href' => null],
];

ob_start();
?>
<div class="page-head">
    <div class="page-head__titles">
        <span class="hero__eyebrow">
            <?= icon('building') ?> CampusFlow
        </span>
        <h1 class="hero__title">
            <?= e($title) ?>
        </h1>
        <p class="hero__text">
            <?= $isEdit ? 'Modifiez les informations de la salle.' : 'Ajoutez une salle à l’emploi du temps.' ?>
        </p>
    </div>

    <div class="page-head__actions">
        <a class="btn btn--ghost" href="<?= e($cancelUrl) ?>">Annuler</a>
    </div>
</div>

<section class="card card--pad">
    <?php if ($formError !== null): ?>
        <div class="flash flash--error" role="alert">
            <span class="flash__icon" aria-hidden="true">
                <?= icon('error') ?>
            </span>
            <div class="flash__body">
                <p class="flash__label">Erreur</p>
                <p class="flash__msg">
                    <?= e($formError) ?>
                </p>
            </div>
        </div>
    <?php endif; ?>

    <form class="auth-form" method="post" action="<?= e($action) ?>" data-once>
        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
        <?php if ($isEdit): ?>
            <input type="hidden" name="id" value="<?= (int) $salle['id'] ?>">
        <?php endif; ?>

        <div class="form-grid">
            <div class="form-field">
                <label class="form-label" for="nom">Nom</label>
                <input class="form-input" type="text" id="nom" name="nom" value="<?= e((string) $values['nom']) ?>"
                    maxlength="100" required autofocus <?= isset($errors['nom']) ? 'aria-invalid="true"' : '' ?>>
                <?php if (isset($errors['nom'])): ?>
                    <p class="form-error" role="alert">
                        <?= e($errors['nom']) ?>
                    </p>
                <?php endif; ?>
            </div>

            <div class="form-field">
                <label class="form-label" for="batiment">Bâtiment</label>
                <input class="form-input" type="text" id="batiment" name="batiment"
                    value="<?= e((string) $values['batiment']) ?>" maxlength="100" required
                    <?= isset($errors['batiment']) ? 'aria-invalid="true"' : '' ?>>
                <?php if (isset($errors['batiment'])): ?>
                    <p class="form-error" role="alert">
                        <?= e($errors['batiment']) ?>
                    </p>
                <?php endif; ?>
            </div>

            <div class="form-field">
                <label class="form-label" for="capacite">Capacité</label>
                <input class="form-input" type="number" id="capacite" name="capacite"
                    value="<?= e((string) $values['capacite']) ?>" min="1" max="10000" required
                    <?= isset($errors['capacite']) ? 'aria-invalid="true"' : '' ?>>
                <?php if (isset($errors['capacite'])): ?>
                    <p class="form-error" role="alert">
                        <?= e($errors['capacite']) ?>
                    </p>
                <?php endif; ?>
            </div>

            <div class="form-field">
                <label class="form-label" for="statut">Statut</label>
                <select class="form-input" id="statut" name="statut" <?= isset($errors['statut']) ? 'aria-invalid="true"' : '' ?>>
                    <?php foreach ($statuts as $statut): ?>
                        <option value="<?= e($statut) ?>" <?= $values['statut'] === $statut ? 'selected' : '' ?>>
                            <?= e($statutLabels[$statut] ?? ucfirst($statut)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['statut'])): ?>
                    <p class="form-error" role="alert">
                        <?= e($errors['statut']) ?>
                    </p>
                <?php endif; ?>
            </div>
        </div>

        <div class="hero__actions">
            <button class="btn btn--primary" type="submit"
                data-loading="<?= $isEdit ? 'Enregistrement...' : 'Création...' ?>">
                <?= icon('check') ?>
                <?= $isEdit ? 'Enregistrer' : 'Créer la salle' ?>
            </button>
            <a class="btn btn--secondary" href="<?= e($cancelUrl) ?>">Annuler</a>
        </div>
    </form>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';