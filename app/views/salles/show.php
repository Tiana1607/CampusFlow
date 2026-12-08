<?php
$salle = is_array($salle ?? null) ? $salle : null;
$cours = is_array($cours ?? null) ? $cours : [];
$signalements = is_array($signalements ?? null) ? $signalements : [];
$canManage = (bool) ($canManage ?? false);
$csrf = (string) ($csrf ?? '');

if ($salle === null) {
    return;
}

$statutLabels = [
    'disponible' => 'Disponible',
    'indisponible' => 'Indisponible',
    'maintenance' => 'Maintenance',
];

$statutBadges = [
    'disponible' => 'badge--success',
    'indisponible' => 'badge--danger',
    'maintenance' => 'badge--warning',
];

$statut = (string) $salle['statut'];
$badge = $statutBadges[$statut] ?? 'badge--neutral';
$label = $statutLabels[$statut] ?? ucfirst($statut);

$prioriteLabels = [
    'basse' => 'Basse',
    'normale' => 'Normale',
    'haute' => 'Haute',
    'urgente' => 'Urgente',
];

$prioriteBadges = [
    'basse' => 'badge--neutral',
    'normale' => 'badge--info',
    'haute' => 'badge--warning',
    'urgente' => 'badge--danger',
];

$signalStatutLabels = [
    'nouveau' => 'Nouveau',
    'en_cours' => 'En cours',
    'resolu' => 'Résolu',
    'rejete' => 'Rejeté',
];

$pageTitle = 'Salle ' . (string) $salle['nom'];
$activeNav = 'salles';
$breadcrumbs = [
    ['label' => 'Salles', 'href' => url('/salles')],
    ['label' => (string) $salle['nom'], 'href' => null],
];

ob_start();
?>
<div class="page-head">
    <div class="page-head__titles">
        <span class="hero__eyebrow">
            <?= icon('building') ?> CampusFlow
        </span>
        <h1 class="hero__title">
            <?= e((string) $salle['nom']) ?>
        </h1>
        <p class="hero__text">
            <span class="badge <?= e($badge) ?>">
                <?= e($label) ?>
            </span>
            <?= e((string) $salle['batiment']) ?> ·
            <?= (int) $salle['capacite'] ?> places
        </p>
    </div>

    <div class="page-head__actions">
        <?php if ($canManage): ?>
            <a class="btn btn--primary" href="<?= e(url('/salle-modifier?id=' . (int) $salle['id'])) ?>">
                <?= icon('edit') ?> Modifier
            </a>

            <form method="post" action="<?= e(url('/salle-supprimer')) ?>"
                data-confirm="Supprimer la salle <?= e((string) $salle['nom']) ?> ?">
                <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="id" value="<?= (int) $salle['id'] ?>">
                <button class="btn btn--danger-outline" type="submit">
                    <?= icon('trash') ?> Supprimer
                </button>
            </form>
        <?php endif; ?>

        <a class="btn btn--secondary" href="<?= e(url('/salles')) ?>">Retour à la liste</a>
    </div>
</div>

<section class="grid grid--main">
    <div class="stack">
        <section class="card card--pad">
            <h2 class="card__title">Informations</h2>
            <div class="account-list">
                <p><span class="muted">Nom :</span> <strong>
                        <?= e((string) $salle['nom']) ?>
                    </strong></p>
                <p><span class="muted">Bâtiment :</span> <strong>
                        <?= e((string) $salle['batiment']) ?>
                    </strong></p>
                <p><span class="muted">Capacité :</span> <strong>
                        <?= (int) $salle['capacite'] ?> places
                    </strong></p>
                <p><span class="muted">Statut :</span> <span class="badge <?= e($badge) ?>">
                        <?= e($label) ?>
                    </span></p>
                <?php if (!empty($salle['created_at'])): ?>
                    <p><span class="muted">Créée le :</span>
                        <?= e(date_fr(strtotime((string) $salle['created_at']))) ?>
                    </p>
                <?php endif; ?>
            </div>
        </section>

        <section class="card">
            <div class="card__head">
                <h2 class="card__title">Cours prévus</h2>
                <p class="card__sub">
                    <?= count($cours) ?> cours à venir
                </p>
            </div>

            <div class="card__body">
                <?php if ($cours === []): ?>
                    <p class="muted">Aucun cours prévu dans cette salle.</p>
                <?php else: ?>
                    <div class="table-wrap" role="region" aria-label="Cours prévus dans cette salle" tabindex="0">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Horaire</th>
                                    <th>Intitulé</th>
                                    <th>Groupe</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cours as $coursItem): ?>
                                    <tr>
                                        <td data-label="Date">
                                            <?= e(date_fr(strtotime((string) $coursItem['date']))) ?>
                                        </td>
                                        <td data-label="Horaire">
                                            <?= e((string) $coursItem['heure_debut']) ?> –
                                            <?= e((string) $coursItem['heure_fin']) ?>
                                        </td>
                                        <td data-label="Intitulé">
                                            <?= e((string) $coursItem['intitule']) ?>
                                        </td>
                                        <td data-label="Groupe">
                                            <?= e((string) $coursItem['groupe']) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <aside class="stack">
        <section class="card">
            <div class="card__head">
                <h2 class="card__title">Signalements liés</h2>
                <p class="card__sub">
                    <?= count($signalements) ?> signalement
                    <?= count($signalements) > 1 ? 's' : '' ?>
                </p>
            </div>

            <div class="card__body">
                <?php if ($signalements === []): ?>
                    <p class="muted">Aucun signalement pour cette salle.</p>
                <?php else: ?>
                    <ul class="stack--sm">
                        <?php foreach ($signalements as $signalement): ?>
                            <li>
                                <p><strong>
                                        <?= e((string) $signalement['titre']) ?>
                                    </strong></p>
                                <p>
                                    <span class="badge <?= e($prioriteBadges[$signalement['priorite']] ?? 'badge--neutral') ?>">
                                        <?= e($prioriteLabels[$signalement['priorite']] ?? ucfirst((string) $signalement['priorite'])) ?>
                                    </span>
                                    <span class="badge badge--neutral">
                                        <?= e($signalStatutLabels[$signalement['statut']] ?? ucfirst((string) $signalement['statut'])) ?>
                                    </span>
                                </p>
                                <p class="muted">
                                    Par
                                    <?= e((string) $signalement['prenom'] . ' ' . (string) $signalement['nom']) ?>
                                    ·
                                    <?= e(date_fr(strtotime((string) $signalement['created_at']))) ?>
                                </p>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </section>
    </aside>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';