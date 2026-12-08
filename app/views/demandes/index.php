<?php
$demandes = is_array($demandes ?? null) ? $demandes : [];
$responsables = is_array($responsables ?? null) ? $responsables : [];
$filters = is_array($filters ?? null) ? $filters : [];
$total = (int) ($total ?? count($demandes));
$page = max(1, (int) ($page ?? 1));
$pages = max(1, (int) ($pages ?? 1));
$isResponsable = ($user['role'] ?? '') === 'responsable';
$typeLabels = [
    'attestation' => 'Attestation',
    'certificat' => 'Certificat',
    'changement_groupe' => 'Changement de groupe',
    'autre' => 'Autre',
];
$statusLabels = [
    'en_attente' => 'En attente',
    'en_cours' => 'En cours',
    'acceptee' => 'Acceptée',
    'refusee' => 'Refusée',
];
$statusBadges = [
    'en_attente' => 'badge--warning',
    'en_cours' => 'badge--info',
    'acceptee' => 'badge--success',
    'refusee' => 'badge--danger',
];
$pageTitle = $isResponsable ? 'Demandes administratives' : 'Mes demandes';
$activeNav = 'demandes';
$dashboardUrl = $isResponsable ? url('/espace-responsable') : url('/espace-etudiant');
$breadcrumbs = [
    ['label' => 'Tableau de bord', 'href' => $dashboardUrl],
    ['label' => $pageTitle, 'href' => null],
];

$filters = array_merge([
    'recherche' => '',
    'statut' => '',
    'type' => '',
    'responsable_id' => '',
    'tri' => 'recent',
], $filters);
$queryConservee = array_filter([
    'recherche' => (string) $filters['recherche'],
    'statut' => (string) $filters['statut'],
    'type' => (string) $filters['type'],
    'responsable_id' => (string) $filters['responsable_id'],
    'tri' => (string) $filters['tri'],
], static fn ($value) => $value !== '');
$hasFilters = (string) $filters['recherche'] !== ''
    || (string) $filters['statut'] !== ''
    || (string) $filters['type'] !== ''
    || (string) $filters['responsable_id'] !== '';
$dateLabel = static function (string $value): string {
    $timestamp = strtotime($value);

    return $timestamp === false ? $value : date_fr($timestamp);
};

ob_start();
?>
<div class="page-head">
    <div class="page-head__titles">
        <h1 class="page-title"><?= e($pageTitle) ?></h1>
        <p class="page-head__date">
            <?= $total ?> demande<?= $total > 1 ? 's' : '' ?>
            <?= $isResponsable ? 'à traiter ou déjà traitée' : 'soumise' . ($total > 1 ? 's' : '') ?>
        </p>
    </div>

    <div class="page-head__actions">
        <?php if (!$isResponsable): ?>
            <a class="btn btn--primary" href="<?= e(url('/demandes/nouvelle')) ?>">
                <?= icon('plus') ?> Nouvelle demande
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if ($isResponsable): ?>
    <form class="toolbar" method="get" action="<?= e(url('/demandes')) ?>" role="search">
        <label class="search search--toolbar toolbar__search">
            <?= icon('search') ?>
            <span class="sr-only">Rechercher une demande ou un étudiant</span>
            <input type="search" name="recherche" value="<?= e((string) $filters['recherche']) ?>"
                placeholder="Étudiant, objet ou description…">
        </label>

        <div class="toolbar__group">
            <select class="form-select" name="statut" aria-label="Filtrer par statut">
                <option value="">Tous les statuts</option>
                <?php foreach ($statusLabels as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $filters['statut'] === $value ? 'selected' : '' ?>>
                        <?= e($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select class="form-select" name="type" aria-label="Filtrer par type">
                <option value="">Tous les types</option>
                <?php foreach ($typeLabels as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $filters['type'] === $value ? 'selected' : '' ?>>
                        <?= e($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select class="form-select" name="responsable_id" aria-label="Filtrer par responsable affecté">
                <option value="">Toutes les attributions</option>
                <option value="none" <?= $filters['responsable_id'] === 'none' ? 'selected' : '' ?>>
                    Non attribuées
                </option>
                <?php foreach ($responsables as $responsable): ?>
                    <?php $responsableId = (string) $responsable['id']; ?>
                    <option value="<?= e($responsableId) ?>" <?= $filters['responsable_id'] === $responsableId ? 'selected' : '' ?>>
                        <?= e((string) $responsable['prenom'] . ' ' . (string) $responsable['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select class="form-select" name="tri" aria-label="Trier les demandes">
                <option value="recent" <?= $filters['tri'] === 'recent' ? 'selected' : '' ?>>Plus récentes</option>
                <option value="ancien" <?= $filters['tri'] === 'ancien' ? 'selected' : '' ?>>Plus anciennes</option>
                <option value="objet" <?= $filters['tri'] === 'objet' ? 'selected' : '' ?>>Objet A-Z</option>
                <option value="type" <?= $filters['tri'] === 'type' ? 'selected' : '' ?>>Type</option>
                <option value="statut" <?= $filters['tri'] === 'statut' ? 'selected' : '' ?>>Statut</option>
            </select>

            <button class="btn btn--primary btn--sm" type="submit"><?= icon('filter') ?> Filtrer</button>
            <a class="btn btn--ghost btn--sm" href="<?= e(url('/demandes')) ?>">Réinitialiser</a>
        </div>
    </form>
<?php endif; ?>

<div style="height: 16px"></div>

<?php if ($demandes === []): ?>
    <?php partial('empty_state', [
        'icon' => 'file',
        'title' => $hasFilters ? 'Aucune demande ne correspond' : 'Aucune demande pour le moment',
        'text' => $hasFilters
            ? 'Modifiez vos filtres ou réinitialisez-les.'
            : ($isResponsable
                ? 'Les demandes des étudiants apparaîtront ici.'
                : 'Envoyez une demande administrative pour la retrouver ici.'),
        'action' => $hasFilters
            ? ['label' => 'Réinitialiser les filtres', 'href' => url('/demandes'), 'icon' => 'filter']
            : (!$isResponsable
                ? ['label' => 'Nouvelle demande', 'href' => url('/demandes/nouvelle'), 'icon' => 'plus']
                : null),
    ]); ?>
<?php elseif ($isResponsable): ?>
    <section class="card" aria-labelledby="demandes-titre">
        <div class="card__head">
            <div>
                <h2 class="card__title" id="demandes-titre">Toutes les demandes</h2>
                <p class="card__sub"><?= $total ?> résultat<?= $total > 1 ? 's' : '' ?></p>
            </div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Demande</th>
                        <th>Étudiant</th>
                        <th>Type</th>
                        <th>Statut</th>
                        <th>Responsable affecté</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($demandes as $demande): ?>
                        <?php
                        $status = (string) $demande['statut'];
                        $assignedName = trim((string) ($demande['responsable_prenom'] ?? '') . ' ' . (string) ($demande['responsable_nom'] ?? ''));
                        $hasAssignee = $demande['responsable_id'] !== null;
                        ?>
                        <tr>
                            <td>
                                <span class="table__title"><?= e((string) $demande['objet']) ?></span>
                                <p class="feed__excerpt"><?= e(excerpt((string) $demande['description'], 100)) ?></p>
                            </td>
                            <td><?= e(trim((string) $demande['etudiant_prenom'] . ' ' . (string) $demande['etudiant_nom'])) ?></td>
                            <td><?= e($typeLabels[(string) $demande['type']] ?? (string) $demande['type']) ?></td>
                            <td>
                                <span class="badge <?= e($statusBadges[$status] ?? 'badge--neutral') ?>">
                                    <?= e($statusLabels[$status] ?? ucfirst($status)) ?>
                                </span>
                            </td>
                            <td>
                                <?= $assignedName !== ''
                                    ? e($assignedName)
                                    : ($hasAssignee ? 'Compte indisponible' : 'Non attribuée') ?>
                            </td>
                            <td><?= e($dateLabel((string) $demande['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <?php partial('pagination', [
        'page' => $page,
        'pages' => $pages,
        'baseUrl' => url('/demandes'),
        'query' => $queryConservee,
        'label' => 'Pagination des demandes',
    ]); ?>
<?php else: ?>
    <section class="card" aria-labelledby="demandes-titre">
        <div class="card__head">
            <div>
                <h2 class="card__title" id="demandes-titre">Historique de mes demandes</h2>
                <p class="card__sub"><?= $total ?> demande<?= $total > 1 ? 's' : '' ?></p>
            </div>
        </div>

        <div class="card__body">
            <div class="feed">
                <?php foreach ($demandes as $demande): ?>
                    <?php
                    $status = (string) $demande['statut'];
                    $assignedName = trim((string) ($demande['responsable_prenom'] ?? '') . ' ' . (string) ($demande['responsable_nom'] ?? ''));
                    ?>
                    <article class="feed__item">
                        <span class="feed__icon feed__icon--amber" aria-hidden="true"><?= icon('file') ?></span>
                        <div class="feed__body">
                            <h3 class="feed__title"><?= e((string) $demande['objet']) ?></h3>
                            <p class="feed__meta">
                                <?= e($typeLabels[(string) $demande['type']] ?? (string) $demande['type']) ?>
                                <span class="dot" aria-hidden="true"></span>
                                <span class="badge <?= e($statusBadges[$status] ?? 'badge--neutral') ?>">
                                    <?= e($statusLabels[$status] ?? ucfirst($status)) ?>
                                </span>
                                <span class="dot" aria-hidden="true"></span>
                                <?= e($dateLabel((string) $demande['created_at'])) ?>
                            </p>
                            <p class="feed__excerpt"><?= e(excerpt((string) $demande['description'], 180)) ?></p>
                            <?php if ($assignedName !== ''): ?>
                                <p class="feed__meta">Responsable : <?= e($assignedName) ?></p>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <?php partial('pagination', [
        'page' => $page,
        'pages' => $pages,
        'baseUrl' => url('/demandes'),
        'label' => 'Pagination de mes demandes',
    ]); ?>
<?php endif; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
