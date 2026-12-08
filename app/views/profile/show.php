<?php
/**
 * Mon profil.
 *
 * Les informations et préférences (nom, prénom, langue, notifications) sont
 * modifiables directement. Les changements d'e-mail et de mot de passe passent
 * par une demande validée par un administrateur.
 *
 * Variables fournies par ProfileController :
 * - $user              : utilisateur connecté
 * - $values            : valeurs du formulaire d'informations
 * - $emailValues       : valeurs du formulaire de changement d'e-mail
 * - $profileError      : erreur du formulaire d'informations
 * - $emailError        : erreur du formulaire d'e-mail
 * - $passwordError     : erreur du formulaire de mot de passe
 * - $demandes          : demandes récentes de l'utilisateur
 * - $hasEmailPending   : une demande d'e-mail est en attente
 * - $hasPasswordPending: une demande de mot de passe est en attente
 * - $flashes           : messages flash de session
 * - $csrf              : jeton CSRF
 * - $dashboardUrl      : URL du tableau de bord de l'utilisateur
 */
$user = $user ?? [];
$values = is_array($values ?? null) ? $values : [];
$emailValues = is_array($emailValues ?? null) ? $emailValues : [];
$demandes = is_array($demandes ?? null) ? $demandes : [];
$profileError = $profileError ?? null;
$emailError = $emailError ?? null;
$passwordError = $passwordError ?? null;
$flashes = is_array($flashes ?? null) ? $flashes : [];
$csrf = (string) ($csrf ?? '');
$dashboardUrl = (string) ($dashboardUrl ?? url('/'));
$hasEmailPending = (bool) ($hasEmailPending ?? false);
$hasPasswordPending = (bool) ($hasPasswordPending ?? false);

$values = array_merge([
    'nom' => '',
    'prenom' => '',
    'langue' => 'fr',
    'notifications' => 1,
], $values);

$emailValues = array_merge([
    'email' => '',
    'mot_de_passe_actuel' => '',
], $emailValues);

$role = (string) ($user['role'] ?? '');
$nomComplet = trim((string) ($user['prenom'] ?? '') . ' ' . (string) ($user['nom'] ?? ''));
$avatar = initials((string) ($user['prenom'] ?? ''), (string) ($user['nom'] ?? ''));

$demandeBadges = [
    'en_attente' => 'badge--warning',
    'acceptee' => 'badge--success',
    'refusee' => 'badge--danger',
];

$demandeLabels = [
    'en_attente' => 'En attente',
    'acceptee' => 'Acceptée',
    'refusee' => 'Refusée',
];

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
        <p class="muted">Gérez vos informations et suivez vos demandes de changement d’identifiants.</p>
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
                    <p class="card__sub">Ces informations sont modifiables directement.</p>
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
                                value="<?= e((string) $values['nom']) ?>" maxlength="100"
                                autocomplete="family-name" required>
                        </div>

                        <div class="form-field">
                            <label class="form-label" for="prenom">Prénom</label>
                            <input class="form-input" type="text" id="prenom" name="prenom"
                                value="<?= e((string) $values['prenom']) ?>" maxlength="100"
                                autocomplete="given-name" required>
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
                    <p class="card__title">Adresse e-mail</p>
                    <p class="card__sub">
                        Adresse actuelle : <strong><?= e((string) ($user['email'] ?? '')) ?></strong>
                    </p>
                </div>
                <?php if ($hasEmailPending): ?>
                    <span class="badge badge--warning">Demande en attente</span>
                <?php endif; ?>
            </div>
            <div class="card__body">
                <?php if ($emailError !== null && $emailError !== ''): ?>
                    <div class="flash flash--error profile-alert" role="alert">
                        <span class="flash__icon" aria-hidden="true"><?= icon('error') ?></span>
                        <div class="flash__body">
                            <p class="flash__label">Erreur</p>
                            <p class="flash__msg"><?= e($emailError) ?></p>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($hasEmailPending): ?>
                    <p class="muted">
                        Une demande de changement d’adresse est en cours de validation.
                        Vous ne pouvez pas en envoyer une nouvelle tant qu’elle n’a pas été traitée.
                    </p>
                <?php else: ?>
                    <p class="muted">
                        Le changement d’adresse est soumis à validation par un administrateur.
                    </p>

                    <form class="profile-form" method="post" action="<?= e(url('/profil-email')) ?>" data-once>
                        <input type="hidden" name="_token" value="<?= e($csrf) ?>">

                        <div class="form-grid">
                            <div class="form-field">
                                <label class="form-label" for="new_email">Nouvelle adresse e-mail</label>
                                <input class="form-input" type="email" id="new_email" name="email"
                                    value="<?= e((string) $emailValues['email']) ?>" autocomplete="email" required>
                            </div>

                            <div class="form-field">
                                <label class="form-label" for="email_current_password">Mot de passe actuel</label>
                                <input class="form-input" type="password" id="email_current_password"
                                    name="mot_de_passe_actuel" autocomplete="current-password" required>
                            </div>
                        </div>

                        <div class="profile-form__actions">
                            <button class="btn btn--secondary" type="submit" data-loading="Envoi...">
                                <?= icon('arrow-right') ?> Envoyer la demande
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </section>

        <section class="card">
            <div class="card__head">
                <div>
                    <p class="card__title">Mot de passe</p>
                    <p class="card__sub">Le changement est soumis à validation par un administrateur.</p>
                </div>
                <?php if ($hasPasswordPending): ?>
                    <span class="badge badge--warning">Demande en attente</span>
                <?php endif; ?>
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

                <?php if ($hasPasswordPending): ?>
                    <p class="muted">
                        Une demande de changement de mot de passe est en cours de validation.
                        Votre mot de passe actuel reste inchangé jusqu’à son traitement.
                    </p>
                <?php else: ?>
                    <form class="profile-form" method="post" action="<?= e(url('/profil-mot-de-passe')) ?>" data-once>
                        <input type="hidden" name="_token" value="<?= e($csrf) ?>">

                        <div class="form-grid">
                            <div class="form-field form-field--full">
                                <label class="form-label" for="password_current_password">Mot de passe actuel</label>
                                <input class="form-input" type="password" id="password_current_password"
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
                            <button class="btn btn--secondary" type="submit" data-loading="Envoi...">
                                <?= icon('lock') ?> Envoyer la demande
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </section>

        <section class="card">
            <div class="card__head">
                <div>
                    <p class="card__title">Mes demandes récentes</p>
                    <p class="card__sub">Suivi des changements d’identifiants.</p>
                </div>
            </div>
            <div class="card__body">
                <?php if ($demandes === []): ?>
                    <p class="muted">Aucune demande pour le moment.</p>
                <?php else: ?>
                    <ul class="stack--sm">
                        <?php foreach ($demandes as $demande): ?>
                            <?php
                            $demandeStatut = (string) $demande['statut'];
                            $demandeType = (string) $demande['type'];
                            ?>
                            <li>
                                <p>
                                    <strong><?= e(\app\models\DemandeCompte::typeLabel($demandeType)) ?></strong>
                                    <span class="badge <?= e($demandeBadges[$demandeStatut] ?? 'badge--neutral') ?>">
                                        <?= e($demandeLabels[$demandeStatut] ?? ucfirst($demandeStatut)) ?>
                                    </span>
                                </p>
                                <?php if ($demandeType === 'email' && !empty($demande['email_demande'])): ?>
                                    <p class="muted">
                                        Nouvelle adresse : <?= e((string) $demande['email_demande']) ?>
                                    </p>
                                <?php endif; ?>
                                <?php if (!empty($demande['motif'])): ?>
                                    <p class="muted">Motif : <?= e((string) $demande['motif']) ?></p>
                                <?php endif; ?>
                                <p class="muted">
                                    <?= e(date_fr(strtotime((string) $demande['created_at']))) ?>
                                </p>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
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
                <span class="badge badge--success">Compte approuvé</span>
            </div>
        </section>

        <section class="card card--pad profile-note">
            <span class="profile-note__icon" aria-hidden="true"><?= icon('shield') ?></span>
            <p class="profile-note__title">Vos identifiants</p>
            <p class="profile-note__text">
                L’administration ne voit jamais vos mots de passe. Elle valide ou refuse
                uniquement vos demandes de changement.
            </p>
            <a class="btn btn--soft btn--sm btn--block" href="<?= e($dashboardUrl) ?>">
                <?= icon('home') ?> Retour à mon espace
            </a>
        </section>
    </aside>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
