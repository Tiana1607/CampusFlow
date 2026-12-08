<?php
$target = is_array($target ?? null) ? $target : null;
$values = is_array($values ?? null) ? $values : [];
$errors = is_array($errors ?? null) ? $errors : [];
$roles = is_array($roles ?? null) ? $roles : ['etudiant', 'responsable', 'admin'];
$formError = $formError ?? null;
$csrf = (string) ($csrf ?? '');
$isEdit = $target !== null;

$values = array_merge([
    'nom' => '',
    'prenom' => '',
    'email' => '',
    'role' => 'etudiant',
    'groupe' => '',
    'actif' => 1,
    'planning' => 0,
    'mot_de_passe' => '',
    'confirmation' => '',
], $values);

$roleLabels = [
    'etudiant' => 'Étudiant',
    'responsable' => 'Responsable',
    'admin' => 'Administrateur',
];

$action = $isEdit ? url('/utilisateur-modifier') : url('/utilisateur-creer');
$cancelUrl = $isEdit ? url('/utilisateur?id=' . (int) $target['id']) : url('/utilisateurs');
$title = $isEdit ? 'Modifier un compte' : 'Nouveau compte';

$pageTitle = $title;
$activeNav = 'utilisateurs';
$breadcrumbs = [
    ['label' => 'Utilisateurs', 'href' => url('/utilisateurs')],
    ['label' => $title, 'href' => null],
];

ob_start();
?>
<div class="page-head">
    <div class="page-head__titles">
        <span class="hero__eyebrow"><?= icon('users') ?> Administration</span>
        <h1 class="hero__title"><?= e($title) ?></h1>
        <p class="hero__text">
            <?= $isEdit
                ? 'Modifiez les informations et les droits du compte.'
                : 'Créez un compte et attribuez-lui un rôle.' ?>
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
            <input type="hidden" name="id" value="<?= (int) $target['id'] ?>">
        <?php endif; ?>

        <div class="form-grid">
            <div class="form-field">
                <label class="form-label" for="prenom">Prénom</label>
                <input class="form-input" type="text" id="prenom" name="prenom"
                    value="<?= e((string) $values['prenom']) ?>" maxlength="100" required autofocus
                    <?= isset($errors['prenom']) ? 'aria-invalid="true"' : '' ?>>
                <?php if (isset($errors['prenom'])): ?>
                    <p class="form-error" role="alert"><?= e($errors['prenom']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-field">
                <label class="form-label" for="nom">Nom</label>
                <input class="form-input" type="text" id="nom" name="nom" value="<?= e((string) $values['nom']) ?>"
                    maxlength="100" required <?= isset($errors['nom']) ? 'aria-invalid="true"' : '' ?>>
                <?php if (isset($errors['nom'])): ?>
                    <p class="form-error" role="alert"><?= e($errors['nom']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-field">
                <label class="form-label" for="email">Adresse e-mail</label>
                <input class="form-input" type="email" id="email" name="email"
                    value="<?= e((string) $values['email']) ?>" maxlength="255" required <?= isset($errors['email']) ? 'aria-invalid="true"' : '' ?>>
                <?php if (isset($errors['email'])): ?>
                    <p class="form-error" role="alert"><?= e($errors['email']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-field">
                <label class="form-label" for="groupe">Groupe</label>
                <input class="form-input" type="text" id="groupe" name="groupe"
                    value="<?= e((string) $values['groupe']) ?>" maxlength="50" placeholder="Ex. L2-G1"
                    <?= isset($errors['groupe']) ? 'aria-invalid="true"' : '' ?>>
                <?php if (isset($errors['groupe'])): ?>
                    <p class="form-error" role="alert"><?= e($errors['groupe']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-field">
                <label class="form-label" for="role">Rôle</label>
                <select class="form-select" id="role" name="role" <?= isset($errors['role']) ? 'aria-invalid="true"' : '' ?>>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?= e($role) ?>" <?= $values['role'] === $role ? 'selected' : '' ?>>
                            <?= e($roleLabels[$role] ?? ucfirst($role)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['role'])): ?>
                    <p class="form-error" role="alert"><?= e($errors['role']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-field">
                <label class="form-label" for="mot_de_passe">
                    <?= $isEdit ? 'Nouveau mot de passe' : 'Mot de passe' ?>
                </label>
                <input class="form-input" type="password" id="mot_de_passe" name="mot_de_passe" minlength="8"
                    autocomplete="new-password" <?= $isEdit ? '' : 'required' ?> <?= isset($errors['mot_de_passe']) ? 'aria-invalid="true"' : '' ?>>
                <?php if ($isEdit): ?>
                    <p class="help-text">Laisser vide pour conserver le mot de passe actuel.</p>
                <?php endif; ?>
                <?php if (isset($errors['mot_de_passe'])): ?>
                    <p class="form-error" role="alert"><?= e($errors['mot_de_passe']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-field">
                <label class="form-label" for="confirmation">Confirmation</label>
                <input class="form-input" type="password" id="confirmation" name="confirmation" minlength="8"
                    autocomplete="new-password" <?= $isEdit ? '' : 'required' ?> <?= isset($errors['confirmation']) ? 'aria-invalid="true"' : '' ?>>
                <?php if (isset($errors['confirmation'])): ?>
                    <p class="form-error" role="alert"><?= e($errors['confirmation']) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="stack--sm" style="margin-top: 8px">
            <label class="check-field" for="actif">
                <input type="checkbox" id="actif" name="actif" value="1" <?= (int) $values['actif'] === 1 ? 'checked' : '' ?>>
                <span>Compte actif</span>
            </label>

            <label class="check-field" for="planning">
                <input type="checkbox" id="planning" name="planning" value="1" <?= (int) $values['planning'] === 1 ? 'checked' : '' ?>>
                <span>Peut gérer le planning et les salles (responsables)</span>
            </label>
        </div>

        <?php if (isset($errors['actif'])): ?>
            <p class="form-error" role="alert"><?= e($errors['actif']) ?></p>
        <?php endif; ?>

        <div class="hero__actions" style="margin-top: 16px">
            <button class="btn btn--primary" type="submit"
                data-loading="<?= $isEdit ? 'Enregistrement...' : 'Création...' ?>">
                <?= icon('check') ?> <?= $isEdit ? 'Enregistrer' : 'Créer le compte' ?>
            </button>
            <a class="btn btn--secondary" href="<?= e($cancelUrl) ?>">Annuler</a>
        </div>
    </form>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';