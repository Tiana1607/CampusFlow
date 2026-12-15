<?php
$order = is_array($order ?? null) ? $order : [];
$history = is_array($history ?? null) ? $history : [];
$manager = (bool) ($manager ?? false);
$lines = is_array($order['lignes'] ?? null) ? $order['lignes'] : [];
$id = (int) ($order['id'] ?? 0);
$orderStatuses = [
    'en_attente' => 'En attente',
    'en_cours' => 'En cours',
    'terminee' => 'Terminée',
    'annulee' => 'Annulée',
    'refusee' => 'Refusée',
];
$paymentStatuses = [
    'a_payer' => 'À payer au guichet',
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
$paymentBadges = ['a_payer' => 'badge--warning', 'paye' => 'badge--success', 'annule' => 'badge--neutral'];
$created = strtotime((string) ($order['created_at'] ?? ''));
$paidAt = !empty($order['paye_at']) ? strtotime((string) $order['paye_at']) : false;
$pageTitle = 'Commande #' . $id;
$activeNav = 'commandes';
$csrf = (string) ($csrf ?? '');
$breadcrumbs = [
    ['label' => 'Commandes', 'href' => url('/commandes')],
    ['label' => $pageTitle],
];

ob_start();
?>
<div class="page-head">
    <div class="page-head__titles">
        <span class="hero__eyebrow"><?= icon('clipboard') ?> Détail</span>
        <h1 class="hero__title"><?= e($pageTitle) ?></h1>
        <p class="hero__text">
            <?= $created !== false ? 'Créée le ' . e(date('d/m/Y à H:i', $created)) : 'Date de création non disponible' ?>
        </p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--secondary" href="<?= e(url('/commandes')) ?>">
            <?= icon('chevron-left') ?> <?= $manager ? 'Retour aux commandes' : 'Mes commandes' ?>
        </a>
        <?php if ($manager && in_array((string) $order['statut'], ['terminee', 'annulee', 'refusee'], true)): ?>
            <button class="btn btn--danger-outline" type="button" data-modal-open
                data-confirm-action="<?= e(url('/commandes/' . $id . '/supprimer')) ?>"
                data-confirm-title="Déplacer la commande #<?= $id ?> dans la corbeille ?"
                data-confirm-text="La commande sera masquée des listes actives et pourra être restaurée."
                data-confirm-label="Déplacer dans la corbeille">
                <?= icon('trash') ?> Supprimer
            </button>
        <?php endif; ?>
    </div>
</div>

<section class="card" aria-labelledby="order-summary-title">
    <div class="card__head">
        <div>
            <h2 class="card__title" id="order-summary-title">Résumé</h2>
            <p class="card__sub">Commande #<?= $id ?></p>
        </div>
        <div>
            <span class="badge <?= e($statusBadges[(string) $order['statut']] ?? 'badge--neutral') ?>">
                <?= e($orderStatuses[(string) $order['statut']] ?? ucfirst((string) $order['statut'])) ?>
            </span>
            <span class="badge <?= e($paymentBadges[(string) $order['statut_paiement']] ?? 'badge--neutral') ?>">
                <?= e($paymentStatuses[(string) $order['statut_paiement']] ?? ucfirst((string) $order['statut_paiement'])) ?>
            </span>
        </div>
    </div>
    <div class="card__body">
        <dl class="event-detail">
            <?php if ($manager): ?>
                <div class="event-detail__item">
                    <dt><?= icon('user') ?> Étudiant</dt>
                    <dd><?= e(trim((string) $order['prenom'] . ' ' . (string) $order['nom'])) ?> · <?= e((string) $order['email']) ?></dd>
                </div>
            <?php endif; ?>
            <div class="event-detail__item">
                <dt><?= icon('file') ?> Mode de paiement</dt>
                <dd>Paiement en espèces au guichet</dd>
            </div>
            <?php if ($paidAt !== false): ?>
                <div class="event-detail__item">
                    <dt><?= icon('check') ?> Paiement confirmé le</dt>
                    <dd><?= e(date('d/m/Y à H:i', $paidAt)) ?></dd>
                </div>
            <?php endif; ?>
            <?php if (!empty($order['confirmateur_nom'])): ?>
                <div class="event-detail__item">
                    <dt><?= icon('user') ?> Paiement confirmé par</dt>
                    <dd><?= e(trim((string) $order['confirmateur_prenom'] . ' ' . (string) $order['confirmateur_nom'])) ?></dd>
                </div>
            <?php endif; ?>
        </dl>
    </div>
</section>

<section class="card" aria-labelledby="order-lines-title">
    <div class="card__head">
        <div>
            <h2 class="card__title" id="order-lines-title">Articles commandés</h2>
            <p class="card__sub"><?= count($lines) ?> ligne<?= count($lines) === 1 ? '' : 's' ?></p>
        </div>
    </div>
    <div class="card__body">
        <?php if ($lines === []): ?>
            <p class="muted">Aucun article n’est rattaché à cette commande.</p>
        <?php else: ?>
            <div class="table-wrap" role="region" aria-label="Articles de la commande" tabindex="0">
                <table class="table table--checkout">
                    <thead>
                        <tr>
                            <th>Article</th>
                            <th>Type</th>
                            <th>Quantité</th>
                            <th>Prix enregistré</th>
                            <th>Total ligne</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lines as $line): ?>
                            <?php $lineTotal = (int) $line['quantite'] * (int) $line['prix_unitaire']; ?>
                            <tr>
                                <td data-label="Article">
                                    <span class="table__title"><?= e((string) $line['nom']) ?></span>
                                    <?php if (!empty($line['evenement_titre'])): ?>
                                        <span class="table__sub"><?= e((string) $line['evenement_titre']) ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($line['code_billet'])): ?>
                                        <span class="table__sub">Code billet : <strong><?= e((string) $line['code_billet']) ?></strong></span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Type"><?= $line['type'] === 'billet' ? 'Billet' : 'Service' ?></td>
                                <td data-label="Quantité"><?= (int) $line['quantite'] ?></td>
                                <td data-label="Prix enregistré"><?= number_format((int) $line['prix_unitaire'], 0, ',', ' ') ?> MGA</td>
                                <td data-label="Total ligne"><?= number_format($lineTotal, 0, ',', ' ') ?> MGA</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="4">Total à régler</th>
                            <th><?= number_format((int) $order['total'], 0, ',', ' ') ?> MGA</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php if ($manager && $order['statut_paiement'] === 'a_payer'): ?>
    <section class="card card--pad" aria-labelledby="confirm-payment-title">
        <h2 class="card__title" id="confirm-payment-title">Confirmer le paiement reçu</h2>
        <p>Vérifiez que le montant a bien été réglé en espèces au guichet. Une place de billet sera réservée au moment de la confirmation.</p>
        <form method="post" action="<?= e(url('/commandes/' . $id . '/confirmer-paiement')) ?>">
            <input type="hidden" name="_token" value="<?= e($csrf) ?>">
            <button class="btn btn--primary" type="submit">
                <?= icon('check') ?> Confirmer le paiement
            </button>
        </form>
    </section>
<?php elseif (!$manager && $order['statut_paiement'] === 'a_payer'): ?>
    <section class="card card--pad">
        <h2 class="card__title">Prochaine étape : paiement au guichet</h2>
        <p>Présentez la référence de commande #<?= $id ?> et réglez en espèces. Un responsable confirmera le paiement dans l’application.</p>
        <p class="muted">Les billets et les places associées seront disponibles après cette confirmation.</p>
    </section>
<?php endif; ?>

<?php if ($manager && in_array((string) $order['statut'], ['en_attente', 'en_cours'], true)): ?>
    <section class="card card--pad" aria-labelledby="order-processing-title">
        <h2 class="card__title" id="order-processing-title">Traitement de la commande</h2>
        <p>Les changements de statut sont ajoutés à l’historique et signalés à l’étudiant.</p>
        <form class="form-grid section-gap--small" method="post" action="<?= e(url('/commandes/' . $id . '/statut')) ?>">
            <input type="hidden" name="_token" value="<?= e($csrf) ?>">
            <div class="form-field">
                <label for="statut">Action</label>
                <select class="form-select" id="statut" name="statut" required>
                    <?php if ($order['statut'] === 'en_attente'): ?>
                        <option value="refusee">Refuser la commande</option>
                        <option value="annulee">Annuler la commande</option>
                    <?php else: ?>
                        <option value="terminee">Terminer la commande</option>
                        <option value="refusee">Refuser la commande</option>
                        <option value="annulee">Annuler la commande</option>
                    <?php endif; ?>
                </select>
            </div>
            <div class="form-field">
                <label for="commentaire">Motif ou commentaire <span class="muted">(obligatoire en cas de refus)</span></label>
                <textarea class="form-input" id="commentaire" name="commentaire" rows="3" maxlength="500"></textarea>
            </div>
            <div class="form-field form-field--full">
                <button class="btn btn--secondary" type="submit"><?= icon('check') ?> Enregistrer le statut</button>
            </div>
        </form>
    </section>
<?php endif; ?>

<section class="card" aria-labelledby="order-history-title">
    <div class="card__head">
        <div>
            <h2 class="card__title" id="order-history-title">Historique complet</h2>
            <p class="card__sub">Création et changements enregistrés pour cette commande</p>
        </div>
    </div>
    <div class="card__body">
        <?php if ($history === []): ?>
            <p class="muted">Aucun changement supplémentaire n’a été enregistré.</p>
        <?php else: ?>
            <ol class="order-history">
                <?php foreach ($history as $event): ?>
                    <?php $eventTime = strtotime((string) $event['created_at']); ?>
                    <li>
                        <strong><?= e(\app\models\Journal::actionLabel((string) $event['action'])) ?></strong>
                        <?php if (!empty($event['details'])): ?>
                            <p><?= e((string) $event['details']) ?></p>
                        <?php endif; ?>
                        <small class="muted">
                            <?php if ($eventTime !== false): ?><?= e(date('d/m/Y à H:i', $eventTime)) ?><?php endif; ?>
                            <?php if (!empty($event['prenom']) || !empty($event['nom'])): ?>
                                · <?= e(trim((string) $event['prenom'] . ' ' . (string) $event['nom'])) ?>
                            <?php endif; ?>
                        </small>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </div>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
