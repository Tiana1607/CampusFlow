<?php
/**
 * Mon profil.
 *
 * Variables fournies par ProfileController :
 * - $user          : utilisateur connecté
 * - $values        : valeurs du formulaire (nom, prenom, email, langue, notifications)
 * - $profileError  : erreur du formulaire de profil
 * - $passwordError : erreur du formulaire de mot de passe
 * - $flashes       : messages flash de session
 * - $csrf          : jeton CSRF
 * - $dashboardUrl  : URL du tableau de bord de l'utilisateur
 * - $mailDev       : boîte mail de développement activée
 */
$user = $user ?? [];
$values = $values ?? ['nom' => '', 'prenom' => '', 'email' => '', 'langue' => 'fr', 'notifications' => 1];
$profileError = $profileError ?? null;
$passwordError = $passwordError ?? null;
$flashes = is_array($flashes ?? null) ? $flashes : [];
$csrf = (string) ($csrf ?? '');
$dashboardUrl = (string) ($dashboardUrl ?? url('/'));
$mailDev = $mailDev ?? false;

$role = (string) ($user['role'] ?? '');
$emailVerifie = (int) ($user['email_verifie'] ?? 0) === 1;
$nomComplet = trim((string) ($user['prenom'] ?? '') . ' ' . (string) ($user['nom'] ?? ''));
$avatar = initials((string) ($user['prenom'] ?? ''), (string) ($user['nom'] ?? ''));

$pageTitle = 'Mon profil';
$activeNav = 'profil';
$breadcrumbs = [
    ['label' => 'Tableau de bord', 'href' => $dashboardUrl],
    ['label' => 'Mon profil', 'href' => null],
];

ob_start();
?>
<div class="page-head">
    <div class="page-head__titles">
        <h1 class="page-title">Mon profil</h1>
        <p class="muted">Gérez vos informations personnelles et votre mot de passe.</p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--secondary" href="<?= e($dashboardUrl) ?>"><?= icon('chevron-left') ?> Retour à mon espace</a>
    </div>
</div>

<div class="profile-layout">
    <div class="stack">
        <section class="card">
            <div class="card__head">
                <div>
                    <p class="card__title">Informations et préférences</p>
                    <p class="card__sub">Vos coordonnées et vos préférences de communication.</p>
                </div>
            </div>
            <div class="card__body">
                <?php if ($profileError !== null && $profileError !== ''): ?>
                    <div class="flash flash--error profile-alert" role="alert">
                        <span class="flash__icon" aria-hidden="true"><?= icon('error') ?></span>
                        <div class="flash__body">
                            <p class="flash__label">Erreur</p>
                            <p class="flash__msg"><?= e($profileError) ?></p>
                        </div>
                    </div>
                <?php endif; ?>

                <form class="profile-form" method="post" action="<?= e(url('/profil')) ?>" data-once>
                    <input type="hidden" name="_token" value="<?= e($csrf) ?>">

                    <div class="form-grid">
                        <div class="form-field">
                            <label class="form-label" for="nom">Nom</label>
                            <input class="form-input" type="text" id="nom" name="nom"
                                value="<?= e((string) $values['nom']) ?>" autocomplete="family-name" required>
                        </div>

                        <div class="form-field">
                            <label class="form-label" for="prenom">Prénom</label>
                            <input class="form-input" type="text" id="prenom" name="prenom"
                                value="<?= e((string) $values['prenom']) ?>" autocomplete="given-name" required>
                        </div>

                        <div class="form-field form-field--full">
                            <label class="form-label" for="email">Adresse e-mail</label>
                            <input class="form-input" type="email" id="email" name="email"
                                value="<?= e((string) $values['email']) ?>" autocomplete="email" required>
                        </div>

                        <div class="form-field">
                            <label class="form-label" for="langue">Langue</label>
                            <select class="form-select" id="langue" name="langue">
                                <option value="fr" <?= $values['langue'] === 'fr' ? 'selected' : '' ?>>Français</option>
                                <option value="en" <?= $values['langue'] === 'en' ? 'selected' : '' ?>>English</option>
                            </select>
                        </div>
                    </div>

                    <label class="check-field" for="notifications">
                        <input type="checkbox" id="notifications" name="notifications" value="1"
                            <?= (int) $values['notifications'] === 1 ? 'checked' : '' ?>>
                        <span>Recevoir les notifications</span>
                    </label>

                    <div class="profile-form__actions">
                        <button class="btn btn--primary" type="submit" data-loading="Enregistrement...">
                            <?= icon('check') ?> Enregistrer
                        </button>
                    </div>
                </form>
            </div>
        </section>

        <section class="card">
            <div class="card__head">
                <div>
                    <p class="card__title">Changer de mot de passe</p>
                    <p class="card__sub">Utilisez un mot de passe d’au moins 8 caractères.</p>
                </div>
            </div>
            <div class="card__body">
                <?php if ($passwordError !== null && $passwordError !== ''): ?>
                    <div class="flash flash--error profile-alert" role="alert">
                        <span class="flash__icon" aria-hidden="true"><?= icon('error') ?></span>
                        <div class="flash__body">
                            <p class="flash__label">Erreur</p>
                            <p class="flash__msg"><?= e($passwordError) ?></p>
                        </div>
                    </div>
                <?php endif; ?>

                <form class="profile-form" method="post" action="<?= e(url('/profil-mot-de-passe')) ?>" data-once>
                    <input type="hidden" name="_token" value="<?= e($csrf) ?>">

                    <div class="form-grid">
                        <div class="form-field form-field--full">
                            <label class="form-label" for="mot_de_passe_actuel">Mot de passe actuel</label>
                            <input class="form-input" type="password" id="mot_de_passe_actuel"
                                name="mot_de_passe_actuel" autocomplete="current-password" required>
                        </div>

                        <div class="form-field">
                            <label class="form-label" for="nouveau_mot_de_passe">Nouveau mot de passe</label>
                            <input class="form-input" type="password" id="nouveau_mot_de_passe"
                                name="nouveau_mot_de_passe" autocomplete="new-password" minlength="8" required>
                        </div>

                        <div class="form-field">
                            <label class="form-label" for="confirmation">Confirmation</label>
                            <input class="form-input" type="password" id="confirmation" name="confirmation"
                                autocomplete="new-password" minlength="8" required>
                        </div>
                    </div>

                    <div class="profile-form__actions">
                        <button class="btn btn--primary" type="submit" data-loading="Modification...">
                            <?= icon('lock') ?> Modifier le mot de passe
                        </button>
                    </div>
                </form>
            </div>
        </section>
    </div>

    <aside class="stack">
        <section class="card card--pad profile-summary">
            <span class="profile-avatar" aria-hidden="true"><?= e($avatar !== '' ? $avatar : 'CF') ?></span>
            <p class="profile-summary__name"><?= e($nomComplet !== '' ? $nomComplet : 'Mon compte') ?></p>
            <p class="profile-summary__email"><?= e((string) ($user['email'] ?? '')) ?></p>

            <div class="profile-summary__tags">
                <span class="badge badge--sun"><?= e(role_label($role)) ?></span>
                <span class="badge <?= $emailVerifie ? 'badge--success' : 'badge--warning' ?>">
                    <?= $emailVerifie ? 'E-mail vérifié' : 'E-mail non vérifié' ?>
                </span>
            </div>

            <?php if (!$emailVerifie && $mailDev): ?>
                <a class="profile-summary__link" href="<?= e(url('/boite-mail')) ?>">
                    Ouvrir la boîte mail de développement
                </a>
            <?php endif; ?>
        </section>

        <section class="card card--pad profile-note">
            <span class="profile-note__icon" aria-hidden="true"><?= icon('shield') ?></span>
            <p class="profile-note__title">Votre compte</p>
            <p class="profile-note__text">Vos informations sont utilisées pour personnaliser votre espace CampusFlow.</p>
            <a class="btn btn--soft btn--sm btn--block" href="<?= e($dashboardUrl) ?>">
                <?= icon('home') ?> Retour à mon espace
            </a>
        </section>
    </aside>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
