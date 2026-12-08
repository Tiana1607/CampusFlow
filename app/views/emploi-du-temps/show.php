<?php
$cours = is_array($cours ?? null) ? $cours : null;
$canManage = (bool) ($canManage ?? false);
$csrf = (string) ($csrf ?? '');

if ($cours === null) {
    return;
}

$id = (int) $cours['id'];
$timestamp = strtotime((string) $cours['date']);
$pageTitle = (string) $cours['intitule'];
$activeNav = 'emploi-du-temps';
$breadcrumbs = [
    ['label' => 'Emploi du temps', 'href' => url('/emploi-du-temps')],
    ['label' => (string) $cours['intitule'], 'href' => null],
];

ob_start();
?>
<div class="page-head">
    <div class="page-head__titles">
        <span class="hero__eyebrow"><?= icon('clock') ?> Cours</span>
        <h1 class="hero__title"><?= e((string) $cours['intitule']) ?></h1>
        <p class="hero__text">
            <span class="badge badge--info"><?= e((string) $cours['groupe']) ?></span>
            <?php if ($timestamp !== false): ?>
                · <?= e(date_fr($timestamp)) ?>
            <?php endif; ?>
            · <?= e((string) $cours['heure_debut']) ?> – <?= e((string) $cours['heure_fin']) ?>
        </p>
    </div>

    <div class="page-head__actions">
        <?php if ($canManage): ?>
            <a class="btn btn--primary" href="<?= e(url('/cours-modifier?id=' . $id)) ?>">
                <?= icon('edit') ?> Modifier
            </a>
            <form method="post" action="<?= e(url('/cours-supprimer')) ?>"
                data-confirm="Supprimer le cours « <?= e((string) $cours['intitule']) ?> » ?">
                <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="id" value="<?= $id ?>">
                <button class="btn btn--danger-outline" type="submit"><?= icon('trash') ?> Supprimer</button>
            </form>
        <?php endif; ?>
        <a class="btn btn--ghost" href="<?= e(url('/emploi-du-temps')) ?>">Retour</a>
    </div>
</div>

<section class="card card--pad">
    <dl class="event-detail">
        <div class="event-detail__item">
            <dt><?= icon('calendar') ?> Date</dt>
            <dd><?= $timestamp !== false ? e(date_fr($timestamp)) : e((string) $cours['date']) ?></dd>
        </div>

        <div class="event-detail__item">
            <dt><?= icon('clock') ?> Horaire</dt>
            <dd><?= e((string) $cours['heure_debut']) ?> – <?= e((string) $cours['heure_fin']) ?></dd>
        </div>

        <div class="event-detail__item">
            <dt><?= icon('users') ?> Groupe</dt>
            <dd><?= e((string) $cours['groupe']) ?></dd>
        </div>

        <div class="event-detail__item">
            <dt><?= icon('building') ?> Salle</dt>
            <dd>
                <?php if (!empty($cours['salle_nom'])): ?>
                    <a href="<?= e(url('/salle?id=' . (int) $cours['salle_id'])) ?>">
                        <?= e((string) $cours['salle_nom']) ?>
                    </a>
                    <?php if (!empty($cours['salle_batiment'])): ?>
                        <span class="muted">· <?= e((string) $cours['salle_batiment']) ?></span>
                    <?php endif; ?>
                <?php else: ?>
                    <span class="muted">Non précisée</span>
                <?php endif; ?>
            </dd>
        </div>
    </dl>

    <?php if (!empty($cours['infos'])): ?>
        <div class="section-space" aria-hidden="true"></div>
        <p class="card__title">Informations</p>
        <p><?= nl2br(e((string) $cours['infos'])) ?></p>
    <?php endif; ?>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
