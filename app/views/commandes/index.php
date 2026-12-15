<?php
$orders = is_array($orders ?? null) ? $orders : [];
$filters = is_array($filters ?? null) ? $filters : [];
$manager = (bool) ($manager ?? false);
$total = (int) ($total ?? 0);
$page = max(1, (int) ($page ?? 1));
$pages = max(1, (int) ($pages ?? 1));

$orderStatuses = [
    'en_attente' => 'En attente',
    'en_cours' => 'En cours',
    'terminee' => 'Terminée',
    'annulee' => 'Annulée',
    'refusee' => 'Refusée',
];
$paymentStatuses = [
    'a_payer' => 'À payer',
    'paye' => 'Payé',
    'annule' => 'Annulé',
];
$statusBadges = [
    'en_attente' => 'badge--warning',
    'en_cours' => 'badge--info',
    'terminee' => 'badge--success',
    'annulee' => 'badge--neutral',
    'refusee' => 'badge--danger',
];
$paymentBadges = [
    'a_payer' => 'badge--warning',
    'paye' => 'badge--success',
    'annule' => 'badge--neutral',
];

$pageTitle = $manager ? 'Gestion des commandes' : 'Mes commandes';
$activeNav = 'commandes';
$breadcrumbs = [['label' => $pageTitle]];
$hasFilters = $manager && (
    ($filters['q'] ?? '') !== ''
    || ($filters['statut'] ?? '') !== ''
    || ($filters['paiement'] ?? '') !== ''
    || ($filters['type'] ?? '') !== ''
);
$query = $manager ? array_filter([
    'q' => (string) ($filters['q'] ?? ''),
    'statut' => (string) ($filters['statut'] ?? ''),
    'paiement' => (string) ($filters['paiement'] ?? ''),
    'type' => (string) ($filters['type'] ?? ''),
    'tri' => (string) ($filters['tri'] ?? 'date'),
    'ordre' => (string) ($filters['ordre'] ?? 'desc'),
], static fn(string $value): bool => $value !== '') : [];

ob_start();
?>
<div class="page-head">
    <div class="page-head__titles">
        <span class="hero__eyebrow"><?= icon('clipboard') ?> CampusFlow</span>
        <h1 class="hero__title"><?= e($pageTitle) ?></h1>
        <p class="hero__text">
            <?= $manager
                ? 'Consultez les commandes et vérifiez les paiements reçus au guichet.'
                : 'Retrouvez vos commandes et les billets émis après confirmation du paiement.' ?>
        </p>
    </div>
    <?php if (!$manager): ?>
        <div class="page-head__actions">
            <a class="btn btn--primary" href="<?= e(url('/commandes/nouvelle')) ?>">
                <?= icon('plus') ?> Nouvelle commande
            </a>
        </div>
    <?php endif; ?>
</div>

<?php if ($manager): ?>
    <form class="toolbar" method="get" action="<?= e(url('/commandes')) ?>" role="search">
        <input class="form-input toolbar__search" type="search" name="q"
            value="<?= e((string) ($filters['q'] ?? '')) ?>"
            placeholder="Rechercher une commande, un étudiant ou un article…"
            aria-label="Rechercher une commande, un étudiant ou un article">
        <div class="toolbar__group">
            <select class="form-select" name="statut" aria-label="Filtrer par statut de commande">
                <option value="">Tous les statuts</option>
                <?php foreach ($orderStatuses as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= ($filters['statut'] ?? '') === $value ? 'selected' : '' ?>>
                        <?= e($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select class="form-select" name="paiement" aria-label="Filtrer par statut de paiement">
                <option value="">Tous les paiements</option>
                <?php foreach ($paymentStatuses as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= ($filters['paiement'] ?? '') === $value ? 'selected' : '' ?>>
                        <?= e($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select class="form-select" name="type" aria-label="Filtrer par type d’article">
                <option value="">Tous les articles</option>
                <option value="service" <?= ($filters['type'] ?? '') === 'service' ? 'selected' : '' ?>>Services</option>
                <option value="billet" <?= ($filters['type'] ?? '') === 'billet' ? 'selected' : '' ?>>Billets</option>
            </select>
            <select class="form-select" name="tri" aria-label="Trier les commandes par">
                <option value="date" <?= ($filters['tri'] ?? 'date') === 'date' ? 'selected' : '' ?>>Date</option>
                <option value="total" <?= ($filters['tri'] ?? '') === 'total' ? 'selected' : '' ?>>Montant</option>
                <option value="etudiant" <?= ($filters['tri'] ?? '') === 'etudiant' ? 'selected' : '' ?>>Étudiant</option>
                <option value="statut" <?= ($filters['tri'] ?? '') === 'statut' ? 'selected' : '' ?>>Statut</option>
            </select>
            <select class="form-select" name="ordre" aria-label="Ordre de tri">
                <option value="desc" <?= ($filters['ordre'] ?? 'desc') === 'desc' ? 'selected' : '' ?>>Décroissant</option>
                <option value="asc" <?= ($filters['ordre'] ?? '') === 'asc' ? 'selected' : '' ?>>Croissant</option>
            </select>
            <button class="btn btn--secondary btn--sm" type="submit"><?= icon('filter') ?> Filtrer</button>
            <a class="btn btn--ghost btn--sm" href="<?= e(url('/commandes')) ?>">Réinitialiser</a>
        </div>
    </form>
<?php endif; ?>

<div class="section-space" aria-hidden="true"></div>

<?php if ($orders === []): ?>
    <?php partial('empty_state', [
        'icon' => 'clipboard',
        'title' => $manager
            ? ($hasFilters ? 'Aucune commande ne correspond' : 'Aucune commande pour le moment')
            : 'Vous n’avez pas encore de commande',
        'text' => $manager
            ? ($hasFilters ? 'Modifiez vos filtres ou votre recherche.' : 'Les commandes des étudiants apparaîtront ici.')
            : 'Parcourez le catalogue pour commander un service ou un billet.',
        'action' => $manager
            ? ($hasFilters ? ['label' => 'Réinitialiser les filtres', 'href' => url('/commandes'), 'icon' => 'filter', 'class' => 'btn--secondary'] : null)
            : ['label' => 'Voir le catalogue', 'href' => url('/commandes/nouvelle'), 'icon' => 'file'],
    ]); ?>
<?php else: ?>
    <section class="card" aria-labelledby="orders-title">
        <div class="card__head">
            <div>
                <h2 class="card__title" id="orders-title"><?= $manager ? 'Toutes les commandes' : 'Historique de mes commandes' ?></h2>
                <p class="card__sub"><?= $total ?> commande<?= $total === 1 ? '' : 's' ?></p>
            </div>
        </div>
        <div class="card__body">
            <div class="table-wrap" role="region" aria-label="<?= e($pageTitle) ?>" tabindex="0">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Commande</th>
                            <?php if ($manager): ?><th>Étudiant</th><?php endif; ?>
                            <th>Date</th>
                            <th>Montant</th>
                            <th>Statut</th>
                            <th>Paiement</th>
                            <th class="table__actions">Détail</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <?php
                            $id = (int) $order['id'];
                            $created = strtotime((string) $order['created_at']);
                            $orderStatus = (string) $order['statut'];
                            $paymentStatus = (string) $order['statut_paiement'];
                            ?>
                            <tr>
                                <td data-label="Commande"><span class="table__title">#<?= $id ?></span></td>
                                <?php if ($manager): ?>
                                    <td data-label="Étudiant">
                                        <span class="table__title"><?= e(trim((string) $order['prenom'] . ' ' . (string) $order['nom'])) ?></span>
                                        <span class="table__sub"><?= e((string) $order['email']) ?></span>
                                    </td>
                                <?php endif; ?>
                                <td data-label="Date">
                                    <?= $created !== false ? e(date('d/m/Y H:i', $created)) : '—' ?>
                                </td>
                                <td data-label="Montant"><?= number_format((int) $order['total'], 0, ',', ' ') ?> MGA</td>
                                <td data-label="Statut">
                                    <span class="badge <?= e($statusBadges[$orderStatus] ?? 'badge--neutral') ?>">
                                        <?= e($orderStatuses[$orderStatus] ?? ucfirst($orderStatus)) ?>
                                    </span>
                                </td>
                                <td data-label="Paiement">
                                    <span class="badge <?= e($paymentBadges[$paymentStatus] ?? 'badge--neutral') ?>">
                                        <?= e($paymentStatuses[$paymentStatus] ?? ucfirst($paymentStatus)) ?>
                                    </span>
                                </td>
                                <td class="table__actions" data-label="Détail">
                                    <a class="btn btn--secondary btn--sm" href="<?= e(url('/commandes/' . $id)) ?>">
                                        <?= icon('eye') ?> Voir
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <?php partial('pagination', [
        'page' => $page,
        'pages' => $pages,
        'baseUrl' => url('/commandes'),
        'query' => $query,
        'label' => 'Pagination des commandes',
    ]); ?>
<?php endif; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
