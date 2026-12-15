<?php
$lines = is_array($lines ?? null) ? $lines : [];
$total = (int) ($total ?? 0);
$quoteToken = (string) ($quoteToken ?? '');
$csrf = (string) ($csrf ?? '');
$errors = is_array($errors ?? null) ? $errors : [];
$pageTitle = 'Vérifier la commande';
$activeNav = 'catalogue';
$breadcrumbs = [
    ['label' => 'Catalogue', 'href' => url('/commandes/nouvelle')],
    ['label' => 'Vérifier la commande'],
];

ob_start();
?>
<div class="page-head">
    <div class="page-head__titles">
        <h1 class="page-title">Vérifier la commande</h1>
        <p class="page-subtitle">Relisez les articles et le montant avant de confirmer.</p>
    </div>
</div>

<?php if (isset($errors['_form'])): ?>
    <div class="flash flash--error" role="alert">
        <span class="flash__icon" aria-hidden="true"><?= icon('error') ?></span>
        <div class="flash__body">
            <p class="flash__label">Erreur</p>
            <p class="flash__msg"><?= e((string) $errors['_form']) ?></p>
        </div>
    </div>
<?php endif; ?>

<section class="card" aria-labelledby="recapitulatif-title">
    <div class="card__head">
        <div>
            <h2 class="card__title" id="recapitulatif-title">Récapitulatif</h2>
            <p class="card__sub"><?= count($lines) ?> ligne<?= count($lines) === 1 ? '' : 's' ?></p>
        </div>
    </div>
    <div class="card__body">
        <div class="table-wrap" role="region" aria-label="Récapitulatif de la commande" tabindex="0">
            <table class="table table--checkout">
                <thead>
                    <tr>
                        <th>Article</th>
                        <th>Type</th>
                        <th>Quantité</th>
                        <th>Tarif unitaire</th>
                        <th>Total ligne</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lines as $line): ?>
                        <tr>
                            <td data-label="Article">
                                <span class="table__title"><?= e((string) $line['name']) ?></span>
                                <?php if ($line['type'] === 'billet'): ?>
                                    <span class="table__sub"><?= e((string) $line['event_title']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Type"><?= $line['type'] === 'billet' ? 'Billet' : 'Service' ?></td>
                            <td data-label="Quantité"><?= (int) $line['quantity'] ?></td>
                            <td data-label="Tarif unitaire"><?= number_format((int) $line['price'], 0, ',', ' ') ?> MGA</td>
                            <td data-label="Total ligne"><?= number_format((int) $line['line_total'], 0, ',', ' ') ?> MGA</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <dl class="event-detail section-gap">
            <div class="event-detail__item">
                <dt>Articles et services</dt>
                <dd><?= number_format($total, 0, ',', ' ') ?> MGA</dd>
            </div>
            <div class="event-detail__item">
                <dt>Frais de paiement supplémentaires</dt>
                <dd>0 MGA</dd>
            </div>
            <div class="event-detail__item">
                <dt><strong>Total à régler</strong></dt>
                <dd><strong><?= number_format($total, 0, ',', ' ') ?> MGA</strong></dd>
            </div>
        </dl>
    </div>
</section>

<section class="card card--pad">
    <h2 class="card__title">Paiement au guichet</h2>
    <p>Après confirmation, réglez le montant en espèces au guichet de l’établissement. Un responsable validera le paiement dans CampusFlow.</p>
    <p class="muted">La commande seule ne réserve pas de place. Pour un billet, l’inscription et la réservation sont créées uniquement après confirmation du paiement.</p>
</section>

<div class="page-head__actions">
    <a class="btn btn--secondary"
        href="<?= e(url('/commandes/nouvelle') . '?quote_token=' . rawurlencode($quoteToken)) ?>">
        Modifier la sélection
    </a>
    <form method="post" action="<?= e(url('/commandes')) ?>">
        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
        <input type="hidden" name="quote_token" value="<?= e($quoteToken) ?>">
        <button class="btn btn--primary" type="submit">
            <?= icon('check') ?> Confirmer la commande
        </button>
    </form>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
