<?php
$target = is_array($target ?? null) ? $target : null;
$journal = is_array($journal ?? null) ? $journal : [];
$demandes = is_array($demandes ?? null) ? $demandes : [];
$roles = is_array($roles ?? null) ? $roles : ['etudiant', 'responsable', 'admin'];
$self = (bool) ($self ?? false);
$csrf = (string) ($csrf ?? '');

if ($target === null) {
    return;
}

$roleLabels = [
    'etudiant' => 'Étudiant',
    'responsable' => 'Responsable',
    'admin' => 'Administrateur',
];

$roleBadges = [
    'etudiant' => 'badge--neutral',
    'responsable' => 'badge--info',
    'admin' => 'badge--warning',
];

$role = (string) $target['role'];
$statut = (string) $target['statut'];
$actif = (int) $target['actif'] === 1;
$nomComplet = trim((string) $target['prenom'] . ' ' . (string) $target['nom']);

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

$pageTitle = $nomComplet;
$activeNav = 'utilisateurs';
$breadcrumbs = [
    ['label' => 'Utilisateurs', 'href' => url('/utilisateurs')],
    ['label' => $nomComplet, 'href' => null],
];

ob_start();
?>
<div class="page-head">
    <div class="page-head__titles">
        <span class="hero__eyebrow"><?= icon('users') ?> Administration</span>
        <h1 class="hero__title"><?= e($nomComplet) ?></h1>
        <p class="hero__text">
            <span class="badge <?= e($roleBadges[$role] ?? 'badge--neutral') ?>">
                <?= e($roleLabels[$role] ?? ucfirst($role)) ?>
            </span>
            <span class="badge <?= e(statut_badge($statut)) ?>">
                <?= e(statut_label($statut)) ?>
            </span>
            <span class="badge <?= $actif ? 'badge--success' : 'badge--neutral' ?>">
                <?= $actif ? 'Actif' : 'Inactif' ?>
            </span>
            <?php if ($self): ?>
                <span class="badge badge--sun">Compte courant</span>
            <?php endif; ?>
        </p>
    </div>

    <div class="page-head__actions">
        <?php if ($statut === 'en_attente'): ?>
            <a class="btn btn--primary" href="<?= e(url('/utilisateurs-en-attente')) ?>">
                <?= icon('check') ?> Valider ce compte
            </a>
        <?php endif; ?>

        <?php if (!$self && $statut === 'approuve'): ?>
            <form method="post" action="<?= e(url('/utilisateur-statut')) ?>"
                <?php if ($actif): ?>data-confirm="Désactiver le compte de <?= e($nomComplet) ?> ?"<?php endif; ?>>
                <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="id" value="<?= (int) $target['id'] ?>">
                <button class="btn btn--secondary" type="submit">
                    <?= icon($actif ? 'x' : 'check') ?> <?= $actif ? 'Désactiver' : 'Activer' ?>
                </button>
            </form>
        <?php endif; ?>

        <?php if (!$self): ?>
            <form method="post" action="<?= e(url('/utilisateur-supprimer')) ?>"
                data-confirm="Supprimer le compte de <?= e($nomComplet) ?> ?">
                <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="id" value="<?= (int) $target['id'] ?>">
                <button class="btn btn--danger-outline" type="submit"><?= icon('trash') ?> Supprimer</button>
            </form>
        <?php endif; ?>

        <a class="btn btn--ghost" href="<?= e(url('/utilisateurs')) ?>">Retour</a>
    </div>
</div>

<section class="grid grid--main">
    <div class="stack">
        <section class="card card--pad">
            <h2 class="card__title">Informations du compte</h2>
            <p class="muted">
                Les informations personnelles sont gérées par l’utilisateur.
                L’administration peut modifier le rôle et l’état du compte.
            </p>

            <div class="account-list">
                <p><span class="muted">Prénom :</span> <strong><?= e((string) $target['prenom']) ?></strong></p>
                <p><span class="muted">Nom :</span> <strong><?= e((string) $target['nom']) ?></strong></p>
                <p><span class="muted">E-mail :</span> <strong><?= e((string) $target['email']) ?></strong></p>
                <p><span class="muted">Rôle :</span> <?= e($roleLabels[$role] ?? ucfirst($role)) ?></p>
                <p><span class="muted">Groupe :</span> <?= e((string) ($target['groupe'] ?: '—')) ?></p>
                <p><span class="muted">Statut :</span> <?= e(statut_label($statut)) ?></p>
                <p><span class="muted">Activation :</span> <?= $actif ? 'Actif' : 'Inactif' ?></p>
                <p>
                    <span class="muted">Gestion du planning :</span>
                    <?= (int) $target['peut_gerer_planning'] === 1 ? 'Oui' : 'Non' ?>
                </p>
                <p>
                    <span class="muted">Langue :</span>
                    <?= $target['langue'] === 'en' ? 'English' : 'Français' ?>
                </p>
                <p>
                    <span class="muted">Notifications :</span>
                    <?= (int) $target['notifications_actives'] === 1 ? 'Activées' : 'Désactivées' ?>
                </p>
                <p>
                    <span class="muted">Créé le :</span>
                    <?= e(date_fr(strtotime((string) $target['created_at']))) ?>
                </p>
                <?php if (!empty($target['updated_at'])): ?>
                    <p>
                        <span class="muted">Modifié le :</span>
                        <?= e(date_fr(strtotime((string) $target['updated_at']))) ?>
                    </p>
                <?php endif; ?>
                <p>
                    <span class="muted">E-mail confirmé :</span>
                    <?= empty($target['email_verified_at']) ? 'Non' : 'Oui' ?>
                </p>
            </div>

            <?php if (!$self): ?>
                <form class="profile-form" method="post" action="<?= e(url('/utilisateur-role')) ?>" data-once>
                    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                    <input type="hidden" name="id" value="<?= (int) $target['id'] ?>">

                    <div class="form-grid">
                        <div class="form-field">
                            <label class="form-label" for="role">Rôle du compte</label>
                            <select class="form-select" id="role" name="role" required>
                                <?php foreach ($roles as $roleOption): ?>
                                    <option value="<?= e($roleOption) ?>"
                                        <?= $roleOption === $role ? 'selected' : '' ?>>
                                        <?= e($roleLabels[$roleOption] ?? ucfirst($roleOption)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="profile-form__actions">
                        <button class="btn btn--secondary" type="submit" data-loading="Mise à jour...">
                            <?= icon('shield') ?> Mettre à jour le rôle
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </section>

        <section class="card">
            <div class="card__head">
                <h2 class="card__title">Demandes d’identifiants</h2>
                <p class="card__sub"><?= count($demandes) ?> demande<?= count($demandes) > 1 ? 's' : '' ?></p>
            </div>

            <div class="card__body">
                <?php if ($demandes === []): ?>
                    <p class="muted">Aucune demande enregistrée.</p>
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
                                        <?= e((string) $demande['email_actuel']) ?>
                                        →
                                        <?= e((string) $demande['email_demande']) ?>
                                    </p>
                                <?php endif; ?>
                                <?php if (!empty($demande['motif'])): ?>
                                    <p class="muted">Motif : <?= e((string) $demande['motif']) ?></p>
                                <?php endif; ?>
                                <p class="muted"><?= e(date_fr(strtotime((string) $demande['created_at']))) ?></p>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <aside class="stack">
        <section class="card">
            <div class="card__head">
                <h2 class="card__title">Journal du compte</h2>
                <p class="card__sub"><?= count($journal) ?> action<?= count($journal) > 1 ? 's' : '' ?></p>
            </div>

            <div class="card__body">
                <?php if ($journal === []): ?>
                    <p class="muted">Aucune action enregistrée.</p>
                <?php else: ?>
                    <ul class="stack--sm">
                        <?php foreach ($journal as $entry): ?>
                            <li>
                                <p><strong><?= e(str_replace('_', ' ', (string) $entry['action'])) ?></strong></p>
                                <?php if (!empty($entry['details'])): ?>
                                    <p class="muted"><?= e((string) $entry['details']) ?></p>
                                <?php endif; ?>
                                <p class="muted">
                                    <?= e(date_fr(strtotime((string) $entry['created_at']))) ?>
                                    <?php if (!empty($entry['prenom'])): ?>
                                        · <?= e((string) $entry['prenom'] . ' ' . (string) $entry['nom']) ?>
                                    <?php endif; ?>
                                </p>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </section>
    </aside>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
