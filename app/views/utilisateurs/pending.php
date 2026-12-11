<?php
$users = is_array($users ?? null) ? $users : [];
$roles = is_array($roles ?? null) ? $roles : ['etudiant', 'responsable', 'admin'];
$csrf = (string) ($csrf ?? '');

$roleLabels = [
    'etudiant' => 'Étudiant',
    'responsable' => 'Responsable',
    'admin' => 'Administrateur',
];

$pageTitle = 'Inscriptions en attente';
$activeNav = 'utilisateurs';
$breadcrumbs = [
    ['label' => 'Utilisateurs', 'href' => url('/utilisateurs')],
    ['label' => 'Inscriptions en attente', 'href' => null],
];

ob_start();
?>
<div class="page-head">
    <div class="page-head__titles">
        <span class="hero__eyebrow"><?= icon('clock') ?> Administration</span>
        <h1 class="hero__title">Inscriptions en attente</h1>
        <p class="hero__text">
            <?= count($users) ?> inscription<?= count($users) > 1 ? 's' : '' ?> en attente de confirmation e-mail.
            Un compte s’active automatiquement lorsque l’utilisateur clique sur le lien reçu.
        </p>
    </div>

    <div class="page-head__actions">
        <a class="btn btn--secondary" href="<?= e(url('/utilisateurs')) ?>">
            <?= icon('users') ?> Tous les utilisateurs
        </a>
        <a class="btn btn--ghost" href="<?= e(url('/demandes-compte')) ?>">
            <?= icon('file') ?> Demandes de compte
        </a>
    </div>
</div>

<?php if ($users === []): ?>
    <?php partial('empty_state', [
        'icon' => 'check',
        'title' => 'Aucun compte en attente',
        'text' => 'Toutes les inscriptions ont été traitées.',
        'action' => ['label' => 'Retour aux utilisateurs', 'href' => url('/utilisateurs'), 'icon' => 'users'],
    ]); ?>
<?php else: ?>
    <div class="stack">
        <?php foreach ($users as $account): ?>
            <?php
            $id = (int) $account['id'];
            $nomComplet = trim((string) $account['prenom'] . ' ' . (string) $account['nom']);
            $inscritLe = strtotime((string) $account['created_at']);
            $verifie = !empty($account['email_verified_at']);
            ?>
            <section class="card card--pad">
                <div class="page-head page-head--compact">
                    <div class="page-head__titles">
                        <h2 class="card__title"><?= e($nomComplet) ?></h2>
                        <p class="muted">
                            <?= e((string) $account['email']) ?>
                            <?php if ($inscritLe !== false): ?>
                                · inscrit le <?= e(date_fr($inscritLe)) ?>
                            <?php endif; ?>
                        </p>
                    </div>
                    <span class="badge <?= $verifie ? 'badge--success' : 'badge--warning' ?>">
                        <?= $verifie ? 'E-mail confirmé' : 'E-mail non confirmé' ?>
                    </span>
                </div>

                <div class="grid grid--2">
                    <?php if ($verifie): ?>
                    <form class="profile-form" method="post" action="<?= e(url('/utilisateur-approuver')) ?>"
                        data-once>
                        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                        <input type="hidden" name="id" value="<?= $id ?>">

                        <div class="form-grid">
                            <div class="form-field">
                                <label class="form-label" for="role-<?= $id ?>">Rôle attribué</label>
                                <select class="form-select" id="role-<?= $id ?>" name="role" required>
                                    <?php foreach ($roles as $role): ?>
                                        <option value="<?= e($role) ?>" <?= $role === 'etudiant' ? 'selected' : '' ?>>
                                            <?= e($roleLabels[$role] ?? ucfirst($role)) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-field">
                                <label class="form-label" for="groupe-<?= $id ?>">Groupe</label>
                                <input class="form-input" type="text" id="groupe-<?= $id ?>" name="groupe"
                                    maxlength="50" placeholder="Ex. L2-G1">
                            </div>
                        </div>

                        <label class="check-field" for="planning-<?= $id ?>">
                            <input type="checkbox" id="planning-<?= $id ?>" name="planning" value="1">
                            <span>Peut gérer le planning et les salles (responsables)</span>
                        </label>

                        <div class="profile-form__actions">
                            <button class="btn btn--primary" type="submit" data-loading="Validation...">
                                <?= icon('check') ?> Approuver le compte
                            </button>
                        </div>
                    </form>
                    <?php else: ?>
                        <div class="profile-form">
                            <p class="muted">
                                Ce compte attend la confirmation de son adresse e-mail.
                                Il sera activé automatiquement dès que l’utilisateur aura cliqué
                                sur le lien reçu. Vous pouvez le refuser si nécessaire.
                            </p>
                        </div>
                    <?php endif; ?>

                    <form class="profile-form" method="post" action="<?= e(url('/utilisateur-refuser')) ?>"
                        data-once data-confirm="Refuser la demande de <?= e($nomComplet) ?> ?">
                        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                        <input type="hidden" name="id" value="<?= $id ?>">

                        <div class="form-field">
                            <label class="form-label" for="motif-<?= $id ?>">Motif du refus</label>
                            <input class="form-input" type="text" id="motif-<?= $id ?>" name="motif"
                                maxlength="500" required placeholder="Ex. informations incomplètes">
                        </div>

                        <div class="profile-form__actions">
                            <button class="btn btn--danger-outline" type="submit">
                                <?= icon('x') ?> Refuser la demande
                            </button>
                        </div>
                    </form>
                </div>
            </section>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
