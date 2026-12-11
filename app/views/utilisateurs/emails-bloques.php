<?php

$emails = is_array($emails ?? null) ? $emails : [];
$csrf = (string) ($csrf ?? '');
$flashes = is_array($flashes ?? null) ? $flashes : [];

$pageTitle = 'E-mails bloqués';
$activeNav = 'emails-bloques';
$breadcrumbs = [['label' => 'E-mails bloqués', 'href' => null]];

ob_start();
?>
<div class="page-head">
    <div class="page-head__titles">
        <span class="hero__eyebrow"><?= icon('shield') ?> Administration</span>
        <h1 class="hero__title">E-mails bloqués</h1>
        <p class="hero__text">
            Une adresse bloquée ne peut plus s’inscrire, confirmer son adresse, changer d’e-mail
            ni se connecter. Les comptes existants associés sont désactivés.
        </p>
    </div>
</div>

<section class="card card--pad">
    <h2 class="card__title">Bloquer une adresse</h2>

    <form class="profile-form" method="post" action="<?= e(url('/email-bloquer')) ?>" data-once>
        <input type="hidden" name="_token" value="<?= e($csrf) ?>">

        <div class="form-grid">
            <div class="form-field">
                <label class="form-label" for="block-email">Adresse e-mail</label>
                <input class="form-input" type="email" id="block-email" name="email"
                    autocomplete="off" required placeholder="personne@exemple.fr">
            </div>

            <div class="form-field">
                <label class="form-label" for="block-motif">Motif (facultatif)</label>
                <input class="form-input" type="text" id="block-motif" name="motif"
                    maxlength="500" placeholder="Ex. inscription frauduleuse">
            </div>
        </div>

        <div class="profile-form__actions">
            <button class="btn btn--danger-outline" type="submit" data-loading="Blocage...">
                <?= icon('x') ?> Bloquer cette adresse
            </button>
        </div>
    </form>
</section>

<section class="card">
    <div class="card__head">
        <div>
            <h2 class="card__title">Adresses bloquées</h2>
            <p class="card__sub"><?= count($emails) ?> adresse<?= count($emails) > 1 ? 's' : '' ?></p>
        </div>
    </div>

    <div class="card__body">
        <?php if ($emails === []): ?>
            <p class="muted">Aucune adresse bloquée pour le moment.</p>
        <?php else: ?>
            <div class="table-wrap" role="region" aria-label="Adresses e-mail bloquées" tabindex="0">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Adresse</th>
                            <th scope="col">Motif</th>
                            <th scope="col">Bloquée par</th>
                            <th scope="col">Date</th>
                            <th scope="col"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($emails as $email): ?>
                            <?php
                            $bloqueLe = strtotime((string) $email['created_at']);
                            $auteur = trim(
                                (string) ($email['auteur_prenom'] ?? '') . ' ' . (string) ($email['auteur_nom'] ?? '')
                            );
                            ?>
                            <tr>
                                <td>
                                    <span class="table__title"><?= e((string) $email['email']) ?></span>
                                </td>
                                <td><?= e((string) ($email['motif'] ?? '—')) ?></td>
                                <td><?= e($auteur !== '' ? $auteur : '—') ?></td>
                                <td>
                                    <?= $bloqueLe !== false ? e(date_fr($bloqueLe)) : '—' ?>
                                </td>
                                <td>
                                    <form method="post" action="<?= e(url('/email-debloquer')) ?>"
                                        data-confirm="Débloquer <?= e((string) $email['email']) ?> ?">
                                        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                                        <input type="hidden" name="email" value="<?= e((string) $email['email']) ?>">
                                        <button class="btn btn--ghost btn--sm" type="submit">
                                            <?= icon('check') ?> Débloquer
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
