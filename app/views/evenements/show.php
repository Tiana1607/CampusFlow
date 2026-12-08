<?php
/**
 * Détail d'un événement visible.
 *
 * Variables fournies par EvenementController :
 * - $user, $evenement, $participants
 */
$evenement = isset($evenement) && is_array($evenement) ? $evenement : [];
$participants = isset($participants) && is_array($participants) ? $participants : [];
$titre = (string) ($evenement['titre'] ?? '');
$lieu = (string) ($evenement['lieu'] ?? '');
$debutTexte = (string) ($evenement['date_debut'] ?? '');
$finTexte = (string) ($evenement['date_fin'] ?? '');
$debut = $debutTexte !== '' ? strtotime($debutTexte) : false;
$fin = $finTexte !== '' ? strtotime($finTexte) : false;
$capacite = max(0, (int) ($evenement['capacite'] ?? 0));
$inscrits = max(0, (int) ($evenement['inscrits'] ?? 0));
$placesRestantes = max(0, (int) ($evenement['places_restantes'] ?? $capacite - $inscrits));
$canManage = (bool) ($canManage ?? false);
$csrf = is_string($csrf ?? null) ? $csrf : '';
$pageTitle = $titre !== '' ? $titre : 'Détail de l’événement';
$activeNav = 'evenements';
$breadcrumbs = [
    ['label' => 'Tableau de bord', 'href' => url(($user['role'] ?? '') === 'responsable' ? '/espace-responsable' : '/espace-etudiant')],
    ['label' => 'Événements', 'href' => url('/evenements')],
    ['label' => $pageTitle],
];

ob_start();
?>
<div class="page-head">
  <div class="page-head__titles">
    <h1 class="page-title"><?= e($titre) ?></h1>
    <p class="page-subtitle">Détail de l’événement</p>
  </div>
  <div class="page-head__actions">
    <a class="btn btn--secondary" href="<?= e(url('/evenements')) ?>">
      <?= icon('chevron-left') ?> Retour aux événements
    </a>
    <?php if ($canManage): ?>
      <a class="btn btn--secondary" href="<?= e(url('/evenements/' . (int) ($evenement['id'] ?? 0) . '/modifier')) ?>">
        <?= icon('edit') ?> Modifier
      </a>
      <button class="btn btn--danger" type="button" data-modal-open>
        <?= icon('x') ?> Annuler l’événement
      </button>
    <?php endif; ?>
  </div>
</div>

<article class="card" aria-labelledby="evenement-titre">
  <div class="card__head">
    <div>
      <h2 class="card__title" id="evenement-titre"><?= e($titre) ?></h2>
      <?php if (!empty($evenement['description'])): ?>
        <p class="card__sub"><?= e((string) $evenement['description']) ?></p>
      <?php endif; ?>
    </div>
  </div>
  <div class="card__body">
    <dl class="event-detail">
      <div class="event-detail__item">
        <dt><?= icon('calendar') ?> Date et horaires</dt>
        <dd>
          <?php if ($debut !== false && $fin !== false): ?>
            <?php if (date('Y-m-d', $debut) === date('Y-m-d', $fin)): ?>
              <time datetime="<?= e(date('c', $debut)) ?>"><?= e(date_fr($debut)) ?></time>,
              <?= e(date('H:i', $debut)) ?>–<?= e(date('H:i', $fin)) ?>
            <?php else: ?>
              <time datetime="<?= e(date('c', $debut)) ?>"><?= e(date_fr($debut)) ?></time> à <?= e(date('H:i', $debut)) ?>
              – <time datetime="<?= e(date('c', $fin)) ?>"><?= e(date_fr($fin)) ?></time> à <?= e(date('H:i', $fin)) ?>
            <?php endif; ?>
          <?php else: ?>
            Date non renseignée
          <?php endif; ?>
        </dd>
      </div>
      <div class="event-detail__item">
        <dt><?= icon('map-pin') ?> Lieu</dt>
        <dd><?= e($lieu !== '' ? $lieu : 'Non renseigné') ?></dd>
      </div>
      <div class="event-detail__item">
        <dt><?= icon('users') ?> Capacité</dt>
        <dd><?= $capacite ?> place<?= $capacite > 1 ? 's' : '' ?></dd>
      </div>
      <div class="event-detail__item">
        <dt><?= icon('check') ?> Places restantes</dt>
        <dd><?= $placesRestantes ?> place<?= $placesRestantes > 1 ? 's' : '' ?></dd>
      </div>
    </dl>
  </div>
</article>

<?php if (($user['role'] ?? '') === 'responsable'): ?>
  <section class="card" aria-labelledby="participants-titre">
    <div class="card__head">
      <div>
        <h2 class="card__title" id="participants-titre">Participants</h2>
        <p class="card__sub"><?= $inscrits ?> inscrit<?= $inscrits > 1 ? 's' : '' ?></p>
      </div>
    </div>
    <div class="card__body">
      <?php if ($participants === []): ?>
        <p>Aucun participant inscrit pour le moment.</p>
      <?php else: ?>
        <ul class="event-participants">
          <?php foreach ($participants as $participant): ?>
            <?php
              $nomParticipant = trim(
                  (string) ($participant['prenom'] ?? '') . ' ' . (string) ($participant['nom'] ?? '')
              );
            ?>
            <li>
              <span><?= e($nomParticipant) ?></span>
              <?php if (!empty($participant['groupe'])): ?>
                <span class="event-participants__group"><?= e((string) $participant['groupe']) ?></span>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </section>
<?php endif; ?>
<?php if ($canManage): ?>
  <?php partial('confirm_modal', [
      'id' => 'confirmModal',
      'title' => 'Annuler cet événement ?',
      'text' => 'Les étudiants inscrits seront avertis de l’annulation.',
      'confirmLabel' => 'Annuler l’événement',
      'action' => url('/evenements/' . (int) ($evenement['id'] ?? 0) . '/annuler'),
      'csrf' => $csrf,
  ]); ?>
<?php endif; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
