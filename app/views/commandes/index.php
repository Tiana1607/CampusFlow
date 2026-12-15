<?php
$orders = is_array($orders ?? null) ? $orders : [];
$filters = is_array($filters ?? null) ? $filters : [];
$manager = (bool) ($manager ?? false);
$corbeille = $manager && (($filters['mode'] ?? '') === 'corbeille');
$includeArchived = $manager && (($filters['mode'] ?? '') === 'toutes');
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

$pageTitle = $corbeille
    ? 'Corbeille des commandes'
    : ($includeArchived ? 'Toutes les commandes' : ($manager ? 'Gestion des commandes' : 'Mes commandes'));
$activeNav = 'commandes';
$breadcrumbs = [['label' => $pageTitle]];
$hasFilters = $manager && (
    ($filters['q'] ?? '') !== ''
    || ($filters['statut'] ?? '') !== ''
    || ($filters['paiement'] ?? '') !== ''
    || ($filters['type'] ?? '') !== ''
    || ($filters['date_debut'] ?? '') !== ''
    || ($filters['date_fin'] ?? '') !== ''
);
$query = $manager ? array_filter([
    'q' => (string) ($filters['q'] ?? ''),
    'statut' => (string) ($filters['statut'] ?? ''),
    'paiement' => (string) ($filters['paiement'] ?? ''),
    'type' => (string) ($filters['type'] ?? ''),
    'date_debut' => (string) ($filters['date_debut'] ?? ''),
    'date_fin' => (string) ($filters['date_fin'] ?? ''),
    'mode' => $corbeille ? 'corbeille' : ($includeArchived ? 'toutes' : ''),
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
            <?= $corbeille
                ? 'Les commandes terminées, annulées ou refusées peuvent être restaurées.'
                : ($manager
                ? 'Consultez les commandes et vérifiez les paiements reçus au guichet.'
                : 'Retrouvez vos commandes et les billets émis après confirmation du paiement.') ?>
        </p>
    </div>
    <?php if (!$manager): ?>
        <div class="page-head__actions">
            <a class="btn btn--primary" href="<?= e(url('/commandes/nouvelle')) ?>">
                <?= icon('plus') ?> Nouvelle commande
            </a>
        </div>
    <?php else: ?>
        <div class="page-head__actions">
            <?php if ($corbeille): ?>
                <a class="btn btn--secondary" href="<?= e(url('/commandes')) ?>"><?= icon('chevron-left') ?> Retour aux commandes</a>
            <?php else: ?>
                <?php if ($includeArchived): ?>
                    <a class="btn btn--secondary" href="<?= e(url('/commandes')) ?>"><?= icon('clipboard') ?> Commandes actives</a>
                <?php else: ?>
                    <a class="btn btn--secondary" href="<?= e(url('/commandes?mode=toutes')) ?>"><?= icon('clipboard') ?> Toutes les commandes</a>
                <?php endif; ?>
                <a class="btn btn--secondary" href="<?= e(url('/commandes?mode=corbeille')) ?>"><?= icon('trash') ?> Corbeille</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php if ($manager && !$corbeille): ?>
    <form class="toolbar" method="get" action="<?= e(url('/commandes')) ?>" role="search">
        <?php if ($includeArchived): ?><input type="hidden" name="mode" value="toutes"><?php endif; ?>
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
            <label class="sr-only" for="orders-date-start">Date de paiement/création à partir du</label>
            <input class="form-input" type="date" id="orders-date-start" name="date_debut"
                value="<?= e((string) ($filters['date_debut'] ?? '')) ?>">
            <label class="sr-only" for="orders-date-end">Date de paiement/création jusqu’au</label>
            <input class="form-input" type="date" id="orders-date-end" name="date_fin"
                value="<?= e((string) ($filters['date_fin'] ?? '')) ?>">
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
            <a class="btn btn--ghost btn--sm" href="<?= e(url($includeArchived ? '/commandes?mode=toutes' : '/commandes')) ?>">Réinitialiser</a>
        </div>
    </form>
<?php endif; ?>

<div class="section-space" aria-hidden="true"></div>

<?php if ($orders === []): ?>
    <?php partial('empty_state', [
        'icon' => 'clipboard',
        'title' => $corbeille
            ? 'La corbeille est vide'
            : ($manager
                ? ($hasFilters ? 'Aucune commande ne correspond' : 'Aucune commande pour le moment')
                : 'Vous n’avez pas encore de commande'),
        'text' => $corbeille
            ? 'Les commandes archivées apparaîtront ici.'
            : ($manager
                ? ($hasFilters ? 'Modifiez vos filtres ou votre recherche.' : 'Les commandes des étudiants apparaîtront ici.')
                : 'Parcourez le catalogue pour commander un service ou un billet.'),
        'action' => $corbeille
            ? null
            : ($manager
            ? ($hasFilters ? ['label' => 'Réinitialiser les filtres', 'href' => url('/commandes'), 'icon' => 'filter', 'class' => 'btn--secondary'] : null)
            : ['label' => 'Voir le catalogue', 'href' => url('/commandes/nouvelle'), 'icon' => 'file']),
    ]); ?>
<?php else: ?>
    <section class="card" aria-labelledby="orders-title">
        <div class="card__head">
            <div>
                <h2 class="card__title" id="orders-title"><?= $corbeille ? 'Commandes archivées' : ($manager ? 'Toutes les commandes' : 'Historique de mes commandes') ?></h2>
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
                            <th class="table__actions"><?= $corbeille ? 'Restauration' : 'Actions' ?></th>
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
                                <td data-label="Commande">
                                    <span class="table__title">#<?= $id ?></span>
                                    <?php if (!empty($order['deleted_at'])): ?><span class="table__sub">Dans la corbeille</span><?php endif; ?>
                                </td>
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
                                <td class="table__actions" data-label="Actions">
                                    <div class="feed__actions">
                                        <?php if ($corbeille || !empty($order['deleted_at'])): ?>
                                            <form method="post" action="<?= e(url('/commandes/' . $id . '/restaurer')) ?>">
                                                <input type="hidden" name="_token" value="<?= e((string) ($csrf ?? '')) ?>">
                                                <button class="btn btn--secondary btn--sm" type="submit"><?= icon('check') ?> Restaurer</button>
                                            </form>
                                        <?php else: ?>
                                            <a class="btn btn--secondary btn--sm" href="<?= e(url('/commandes/' . $id)) ?>">
                                                <?= icon('eye') ?> Voir
                                            </a>
                                            <?php if (in_array($orderStatus, ['terminee', 'annulee', 'refusee'], true)): ?>
                                                <button class="btn btn--danger-outline btn--sm" type="button" data-modal-open
                                                    data-confirm-action="<?= e(url('/commandes/' . $id . '/supprimer')) ?>"
                                                    data-confirm-title="Déplacer la commande #<?= $id ?> dans la corbeille ?"
                                                    data-confirm-text="La commande sera masquée des listes actives et pourra être restaurée."
                                                    data-confirm-label="Déplacer dans la corbeille">
                                                    <?= icon('trash') ?> Supprimer
                                                </button>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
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
