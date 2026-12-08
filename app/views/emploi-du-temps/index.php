<?php
$cours = is_array($cours ?? null) ? $cours : [];
$filters = is_array($filters ?? null) ? $filters : [];
$groupes = is_array($groupes ?? null) ? $groupes : [];
$salles = is_array($salles ?? null) ? $salles : [];
$canManage = (bool) ($canManage ?? false);
$mode = (string) ($mode ?? 'gestion');
$total = (int) ($total ?? 0);
$page = max(1, (int) ($page ?? 1));
$pages = max(1, (int) ($pages ?? 1));
$csrf = (string) ($csrf ?? '');

$filters = array_merge([
    'q' => '',
    'groupe' => '',
    'salle_id' => 0,
    'date' => '',
    'semaine' => '',
    'corbeille' => false,
    'page' => 1,
], $filters);

$corbeille = !empty($filters['corbeille']);
$hasFilters = $filters['q'] !== '' || $filters['groupe'] !== ''
    || (int) $filters['salle_id'] > 0 || $filters['date'] !== '' || $filters['semaine'] !== '';
$pageTitle = 'Emploi du temps';
$activeNav = 'emploi-du-temps';
$breadcrumbs = [['label' => 'Emploi du temps', 'href' => null]];

ob_start();
?>
<div class="page-head">
    <div class="page-head__titles">
        <span class="hero__eyebrow"><?= icon('clock') ?> CampusFlow</span>
        <h1 class="hero__title">Emploi du temps</h1>
        <p class="hero__text">
            <?php if ($mode === 'etudiant'): ?>
                <?= $total ?> cours pour le groupe <strong><?= e((string) $filters['groupe']) ?></strong>.
            <?php else: ?>
                <?= $total ?> cours <?= $corbeille ? 'dans la corbeille' : 'au total' ?>.
            <?php endif; ?>
        </p>
    </div>

    <div class="page-head__actions">
        <?php if ($canManage): ?>
            <?php if ($corbeille): ?>
                <a class="btn btn--secondary" href="<?= e(url('/emploi-du-temps')) ?>">
                    <?= icon('clock') ?> Emploi du temps
                </a>
            <?php else: ?>
                <a class="btn btn--primary" href="<?= e(url('/cours-creer')) ?>">
                    <?= icon('plus') ?> Nouveau cours
                </a>
                <a class="btn btn--ghost" href="<?= e(url('/emploi-du-temps?corbeille=1')) ?>">
                    <?= icon('trash') ?> Corbeille
                </a>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php if ($mode === 'etudiant'): ?>
    <form class="toolbar" method="get" action="<?= e(url('/emploi-du-temps')) ?>">
        <div class="toolbar__group">
            <label class="form-label" for="semaine">Semaine du</label>
            <input class="form-input" type="date" id="semaine" name="semaine"
                value="<?= e((string) $filters['semaine']) ?>">
            <button class="btn btn--secondary btn--sm" type="submit">
                <?= icon('filter') ?> Filtrer
            </button>
            <?php if ($filters['semaine'] !== ''): ?>
                <a class="btn btn--ghost btn--sm" href="<?= e(url('/emploi-du-temps')) ?>">Réinitialiser</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="section-space" aria-hidden="true"></div>
<?php else: ?>
    <form class="toolbar" method="get" action="<?= e(url('/emploi-du-temps')) ?>">
        <input class="form-input toolbar__search" type="search" name="q"
            value="<?= e((string) $filters['q']) ?>" placeholder="Rechercher un cours, un groupe, une salle…"
            aria-label="Rechercher un cours">

        <div class="toolbar__group">
            <select class="form-select" name="groupe" aria-label="Filtrer par groupe">
                <option value="">Tous les groupes</option>
                <?php foreach ($groupes as $groupe): ?>
                    <option value="<?= e((string) $groupe) ?>" <?= $filters['groupe'] === (string) $groupe ? 'selected' : '' ?>>
                        <?= e((string) $groupe) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select class="form-select" name="salle_id" aria-label="Filtrer par salle">
                <option value="0">Toutes les salles</option>
                <?php foreach ($salles as $salle): ?>
                    <option value="<?= (int) $salle['id'] ?>" <?= (int) $filters['salle_id'] === (int) $salle['id'] ? 'selected' : '' ?>>
                        <?= e((string) $salle['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <input class="form-input" type="date" name="date" value="<?= e((string) $filters['date']) ?>"
                aria-label="Filtrer par date">

            <input class="form-input" type="date" name="semaine" value="<?= e((string) $filters['semaine']) ?>"
                aria-label="Filtrer par semaine">

            <?php if ($corbeille): ?>
                <input type="hidden" name="corbeille" value="1">
            <?php endif; ?>

            <button class="btn btn--secondary btn--sm" type="submit">
                <?= icon('filter') ?> Filtrer
            </button>
            <a class="btn btn--ghost btn--sm" href="<?= e(url('/emploi-du-temps')) ?>">Réinitialiser</a>
        </div>
    </form>

    <div class="section-space" aria-hidden="true"></div>
<?php endif; ?>

<?php if ($cours === []): ?>
    <?php partial('empty_state', [
        'icon' => 'clock',
        'title' => $hasFilters ? 'Aucun cours ne correspond' : ($mode === 'etudiant' ? 'Aucun cours planifié' : 'Aucun cours'),
        'text' => $mode === 'etudiant'
            ? 'Aucun cours n’est programmé pour votre groupe sur cette période.'
            : ($hasFilters ? 'Modifiez votre recherche ou réinitialisez les filtres.' : 'Les cours planifiés apparaîtront ici.'),
        'action' => $canManage && !$corbeille && !$hasFilters
            ? ['label' => 'Créer un cours', 'href' => url('/cours-creer'), 'icon' => 'plus']
            : null,
    ]); ?>
<?php else: ?>
    <section class="card" aria-labelledby="cours-list-title">
        <div class="card__head">
            <div>
                <h2 class="card__title" id="cours-list-title"><?= $corbeille ? 'Cours supprimés' : 'Cours planifiés' ?></h2>
                <p class="card__sub"><?= $total ?> cours<?= $total > 1 ? 's' : '' ?></p>
            </div>
        </div>
        <div class="card__body">
          <div class="table-wrap" role="region" aria-label="Liste des cours" tabindex="0">
            <table class="table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Horaire</th>
                        <th>Cours</th>
                        <th>Groupe</th>
                        <th>Salle</th>
                        <th class="table__actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cours as $item): ?>
                        <?php
                        $id = (int) $item['id'];
                        $deleted = !empty($item['deleted_at']);
                        $timestamp = strtotime((string) $item['date']);
                        ?>
                        <tr>
                            <td data-label="Date">
                                <span class="table__title">
                                    <?= $timestamp !== false ? e(date_fr($timestamp)) : e((string) $item['date']) ?>
                                </span>
                            </td>
                            <td data-label="Horaire">
                                <?= e((string) $item['heure_debut']) ?> – <?= e((string) $item['heure_fin']) ?>
                            </td>
                            <td data-label="Cours">
                                <span class="table__title"><?= e((string) $item['intitule']) ?></span>
                                <?php if (!empty($item['infos'])): ?>
                                    <span class="table__sub"><?= e(excerpt((string) $item['infos'], 70)) ?></span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Groupe">
                                <span class="badge badge--info"><?= e((string) $item['groupe']) ?></span>
                            </td>
                            <td data-label="Salle">
                                <?php if (!empty($item['salle_nom'])): ?>
                                    <?= e((string) $item['salle_nom']) ?>
                                    <?php if (!empty($item['salle_batiment'])): ?>
                                        <span class="table__sub"><?= e((string) $item['salle_batiment']) ?></span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="table__actions" data-label="Actions">
                                <a class="btn btn--ghost btn--sm btn--icon" href="<?= e(url('/cours?id=' . $id)) ?>"
                                    aria-label="Voir le cours <?= e((string) $item['intitule']) ?>">
                                    <?= icon('eye') ?>
                                </a>

                                <?php if ($canManage && !$deleted): ?>
                                    <a class="btn btn--ghost btn--sm btn--icon"
                                        href="<?= e(url('/cours-modifier?id=' . $id)) ?>"
                                        aria-label="Modifier le cours <?= e((string) $item['intitule']) ?>">
                                        <?= icon('edit') ?>
                                    </a>
                                    <form method="post" action="<?= e(url('/cours-supprimer')) ?>"
                                        data-confirm="Supprimer le cours « <?= e((string) $item['intitule']) ?> » ?">
                                        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                                        <input type="hidden" name="id" value="<?= $id ?>">
                                        <button class="btn btn--danger-outline btn--sm btn--icon" type="submit"
                                            aria-label="Supprimer le cours <?= e((string) $item['intitule']) ?>">
                                            <?= icon('trash') ?>
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <?php if ($canManage && $deleted): ?>
                                    <form method="post" action="<?= e(url('/cours-restaurer')) ?>"
                                        data-confirm="Restaurer le cours « <?= e((string) $item['intitule']) ?> » ?">
                                        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                                        <input type="hidden" name="id" value="<?= $id ?>">
                                        <button class="btn btn--ghost btn--sm btn--icon" type="submit"
                                            aria-label="Restaurer le cours <?= e((string) $item['intitule']) ?>">
                                            <?= icon('check') ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
          </div>
        </div>
    </section>

    <?php if ($mode === 'gestion'): ?>
        <?php partial('pagination', [
            'page' => $page,
            'pages' => $pages,
            'baseUrl' => url('/emploi-du-temps'),
            'query' => array_filter([
                'q' => (string) $filters['q'],
                'groupe' => (string) $filters['groupe'],
                'salle_id' => (int) $filters['salle_id'] > 0 ? (string) (int) $filters['salle_id'] : '',
                'date' => (string) $filters['date'],
                'semaine' => (string) $filters['semaine'],
                'corbeille' => $corbeille ? '1' : '',
            ], static fn($value) => $value !== ''),
            'label' => 'Pagination de l’emploi du temps',
        ]); ?>
    <?php endif; ?>
<?php endif; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
