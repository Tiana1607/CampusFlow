<?php
$nomComplet = trim((string) $user['prenom'] . ' ' . (string) $user['nom']);
$flashes = is_array($flashes ?? null) ? $flashes : [];
$csrf = (string) ($csrf ?? '');
$stats = is_array($stats ?? null) ? $stats : [];
$cours = is_array($cours ?? null) ? $cours : [];
$annonces = is_array($annonces ?? null) ? $annonces : [];
$evenements = is_array($evenements ?? null) ? $evenements : [];
$peutGererPlanning = (bool) ($peutGererPlanning ?? false);
$pageTitle = 'Espace responsable';
$activeNav = 'dashboard';
$breadcrumbs = [['label' => 'Tableau de bord', 'href' => null]];
$moisCourts = [
    1 => 'janv.', 2 => 'févr.', 3 => 'mars', 4 => 'avr.', 5 => 'mai', 6 => 'juin',
    7 => 'juil.', 8 => 'août', 9 => 'sept.', 10 => 'oct.', 11 => 'nov.', 12 => 'déc.',
];

ob_start();
?>
<div class="page-head">
    <div class="page-head__titles">
        <span class="hero__eyebrow"><?= icon('clipboard') ?> CampusFlow</span>
        <h1 class="hero__title">Bonjour <?= e($nomComplet) ?></h1>
        <p class="hero__text">Pilotez vos annonces, événements et emplois du temps.</p>
    </div>

    <div class="page-head__actions">
        <a class="btn btn--primary" href="<?= e(url('/gestion-annonces/nouvelle')) ?>">
            <?= icon('plus') ?> Nouvelle annonce
        </a>
        <a class="btn btn--ghost" href="<?= e(url('/emploi-du-temps')) ?>">
            <?= icon('clock') ?> Emploi du temps
        </a>
    </div>
</div>

<section class="stats">
    <?php foreach ($stats as $stat): ?>
        <article class="stat stat--<?= e((string) ($stat['tone'] ?? 'sun')) ?>">
            <div class="stat__top">
                <span class="stat__icon"><?= icon((string) ($stat['icon'] ?? 'chart')) ?></span>
            </div>
            <p class="stat__value"><?= (int) ($stat['value'] ?? 0) ?></p>
            <p class="stat__label"><?= e((string) ($stat['label'] ?? '')) ?></p>
            <?php if (!empty($stat['hint'])): ?>
                <p class="muted" style="margin-top: 4px; font-size: 11px"><?= e((string) $stat['hint']) ?></p>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</section>

<div style="height: 18px"></div>

<div class="grid grid--main">
    <div class="stack">
        <section class="card">
            <div class="card__head">
                <div>
                    <p class="card__title">Prochains cours</p>
                    <p class="card__sub">Les cours programmés sur la plateforme</p>
                </div>
                <a class="card__link" href="<?= e(url('/emploi-du-temps')) ?>">Gérer <?= icon('arrow-right') ?></a>
            </div>
            <div class="card__body">
                <?php if ($cours === []): ?>
                    <?php partial('empty_state', [
                        'icon' => 'clock',
                        'title' => 'Aucun cours à venir',
                        'text' => 'Les cours planifiés apparaîtront ici.',
                        'action' => $peutGererPlanning
                            ? ['label' => 'Créer un cours', 'href' => url('/cours-creer'), 'icon' => 'plus']
                            : null,
                    ]); ?>
                <?php else: ?>
                    <div class="schedule">
                        <?php foreach ($cours as $item): ?>
                            <?php $timestamp = strtotime((string) $item['date']); ?>
                            <div class="schedule__row">
                                <span class="schedule__time"><?= e((string) $item['heure_debut']) ?></span>
                                <span class="schedule__bar schedule__bar--cyan"></span>
                                <div class="schedule__body">
                                    <a class="schedule__title" href="<?= e(url('/cours?id=' . (int) $item['id'])) ?>">
                                        <?= e((string) $item['intitule']) ?>
                                    </a>
                                    <p class="schedule__room">
                                        <?= $timestamp !== false ? e(date_fr($timestamp)) : e((string) $item['date']) ?>
                                        · <?= e((string) $item['groupe']) ?>
                                        <?php if (!empty($item['salle_nom'])): ?>
                                            · <?= e((string) $item['salle_nom']) ?>
                                        <?php endif; ?>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="card">
            <div class="card__head">
                <div>
                    <p class="card__title">Annonces récentes</p>
                    <p class="card__sub">Vos publications</p>
                </div>
                <a class="card__link" href="<?= e(url('/gestion-annonces')) ?>">Gérer <?= icon('arrow-right') ?></a>
            </div>
            <div class="card__body">
                <?php if ($annonces === []): ?>
                    <?php partial('empty_state', [
                        'icon' => 'megaphone',
                        'title' => 'Aucune annonce',
                        'text' => 'Créez une annonce pour informer les étudiants.',
                        'action' => ['label' => 'Nouvelle annonce', 'href' => url('/gestion-annonces/nouvelle'), 'icon' => 'plus'],
                    ]); ?>
                <?php else: ?>
                    <div class="feed">
                        <?php foreach ($annonces as $annonce): ?>
                            <?php $publie = !empty($annonce['published_at']) ? strtotime((string) $annonce['published_at']) : false; ?>
                            <div class="feed__item">
                                <span class="feed__icon feed__icon--cyan"><?= icon('megaphone') ?></span>
                                <div class="feed__body">
                                    <a class="feed__title" href="<?= e(url('/annonces/' . (int) $annonce['id'])) ?>">
                                        <?= e((string) $annonce['titre']) ?>
                                    </a>
                                    <p class="feed__meta">
                                        <?php if ($publie !== false): ?>
                                            <span><?= e(date_fr($publie)) ?></span>
                                            <span class="dot"></span>
                                        <?php endif; ?>
                                        <span><?= e(excerpt((string) $annonce['contenu'], 90)) ?></span>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <div class="stack">
        <section class="card">
            <div class="card__head">
                <div>
                    <p class="card__title">Événements à venir</p>
                    <p class="card__sub">Le calendrier du campus</p>
                </div>
                <a class="card__link" href="<?= e(url('/evenements')) ?>">Agenda <?= icon('arrow-right') ?></a>
            </div>
            <div class="card__body">
                <?php if ($evenements === []): ?>
                    <?php partial('empty_state', [
                        'icon' => 'calendar',
                        'title' => 'Aucun événement',
                        'text' => 'Les prochains événements apparaîtront ici.',
                    ]); ?>
                <?php else: ?>
                    <?php foreach ($evenements as $evenement): ?>
                        <?php $debut = strtotime((string) $evenement['date_debut']); ?>
                        <div class="event">
                            <span class="event__date event__date--cyan">
                                <?php if ($debut !== false): ?>
                                    <span class="event__day"><?= e(date('j', $debut)) ?></span>
                                    <span class="event__month"><?= e($moisCourts[(int) date('n', $debut)] ?? '') ?></span>
                                <?php else: ?>
                                    <span class="event__day">—</span>
                                <?php endif; ?>
                            </span>
                            <div class="event__body">
                                <a class="event__title" href="<?= e(url('/evenements/' . (int) $evenement['id'])) ?>">
                                    <?= e((string) $evenement['titre']) ?>
                                </a>
                                <p class="event__meta">
                                    <?php if ($debut !== false): ?>
                                        <span><?= icon('calendar') ?> <?= e(date_fr($debut)) ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($evenement['lieu'])): ?>
                                        <span class="dot"></span>
                                        <span><?= icon('map-pin') ?> <?= e((string) $evenement['lieu']) ?></span>
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>

        <section class="card card--pad">
            <p class="card__title">Raccourcis</p>
            <div class="hero__actions" style="margin-top: 14px">
                <?php if ($peutGererPlanning): ?>
                    <a class="btn btn--soft btn--sm" href="<?= e(url('/cours-creer')) ?>">
                        <?= icon('plus') ?> Nouveau cours
                    </a>
                    <a class="btn btn--soft btn--sm" href="<?= e(url('/emploi-du-temps?corbeille=1')) ?>">
                        <?= icon('trash') ?> Corbeille cours
                    </a>
                <?php endif; ?>
                <a class="btn btn--soft btn--sm" href="<?= e(url('/gestion-annonces')) ?>">
                    <?= icon('megaphone') ?> Annonces
                </a>
                <a class="btn btn--soft btn--sm" href="<?= e(url('/salles')) ?>">
                    <?= icon('building') ?> Salles
                </a>
                <a class="btn btn--soft btn--sm" href="<?= e(url('/notifications')) ?>">
                    <?= icon('bell') ?> Notifications
                </a>
            </div>
        </section>
    </div>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
