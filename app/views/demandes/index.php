<?php
$demandes = is_array($demandes ?? null) ? $demandes : [];
$filters = is_array($filters ?? null) ? $filters : [];
$total = (int) ($total ?? 0);
$page = max(1, (int) ($page ?? 1));
$pages = max(1, (int) ($pages ?? 1));
$csrf = (string) ($csrf ?? '');

$filters = array_merge([
    'type' => '',
    'q' => '',
], $filters);

$typeLabels = [
    'email' => "Changement d’e-mail",
    'mot_de_passe' => 'Changement de mot de passe',
    'reinitialisation' => 'Réinitialisation du mot de passe',
];

$hasFilters = $filters['type'] !== '' || $filters['q'] !== '';

$pageTitle = 'Demandes de compte';
$activeNav = 'demandes-compte';
$breadcrumbs = [
    ['label' => 'Utilisateurs', 'href' => url('/utilisateurs')],
    ['label' => 'Demandes de compte', 'href' => null],
];

ob_start();
?>
<div class="page-head">
    <div class="page-head__titles">
        <span class="hero__eyebrow"><?= icon('file') ?> Administration</span>
        <h1 class="hero__title">Demandes de compte</h1>
        <p class="hero__text">
            <?= $total ?> demande<?= $total > 1 ? 's' : '' ?> en attente de validation.
            Les mots de passe ne sont jamais affichés.
        </p>
    </div>

    <div class="page-head__actions">
        <a class="btn btn--secondary" href="<?= e(url('/utilisateurs')) ?>">
            <?= icon('users') ?> Utilisateurs
        </a>
        <a class="btn btn--ghost" href="<?= e(url('/utilisateurs-en-attente')) ?>">
            <?= icon('clock') ?> Comptes en attente
        </a>
    </div>
</div>

<form class="toolbar" method="get" action="<?= e(url('/demandes-compte')) ?>">
    <input class="form-input toolbar__search" type="search" name="q"
        value="<?= e((string) $filters['q']) ?>" placeholder="Rechercher un utilisateur…"
        aria-label="Rechercher un utilisateur">

    <div class="toolbar__group">
        <select class="form-select" name="type" aria-label="Filtrer par type de demande">
            <option value="">Tous les types</option>
            <?php foreach ($typeLabels as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= $filters['type'] === $value ? 'selected' : '' ?>>
                    <?= e($label) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button class="btn btn--secondary btn--sm" type="submit">
            <?= icon('filter') ?> Filtrer
        </button>
        <a class="btn btn--ghost btn--sm" href="<?= e(url('/demandes-compte')) ?>">Réinitialiser</a>
    </div>
</form>

<div class="section-space" aria-hidden="true"></div>

<?php if ($demandes === []): ?>
    <?php partial('empty_state', [
        'icon' => 'inbox',
        'title' => $hasFilters ? 'Aucune demande ne correspond' : 'Aucune demande en attente',
        'text' => $hasFilters
            ? 'Modifiez votre recherche ou réinitialisez les filtres.'
            : 'Les demandes de changement d’identifiants apparaîtront ici.',
        'action' => $hasFilters
            ? ['label' => 'Réinitialiser les filtres', 'href' => url('/demandes-compte'), 'icon' => 'filter']
            : ['label' => 'Retour aux utilisateurs', 'href' => url('/utilisateurs'), 'icon' => 'users'],
    ]); ?>
<?php else: ?>
    <div class="stack">
        <?php foreach ($demandes as $demande): ?>
            <?php
            $id = (int) $demande['id'];
            $type = (string) $demande['type'];
            $nomComplet = trim((string) $demande['prenom'] . ' ' . (string) $demande['nom']);
            $creeLe = strtotime((string) $demande['created_at']);
            ?>
            <section class="card card--pad">
                <div class="page-head page-head--compact">
                    <div class="page-head__titles">
                        <h2 class="card__title"><?= e($nomComplet) ?></h2>
                        <p class="muted">
                            <?= e((string) $demande['user_email']) ?>
                            · <?= e($typeLabels[$type] ?? ucfirst($type)) ?>
                            <?php if ($creeLe !== false): ?>
                                · demandé le <?= e(date_fr($creeLe)) ?>
                            <?php endif; ?>
                        </p>
                    </div>
                    <span class="badge badge--warning">En attente</span>
                </div>

                <?php if ($type === 'email'): ?>
                    <div class="account-list">
                        <p><span class="muted">Adresse actuelle :</span> <?= e((string) $demande['email_actuel']) ?></p>
                        <p><span class="muted">Nouvelle adresse :</span> <strong><?= e((string) $demande['email_demande']) ?></strong></p>
                    </div>
                <?php else: ?>
                    <p class="muted">
                        L’utilisateur a fourni un nouveau mot de passe. Il est stocké de façon sécurisée
                        et ne peut pas être affiché. Accepter appliquera ce nouveau mot de passe.
                    </p>
                <?php endif; ?>

                <div class="grid grid--2 section-gap">
                    <form method="post" action="<?= e(url('/demande-compte-accepter')) ?>"
                        data-confirm="Accepter la demande de <?= e($nomComplet) ?> ?">
                        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                        <input type="hidden" name="id" value="<?= $id ?>">
                        <button class="btn btn--primary" type="submit">
                            <?= icon('check') ?> Accepter la demande
                        </button>
                    </form>

                    <form class="profile-form" method="post" action="<?= e(url('/demande-compte-refuser')) ?>"
                        data-confirm="Refuser la demande de <?= e($nomComplet) ?> ?">
                        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                        <input type="hidden" name="id" value="<?= $id ?>">

                        <div class="form-field">
                            <label class="form-label" for="motif-<?= $id ?>">Motif du refus</label>
                            <input class="form-input" type="text" id="motif-<?= $id ?>" name="motif"
                                maxlength="500" required placeholder="Ex. demande non justifiée">
                        </div>

                        <div class="profile-form__actions">
                            <button class="btn btn--danger-outline" type="submit">
                                <?= icon('x') ?> Refuser
                            </button>
                        </div>
                    </form>
                </div>
            </section>
        <?php endforeach; ?>
    </div>

    <?php partial('pagination', [
        'page' => $page,
        'pages' => $pages,
        'baseUrl' => url('/demandes-compte'),
        'query' => array_filter([
            'type' => (string) $filters['type'],
            'q' => (string) $filters['q'],
        ], static fn ($value) => $value !== ''),
        'label' => 'Pagination des demandes de compte',
    ]); ?>
<?php endif; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
