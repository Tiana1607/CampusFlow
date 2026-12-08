<?php
$historique = is_array($historique ?? null) ? $historique : [];
$responsables = is_array($responsables ?? null) ? $responsables : [];
$isResponsable = ($user['role'] ?? '') === 'responsable';
$isTrash = $demande['deleted_at'] !== null;
$csrf = (string) ($csrf ?? '');
$statusLabels = [
    'en_attente' => 'En attente',
    'en_cours' => 'En cours',
    'acceptee' => 'Acceptée',
    'refusee' => 'Refusée',
];
$statusBadges = [
    'en_attente' => 'badge--warning',
    'en_cours' => 'badge--info',
    'acceptee' => 'badge--success',
    'refusee' => 'badge--danger',
];
$typeLabels = [
    'attestation' => 'Attestation',
    'certificat' => 'Certificat',
    'changement_groupe' => 'Changement de groupe',
    'autre' => 'Autre',
];
$status = (string) $demande['statut'];
$statusLabel = $statusLabels[$status] ?? ucfirst($status);
$dateLabel = static function (string $value): string {
    $timestamp = strtotime($value);

    return $timestamp === false ? $value : date('d/m/Y à H:i', $timestamp);
};
$pageTitle = (string) $demande['objet'];
$backUrl = $isResponsable && $isTrash
    ? url('/demandes?mode=corbeille')
    : url('/demandes');
$breadcrumbs = [
    ['label' => $isResponsable ? 'Demandes administratives' : 'Mes demandes', 'href' => $backUrl],
    ['label' => 'Détail', 'href' => null],
];
$activeNav = 'demandes';

ob_start();
?>
<div class="page-head">
    <div class="page-head__titles">
        <span class="hero__eyebrow"><?= icon('file') ?> Demande administrative</span>
        <h1 class="hero__title"><?= e($pageTitle) ?></h1>
        <p class="hero__text">
            Soumise le <?= e($dateLabel((string) $demande['created_at'])) ?>
        </p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--ghost" href="<?= e($backUrl) ?>">Retour</a>
        <?php if ($isResponsable && $isTrash): ?>
            <form method="post" action="<?= e(url('/demandes/' . (int) $demande['id'] . '/restaurer')) ?>"
                data-confirm="Restaurer cette demande ?">
                <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                <button class="btn btn--secondary" type="submit"><?= icon('check') ?> Restaurer</button>
            </form>
        <?php elseif ($isResponsable): ?>
            <form method="post" action="<?= e(url('/demandes/' . (int) $demande['id'] . '/supprimer')) ?>"
                data-confirm="Déplacer cette demande dans la corbeille ?">
                <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                <button class="btn btn--danger" type="submit"><?= icon('trash') ?> Supprimer</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php if ($isTrash): ?>
    <div class="flash flash--warning" role="status">
        <span class="flash__icon" aria-hidden="true"><?= icon('trash') ?></span>
        <div class="flash__body">
            <p class="flash__label">Demande dans la corbeille</p>
            <p class="flash__msg">Elle n’apparaît plus dans les demandes actives. Vous pouvez la restaurer.</p>
        </div>
    </div>
<?php endif; ?>

<div class="stack">
    <section class="card card--pad" aria-labelledby="demande-detail-titre">
        <div class="card__head">
            <div>
                <h2 class="card__title" id="demande-detail-titre">Informations de la demande</h2>
                <p class="card__sub">Demande n°<?= (int) $demande['id'] ?></p>
            </div>
            <span class="badge <?= e($statusBadges[$status] ?? 'badge--neutral') ?>">
                <?= e($statusLabel) ?>
            </span>
        </div>

        <dl class="event-detail">
            <div class="event-detail__item">
                <dt>Type</dt>
                <dd><?= e($typeLabels[(string) $demande['type']] ?? (string) $demande['type']) ?></dd>
            </div>
            <div class="event-detail__item">
                <dt>Étudiant</dt>
                <dd><?= e(trim((string) $demande['etudiant_prenom'] . ' ' . (string) $demande['etudiant_nom'])) ?></dd>
            </div>
            <?php if ($isResponsable): ?>
                <div class="event-detail__item">
                    <dt>Adresse e-mail</dt>
                    <dd><?= e((string) $demande['etudiant_email']) ?></dd>
                </div>
            <?php endif; ?>
            <div class="event-detail__item">
                <dt>Responsable affecté</dt>
                <dd>
                    <?php
                    $responsableNom = trim((string) ($demande['responsable_prenom'] ?? '') . ' ' . (string) ($demande['responsable_nom'] ?? ''));
                    ?>
                    <?= $responsableNom !== '' ? e($responsableNom) : 'Non attribuée' ?>
                </dd>
            </div>
            <?php if ($demande['updated_at'] !== null): ?>
                <div class="event-detail__item">
                    <dt>Dernière modification</dt>
                    <dd><?= e($dateLabel((string) $demande['updated_at'])) ?></dd>
                </div>
            <?php endif; ?>
        </dl>

        <div class="stack" style="margin-top: 20px">
            <div>
                <h3 class="card__title">Objet</h3>
                <p><?= e((string) $demande['objet']) ?></p>
            </div>
            <div>
                <h3 class="card__title">Description</h3>
                <p><?= nl2br(e((string) $demande['description'])) ?></p>
            </div>
            <?php if ($status === 'refusee' && trim((string) ($demande['motif'] ?? '')) !== ''): ?>
                <div>
                    <h3 class="card__title">Motif du refus</h3>
                    <p><?= nl2br(e((string) $demande['motif'])) ?></p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <?php if ($isResponsable && !$isTrash): ?>
        <section class="card card--pad" aria-labelledby="affectation-titre">
            <div class="card__head">
                <div>
                    <h2 class="card__title" id="affectation-titre">Prise en charge</h2>
                    <p class="card__sub">Affectez la demande à vous-même ou à un autre responsable.</p>
                </div>
            </div>

            <div class="hero__actions">
                <?php if ((int) ($demande['responsable_id'] ?? 0) !== (int) $user['id']): ?>
                    <form method="post" action="<?= e(url('/demandes/' . (int) $demande['id'] . '/affecter')) ?>">
                        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                        <input type="hidden" name="responsable_id" value="<?= (int) $user['id'] ?>">
                        <button class="btn btn--secondary" type="submit"><?= icon('check') ?> Me l’affecter</button>
                    </form>
                <?php endif; ?>

                <form class="toolbar__group" method="post"
                    action="<?= e(url('/demandes/' . (int) $demande['id'] . '/affecter')) ?>">
                    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                    <label class="sr-only" for="responsable_id">Responsable à affecter</label>
                    <select class="form-select" id="responsable_id" name="responsable_id" required>
                        <option value="">Choisir un responsable</option>
                        <?php foreach ($responsables as $responsable): ?>
                            <option value="<?= (int) $responsable['id'] ?>"
                                <?= (int) ($demande['responsable_id'] ?? 0) === (int) $responsable['id'] ? 'selected' : '' ?>>
                                <?= e((string) $responsable['prenom'] . ' ' . (string) $responsable['nom']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn--primary" type="submit"><?= icon('users') ?> Affecter</button>
                </form>
            </div>
        </section>

        <section class="card card--pad" aria-labelledby="traitement-titre">
            <div class="card__head">
                <div>
                    <h2 class="card__title" id="traitement-titre">Traitement</h2>
                    <p class="card__sub">Chaque changement de statut est ajouté à l’historique et notifié à l’étudiant.</p>
                </div>
            </div>

            <div class="hero__actions">
                <?php if ($status !== 'en_cours'): ?>
                    <form method="post" action="<?= e(url('/demandes/' . (int) $demande['id'] . '/statut')) ?>">
                        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                        <input type="hidden" name="statut" value="en_cours">
                        <button class="btn btn--secondary" type="submit"><?= icon('clock') ?> Passer en cours</button>
                    </form>
                <?php endif; ?>
                <?php if ($status !== 'acceptee'): ?>
                    <form method="post" action="<?= e(url('/demandes/' . (int) $demande['id'] . '/statut')) ?>">
                        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                        <input type="hidden" name="statut" value="acceptee">
                        <button class="btn btn--primary" type="submit"><?= icon('check') ?> Accepter</button>
                    </form>
                <?php endif; ?>
                <?php if ($status !== 'refusee'): ?>
                    <form class="form-field" method="post"
                        action="<?= e(url('/demandes/' . (int) $demande['id'] . '/statut')) ?>">
                        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                        <input type="hidden" name="statut" value="refusee">
                        <label class="sr-only" for="motif">Motif obligatoire du refus</label>
                        <input class="form-input" type="text" id="motif" name="motif"
                            maxlength="1000" required placeholder="Motif obligatoire du refus">
                        <button class="btn btn--danger" type="submit"><?= icon('x') ?> Refuser</button>
                    </form>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <section class="card" aria-labelledby="historique-titre">
        <div class="card__head">
            <div>
                <h2 class="card__title" id="historique-titre">Historique complet</h2>
                <p class="card__sub"><?= count($historique) ?> événement<?= count($historique) === 1 ? '' : 's' ?></p>
            </div>
        </div>
        <?php if ($historique === []): ?>
            <div class="card__body">
                <p class="muted">Aucun événement n’est disponible pour cette demande.</p>
            </div>
        <?php else: ?>
            <div class="card__body">
                <div class="feed">
                    <?php foreach ($historique as $event): ?>
                        <?php
                        $ancien = $event['ancien_statut'] === null
                            ? null
                            : ($statusLabels[(string) $event['ancien_statut']] ?? (string) $event['ancien_statut']);
                        $nouveau = $event['nouveau_statut'] === null
                            ? null
                            : ($statusLabels[(string) $event['nouveau_statut']] ?? (string) $event['nouveau_statut']);
                        $commentaire = trim((string) ($event['commentaire'] ?? ''));
                        $eventTitle = $ancien === null
                            ? 'Demande soumise'
                            : ($ancien !== $nouveau
                                ? 'Statut modifié : ' . $ancien . ' → ' . $nouveau
                                : ($commentaire !== '' ? $commentaire : 'Mise à jour de la demande'));
                        ?>
                        <article class="feed__item">
                            <span class="feed__icon feed__icon--emerald" aria-hidden="true"><?= icon('clock') ?></span>
                            <div class="feed__body">
                                <h3 class="feed__title"><?= e($eventTitle) ?></h3>
                                <p class="feed__meta">
                                    <?= e(trim((string) $event['auteur_prenom'] . ' ' . (string) $event['auteur_nom'])) ?>
                                    <span class="dot" aria-hidden="true"></span>
                                    <?= e($dateLabel((string) $event['created_at'])) ?>
                                </p>
                                <?php if ($ancien === null && $nouveau !== null): ?>
                                    <p class="feed__excerpt">Statut initial : <?= e($nouveau) ?></p>
                                <?php endif; ?>
                                <?php if ($ancien !== null && $ancien !== $nouveau && $commentaire !== ''): ?>
                                    <p class="feed__excerpt"><?= nl2br(e($commentaire)) ?></p>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
