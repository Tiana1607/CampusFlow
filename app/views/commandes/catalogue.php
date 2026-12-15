<?php
$products = is_array($products ?? null) ? $products : [];
$values = is_array($values ?? null) ? $values : [];
$errors = is_array($errors ?? null) ? $errors : [];
$csrf = (string) ($csrf ?? '');
$pageTitle = 'Catalogue';
$activeNav = 'catalogue';
$breadcrumbs = [
    ['label' => 'Catalogue'],
];

$visibleProductIds = array_map(static fn(array $product): int => (int) $product['id'], $products);

ob_start();
?>
<div class="page-head">
    <div class="page-head__titles">
        <span class="hero__eyebrow"><?= icon('file') ?> Vie du campus</span>
        <h1 class="hero__title">Catalogue des services et billets</h1>
        <p class="hero__text">Choisissez les articles souhaités. Le paiement se fait en espèces au guichet.</p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--secondary" href="<?= e(url('/commandes')) ?>">
            <?= icon('clipboard') ?> Mes commandes
        </a>
    </div>
</div>

<?php if (isset($errors['_form'])): ?>
    <div class="flash flash--error" role="alert">
        <span class="flash__icon" aria-hidden="true"><?= icon('error') ?></span>
        <div class="flash__body">
            <p class="flash__label">Vérifiez votre sélection</p>
            <p class="flash__msg"><?= e((string) $errors['_form']) ?></p>
        </div>
    </div>
<?php endif; ?>

<?php foreach (($errors['products'] ?? []) as $productId => $message): ?>
    <?php if (!in_array((int) $productId, $visibleProductIds, true)): ?>
        <p class="form-error" role="alert"><?= e((string) $message) ?></p>
    <?php endif; ?>
<?php endforeach; ?>

<?php if ($products === []): ?>
    <?php partial('empty_state', [
        'icon' => 'inbox',
        'title' => 'Aucun article disponible',
        'text' => 'Les services actifs et les billets des événements à venir apparaîtront ici.',
        'action' => ['label' => 'Voir mes commandes', 'href' => url('/commandes'), 'icon' => 'clipboard', 'class' => 'btn--secondary'],
    ]); ?>
<?php else: ?>
    <form method="post" action="<?= e(url('/commandes/previsualiser')) ?>">
        <input type="hidden" name="_token" value="<?= e($csrf) ?>">

        <section class="card" aria-labelledby="catalogue-title">
            <div class="card__head">
                <div>
                    <h2 class="card__title" id="catalogue-title">Articles disponibles</h2>
                    <p class="card__sub"><?= count($products) ?> article<?= count($products) === 1 ? '' : 's' ?></p>
                </div>
            </div>
            <div class="card__body stack">
                <?php foreach ($products as $product): ?>
                    <?php
                    $id = (int) $product['id'];
                    $isTicket = $product['type'] === 'billet';
                    $quantity = (string) ($values[$id] ?? '0');
                    ?>
                    <article class="card card--pad">
                        <div class="page-head page-head--compact">
                            <div class="page-head__titles">
                                <span class="badge <?= $isTicket ? 'badge--info' : 'badge--neutral' ?>">
                                    <?= $isTicket ? 'Billet' : 'Service' ?> · <?= e((string) $product['categorie']) ?>
                                </span>
                                <h3 class="card__title"><?= e((string) $product['nom']) ?></h3>
                                <?php if (!empty($product['description'])): ?>
                                    <p class="muted"><?= e((string) $product['description']) ?></p>
                                <?php endif; ?>
                                <?php if ($isTicket): ?>
                                    <p class="muted">
                                        <?= icon('calendar') ?> <?= e((string) $product['evenement_titre']) ?>
                                        · <?= e((string) $product['lieu']) ?>
                                        · <?= max(0, (int) $product['capacite'] - (int) $product['inscrits']) ?> place(s) restante(s)
                                    </p>
                                <?php endif; ?>
                            </div>
                            <div>
                                <strong><?= number_format((int) $product['prix'], 0, ',', ' ') ?> MGA</strong>
                                <div class="form-field">
                                    <label class="form-label" for="quantite-<?= $id ?>">
                                        <?= $isTicket ? 'Billets' : 'Quantité' ?>
                                    </label>
                                    <input class="form-input" type="number" id="quantite-<?= $id ?>"
                                        name="quantites[<?= $id ?>]" min="0" max="<?= $isTicket ? 1 : 99 ?>"
                                        step="1" value="<?= e($quantity) ?>"
                                        aria-describedby="<?= isset($errors['products'][$id]) ? 'erreur-' . $id : '' ?>">
                                    <?php if (isset($errors['products'][$id])): ?>
                                        <p class="form-error" id="erreur-<?= $id ?>" role="alert">
                                            <?= e((string) $errors['products'][$id]) ?>
                                        </p>
                                    <?php endif; ?>
                                    <?php if ($isTicket): ?>
                                        <small class="muted">Un billet maximum par étudiant et par événement.</small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <p class="muted section-gap">
            Aucun frais de paiement supplémentaire n’est ajouté : le total correspond aux tarifs affichés.
        </p>
        <div class="page-head__actions">
            <button class="btn btn--primary" type="submit">
                <?= icon('arrow-right') ?> Vérifier ma commande
            </button>
        </div>
    </form>
<?php endif; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
