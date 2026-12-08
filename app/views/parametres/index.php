<?php
$values = is_array($values ?? null) ? $values : [];
$errors = is_array($errors ?? null) ? $errors : [];
$formError = $formError ?? null;
$csrf = (string) ($csrf ?? '');

$values = array_merge([
    'nom_etablissement' => 'CampusFlow University',
    'taille_page' => '10',
    'tentatives_max' => '5',
    'duree_blocage_min' => '10',
], $values);

$pageTitle = 'Paramètres généraux';
$activeNav = 'parametres';
$breadcrumbs = [['label' => 'Paramètres généraux', 'href' => null]];

ob_start();
?>
<div class="page-head">
    <div class="page-head__titles">
        <span class="hero__eyebrow"><?= icon('settings') ?> Administration</span>
        <h1 class="hero__title">Paramètres généraux</h1>
        <p class="hero__text">Configurez l’établissement, la pagination et la sécurité des connexions.</p>
    </div>

    <div class="page-head__actions">
        <a class="btn btn--secondary" href="<?= e(url('/journal')) ?>">
            <?= icon('chart') ?> Journal d’activité
        </a>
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

    <form class="auth-form" method="post" action="<?= e(url('/parametres')) ?>" data-once>
        <input type="hidden" name="_token" value="<?= e($csrf) ?>">

        <p class="card__title">Établissement</p>
        <div class="form-grid" style="margin-top: 12px">
            <div class="form-field form-field--full">
                <label class="form-label" for="nom_etablissement">Nom de l’établissement</label>
                <input class="form-input" type="text" id="nom_etablissement" name="nom_etablissement"
                    value="<?= e((string) $values['nom_etablissement']) ?>" maxlength="120" required
                    <?= isset($errors['nom_etablissement']) ? 'aria-invalid="true"' : '' ?>>
                <?php if (isset($errors['nom_etablissement'])): ?>
                    <p class="form-error" role="alert"><?= e($errors['nom_etablissement']) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <hr class="divider" style="margin: 22px 0">

        <p class="card__title">Listes et pagination</p>
        <div class="form-grid" style="margin-top: 12px">
            <div class="form-field">
                <label class="form-label" for="taille_page">Éléments par page</label>
                <input class="form-input" type="number" id="taille_page" name="taille_page"
                    value="<?= e((string) $values['taille_page']) ?>" min="5" max="50" required
                    <?= isset($errors['taille_page']) ? 'aria-invalid="true"' : '' ?>>
                <p class="muted" style="margin-top: 4px; font-size: 11px">Entre 5 et 50 éléments.</p>
                <?php if (isset($errors['taille_page'])): ?>
                    <p class="form-error" role="alert"><?= e($errors['taille_page']) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <hr class="divider" style="margin: 22px 0">

        <p class="card__title">Sécurité des connexions</p>
        <div class="form-grid" style="margin-top: 12px">
            <div class="form-field">
                <label class="form-label" for="tentatives_max">Tentatives autorisées</label>
                <input class="form-input" type="number" id="tentatives_max" name="tentatives_max"
                    value="<?= e((string) $values['tentatives_max']) ?>" min="3" max="20" required
                    <?= isset($errors['tentatives_max']) ? 'aria-invalid="true"' : '' ?>>
                <p class="muted" style="margin-top: 4px; font-size: 11px">Entre 3 et 20 tentatives.</p>
                <?php if (isset($errors['tentatives_max'])): ?>
                    <p class="form-error" role="alert"><?= e($errors['tentatives_max']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-field">
                <label class="form-label" for="duree_blocage_min">Durée de blocage (minutes)</label>
                <input class="form-input" type="number" id="duree_blocage_min" name="duree_blocage_min"
                    value="<?= e((string) $values['duree_blocage_min']) ?>" min="1" max="120" required
                    <?= isset($errors['duree_blocage_min']) ? 'aria-invalid="true"' : '' ?>>
                <p class="muted" style="margin-top: 4px; font-size: 11px">Entre 1 et 120 minutes.</p>
                <?php if (isset($errors['duree_blocage_min'])): ?>
                    <p class="form-error" role="alert"><?= e($errors['duree_blocage_min']) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="profile-form__actions">
            <button class="btn btn--primary" type="submit" data-loading="Enregistrement...">
                <?= icon('check') ?> Enregistrer
            </button>
            <a class="btn btn--ghost" href="<?= e(url('/espace-administrateur')) ?>">Annuler</a>
        </div>
    </form>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
