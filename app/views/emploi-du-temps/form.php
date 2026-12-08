<?php
$cours = is_array($cours ?? null) ? $cours : null;
$values = is_array($values ?? null) ? $values : [];
$errors = is_array($errors ?? null) ? $errors : [];
$salles = is_array($salles ?? null) ? $salles : [];
$groupes = is_array($groupes ?? null) ? $groupes : [];
$formError = $formError ?? null;
$csrf = (string) ($csrf ?? '');
$isEdit = $cours !== null;

$values = array_merge([
    'intitule' => '',
    'date' => '',
    'heure_debut' => '',
    'heure_fin' => '',
    'salle_id' => null,
    'groupe' => '',
    'infos' => '',
], $values);

$action = $isEdit ? url('/cours-modifier') : url('/cours-creer');
$cancelUrl = $isEdit ? url('/cours?id=' . (int) $cours['id']) : url('/emploi-du-temps');
$title = $isEdit ? 'Modifier le cours' : 'Nouveau cours';
$pageTitle = $title;
$activeNav = 'emploi-du-temps';
$breadcrumbs = [
    ['label' => 'Emploi du temps', 'href' => url('/emploi-du-temps')],
    ['label' => $title, 'href' => null],
];

ob_start();
?>
<div class="page-head">
    <div class="page-head__titles">
        <span class="hero__eyebrow"><?= icon('clock') ?> CampusFlow</span>
        <h1 class="hero__title"><?= e($title) ?></h1>
        <p class="hero__text">
            <?= $isEdit ? 'Modifiez les informations du cours.' : 'Planifiez un cours dans l’emploi du temps.' ?>
        </p>
    </div>

    <div class="page-head__actions">
        <a class="btn btn--ghost" href="<?= e($cancelUrl) ?>">Annuler</a>
    </div>
</div>

<section class="card card--pad">
    <?php if ($formError !== null): ?>
        <div class="flash flash--error" role="alert">
            <span class="flash__icon" aria-hidden="true"><?= icon('error') ?></span>
            <div class="flash__body">
                <p class="flash__label">Erreur</p>
                <p class="flash__msg"><?= e($formError) ?></p>
            </div>
        </div>
    <?php endif; ?>

    <form class="auth-form" method="post" action="<?= e($action) ?>" data-once>
        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
        <?php if ($isEdit): ?>
            <input type="hidden" name="id" value="<?= (int) $cours['id'] ?>">
        <?php endif; ?>

        <div class="form-grid">
            <div class="form-field form-field--full">
                <label class="form-label" for="intitule">Intitulé</label>
                <input class="form-input" type="text" id="intitule" name="intitule"
                    value="<?= e((string) $values['intitule']) ?>" maxlength="150" required autofocus
                    <?= isset($errors['intitule']) ? 'aria-invalid="true"' : '' ?>>
                <?php if (isset($errors['intitule'])): ?>
                    <p class="form-error" role="alert"><?= e($errors['intitule']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-field">
                <label class="form-label" for="date">Date</label>
                <input class="form-input" type="date" id="date" name="date"
                    value="<?= e((string) $values['date']) ?>" required
                    <?= isset($errors['date']) ? 'aria-invalid="true"' : '' ?>>
                <?php if (isset($errors['date'])): ?>
                    <p class="form-error" role="alert"><?= e($errors['date']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-field">
                <label class="form-label" for="groupe">Groupe</label>
                <input class="form-input" type="text" id="groupe" name="groupe" list="groupes"
                    value="<?= e((string) $values['groupe']) ?>" maxlength="50" required
                    <?= isset($errors['groupe']) ? 'aria-invalid="true"' : '' ?>>
                <datalist id="groupes">
                    <?php foreach ($groupes as $groupe): ?>
                        <option value="<?= e((string) $groupe) ?>"></option>
                    <?php endforeach; ?>
                </datalist>
                <?php if (isset($errors['groupe'])): ?>
                    <p class="form-error" role="alert"><?= e($errors['groupe']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-field">
                <label class="form-label" for="heure_debut">Heure de début</label>
                <input class="form-input" type="time" id="heure_debut" name="heure_debut"
                    value="<?= e((string) $values['heure_debut']) ?>" required
                    <?= isset($errors['heure_debut']) ? 'aria-invalid="true"' : '' ?>>
                <?php if (isset($errors['heure_debut'])): ?>
                    <p class="form-error" role="alert"><?= e($errors['heure_debut']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-field">
                <label class="form-label" for="heure_fin">Heure de fin</label>
                <input class="form-input" type="time" id="heure_fin" name="heure_fin"
                    value="<?= e((string) $values['heure_fin']) ?>" required
                    <?= isset($errors['heure_fin']) ? 'aria-invalid="true"' : '' ?>>
                <?php if (isset($errors['heure_fin'])): ?>
                    <p class="form-error" role="alert"><?= e($errors['heure_fin']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-field">
                <label class="form-label" for="salle_id">Salle</label>
                <select class="form-select" id="salle_id" name="salle_id"
                    <?= isset($errors['salle_id']) ? 'aria-invalid="true"' : '' ?>>
                    <option value="0">Non précisée</option>
                    <?php foreach ($salles as $salle): ?>
                        <option value="<?= (int) $salle['id'] ?>"
                            <?= (int) $values['salle_id'] === (int) $salle['id'] ? 'selected' : '' ?>>
                            <?= e((string) $salle['nom']) ?>
                            <?php if (!empty($salle['batiment'])): ?>
                                — <?= e((string) $salle['batiment']) ?>
                            <?php endif; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['salle_id'])): ?>
                    <p class="form-error" role="alert"><?= e($errors['salle_id']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-field form-field--full">
                <label class="form-label" for="infos">Informations</label>
                <textarea class="form-input" id="infos" name="infos" rows="4" maxlength="500"
                    <?= isset($errors['infos']) ? 'aria-invalid="true"' : '' ?>><?= e((string) $values['infos']) ?></textarea>
                <?php if (isset($errors['infos'])): ?>
                    <p class="form-error" role="alert"><?= e($errors['infos']) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="profile-form__actions">
            <button class="btn btn--primary" type="submit" data-loading="Enregistrement...">
                <?= icon('check') ?> <?= $isEdit ? 'Enregistrer' : 'Créer le cours' ?>
            </button>
            <a class="btn btn--ghost" href="<?= e($cancelUrl) ?>">Annuler</a>
        </div>
    </form>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
