<?php
$users = is_array($users ?? null) ? $users : [];
$csrf = (string) ($csrf ?? '');

$roleLabels = [
    'etudiant' => 'Étudiant',
    'responsable' => 'Responsable',
    'admin' => 'Administrateur',
];

$pageTitle = 'Corbeille des utilisateurs';
$activeNav = 'utilisateurs';
$breadcrumbs = [
    ['label' => 'Utilisateurs', 'href' => url('/utilisateurs')],
    ['label' => 'Corbeille', 'href' => null],
];

ob_start();
?>
<div class="page-head">
    <div class="page-head__titles">
        <span class="hero__eyebrow">
            <?= icon('trash') ?> Administration
        </span>
        <h1 class="hero__title">Corbeille</h1>
        <p class="hero__text">
            <?= count($users) ?> compte
            <?= count($users) > 1 ? 's' : '' ?> supprimé
            <?= count($users) > 1 ? 's' : '' ?>.
        </p>
    </div>

    <div class="page-head__actions">
        <a class="btn btn--secondary" href="<?= e(url('/utilisateurs')) ?>">
            <?= icon('users') ?> Retour aux utilisateurs
        </a>
    </div>
</div>

<?php if ($users === []): ?>
    <?php partial('empty_state', [
        'icon' => 'inbox',
        'title' => 'La corbeille est vide',
        'text' => 'Les comptes supprimés apparaîtront ici.',
        'action' => ['label' => 'Retour aux utilisateurs', 'href' => url('/utilisateurs'), 'icon' => 'users'],
    ]); ?>
<?php else: ?>
    <section class="card" aria-labelledby="users-trash-title">
        <div class="card__head">
            <div>
                <h2 class="card__title" id="users-trash-title">Comptes supprimés</h2>
                <p class="card__sub"><?= count($users) ?> compte<?= count($users) > 1 ? 's' : '' ?></p>
            </div>
        </div>
        <div class="card__body">
          <div class="table-wrap" role="region" aria-label="Corbeille des utilisateurs" tabindex="0">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>E-mail</th>
                        <th>Rôle</th>
                        <th>Supprimé le</th>
                        <th class="table__actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $account): ?>
                        <?php
                        $nomComplet = trim((string) $account['prenom'] . ' ' . (string) $account['nom']);
                        $supprimeLe = strtotime((string) $account['deleted_at']);
                        ?>
                        <tr>
                            <td data-label="Nom"><span class="table__title">
                                    <?= e($nomComplet) ?>
                                </span></td>
                            <td data-label="E-mail">
                                <?= e((string) $account['email']) ?>
                            </td>
                            <td data-label="Rôle">
                                <?= e($roleLabels[$account['role']] ?? ucfirst((string) $account['role'])) ?>
                            </td>
                            <td data-label="Supprimé le">
                                <?= $supprimeLe !== false ? e(date_fr($supprimeLe)) : '—' ?>
                            </td>
                            <td class="table__actions" data-label="Actions">
                                <form method="post" action="<?= e(url('/utilisateur-restaurer')) ?>"
                                    data-confirm="Restaurer le compte de <?= e($nomComplet) ?> ?">
                                    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $account['id'] ?>">
                                    <button class="btn btn--secondary btn--sm" type="submit">
                                        <?= icon('check') ?> Restaurer
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
          </div>
        </div>
    </section>
<?php endif; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';