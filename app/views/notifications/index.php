<?php
$notifications = is_array($notifications ?? null) ? $notifications : [];
$total = (int) ($total ?? count($notifications));
$page = max(1, (int) ($page ?? 1));
$pages = max(1, (int) ($pages ?? 1));
$unread = (int) ($unread ?? 0);
$csrf = (string) ($csrf ?? '');

$pageTitle = 'Notifications';
$activeNav = 'notifications';
$breadcrumbs = [['label' => 'Notifications', 'href' => null]];

$lienExiste = static function (string $lien): bool {
    foreach (['/annonces', '/evenements', '/demandes', '/salles', '/salle', '/profil'] as $prefix) {
        if ($lien === $prefix || str_starts_with($lien, $prefix . '/') || str_starts_with($lien, $prefix . '?')) {
            return true;
        }
    }

    return false;
};

$iconPour = static function (string $lien): string {
    if (str_starts_with($lien, '/annonces')) {
        return 'megaphone';
    }

    if (str_starts_with($lien, '/evenements')) {
        return 'calendar';
    }

    if (str_starts_with($lien, '/demandes')) {
        return 'file';
    }

    if (str_starts_with($lien, '/salle')) {
        return 'building';
    }

    return 'bell';
};

ob_start();
?>
<div class="page-head">
    <div class="page-head__titles">
        <h1 class="page-title">Notifications</h1>
        <p class="page-head__date">
            <?= $unread > 0
                ? $unread . ' non lue' . ($unread > 1 ? 's' : '')
                : 'Tout est à jour' ?>
        </p>
    </div>

    <div class="page-head__actions">
        <?php if ($unread > 0): ?>
            <form method="post" action="<?= e(url('/notification-tout-lire')) ?>">
                <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                <button class="btn btn--secondary" type="submit">
                    <?= icon('check') ?> Tout marquer comme lu
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php if ($notifications === []): ?>
    <?php partial('empty_state', [
        'icon' => 'bell',
        'title' => 'Aucune notification',
        'text' => 'Les nouvelles activités de votre compte apparaîtront ici.',
    ]); ?>
<?php else: ?>
    <section class="card" aria-labelledby="notifications-titre">
        <div class="card__head">
            <div>
                <h2 class="card__title" id="notifications-titre">Toutes les notifications</h2>
                <p class="card__sub">
                    <?= $total ?> notification
                    <?= $total > 1 ? 's' : '' ?>
                </p>
            </div>
        </div>

        <div class="card__body">
            <div class="feed">
                <?php foreach ($notifications as $notification): ?>
                    <?php
                    $id = (int) $notification['id'];
                    $message = (string) $notification['message'];
                    $lien = (string) ($notification['lien'] ?? '');
                    $lue = (int) $notification['lu'] === 1;
                    $createdAt = strtotime((string) $notification['created_at']);
                    $iso = $createdAt !== false ? date('c', $createdAt) : '';
                    $aUnLien = $lien !== '' && $lienExiste($lien);
                    ?>
                    <article class="feed__item<?= $lue ? '' : ' feed__item--unread' ?>">
                        <span class="feed__icon feed__icon--<?= $lue ? 'emerald' : 'amber' ?>" aria-hidden="true">
                            <?= icon($iconPour($lien)) ?>
                        </span>

                        <div class="feed__body">
                            <h3 class="feed__title">
                                <?= e($message) ?>
                            </h3>

                            <p class="feed__meta">
                                <?php if ($createdAt !== false): ?>
                                    <time datetime="<?= e($iso) ?>">
                                        <?= e(date_fr($createdAt)) ?>
                                    </time>
                                <?php endif; ?>

                                <?php if (!$lue): ?>
                                    <span class="dot" aria-hidden="true"></span>
                                    <span class="badge badge--info">Non lue</span>
                                <?php endif; ?>
                            </p>

                            <div class="feed__actions" style="margin-top: 8px">
                                <?php if ($aUnLien): ?>
                                    <form method="post" action="<?= e(url('/notification-lire')) ?>">
                                        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                                        <input type="hidden" name="id" value="<?= $id ?>">
                                        <input type="hidden" name="suivre" value="1">
                                        <button class="btn btn--soft btn--sm" type="submit">
                                            <?= icon('arrow-right') ?> Ouvrir
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <?php if (!$lue): ?>
                                    <form method="post" action="<?= e(url('/notification-lire')) ?>">
                                        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                                        <input type="hidden" name="id" value="<?= $id ?>">
                                        <button class="btn btn--ghost btn--sm" type="submit">
                                            <?= icon('check') ?> Marquer comme lue
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <?php partial('pagination', [
        'page' => $page,
        'pages' => $pages,
        'baseUrl' => url('/notifications'),
        'label' => 'Pagination des notifications',
    ]); ?>
<?php endif; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';