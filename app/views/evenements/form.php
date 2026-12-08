<?php
/**
 * Formulaire de création ou modification d'un événement.
 *
 * Variables fournies par EvenementController :
 * - $user, $evenementId, $values, $formError, $csrf
 */
$values = is_array($values ?? null) ? $values : [];
$evenementId = max(0, (int) ($evenementId ?? 0));
$editing = $evenementId > 0;
$formError = is_string($formError ?? null) ? $formError : '';
$csrf = is_string($csrf ?? null) ? $csrf : '';
$pageTitle = $editing ? 'Modifier un événement' : 'Créer un événement';
$formAction = $editing
    ? url('/evenements/' . $evenementId . '/modifier')
    : url('/evenements/nouveau');
$activeNav = 'evenements';
$breadcrumbs = [
    ['label' => 'Tableau de bord', 'href' => url('/espace-responsable')],
    ['label' => 'Événements', 'href' => url('/evenements')],
    ['label' => 'Gestion des événements', 'href' => url('/evenements?mode=gestion')],
    ['label' => $pageTitle],
];

ob_start();
?>
<div class="page-head">
  <div class="page-head__titles">
    <h1 class="page-title"><?= e($pageTitle) ?></h1>
    <?php if ($editing): ?>
      <p class="muted">Les étudiants inscrits seront avertis si les informations changent.</p>
    <?php endif; ?>
  </div>
  <div class="page-head__actions">
    <a class="btn btn--secondary" href="<?= e(url('/evenements?mode=gestion')) ?>">
      <?= icon('chevron-left') ?> Retour à la gestion
    </a>
  </div>
</div>

<section class="card" aria-labelledby="evenement-form-titre">
  <div class="card__head">
    <h2 class="card__title" id="evenement-form-titre">Informations de l’événement</h2>
  </div>
  <div class="card__body">
    <?php if ($formError !== ''): ?>
      <div class="flash flash--error profile-alert" role="alert">
        <span class="flash__icon" aria-hidden="true"><?= icon('error') ?></span>
        <div class="flash__body">
          <p class="flash__label">Vérifiez le formulaire</p>
          <p class="flash__msg"><?= e($formError) ?></p>
        </div>
      </div>
    <?php endif; ?>

    <form class="announcement-form" method="post" action="<?= e($formAction) ?>" data-once>
      <input type="hidden" name="_token" value="<?= e($csrf) ?>">

      <div class="form-field">
        <label class="form-label" for="titre">Titre</label>
        <input class="form-input" type="text" id="titre" name="titre" maxlength="150"
            value="<?= e((string) ($values['titre'] ?? '')) ?>" required>
      </div>

      <div class="form-field">
        <label class="form-label" for="description">Description</label>
        <textarea class="form-input form-textarea" id="description" name="description"
            maxlength="5000" rows="6"><?= e((string) ($values['description'] ?? '')) ?></textarea>
      </div>

      <div class="form-grid">
        <div class="form-field">
          <label class="form-label" for="date_debut">Début</label>
          <input class="form-input" type="datetime-local" id="date_debut" name="date_debut"
              value="<?= e((string) ($values['date_debut'] ?? '')) ?>" required>
        </div>
        <div class="form-field">
          <label class="form-label" for="date_fin">Fin</label>
          <input class="form-input" type="datetime-local" id="date_fin" name="date_fin"
              value="<?= e((string) ($values['date_fin'] ?? '')) ?>" required>
        </div>
        <div class="form-field">
          <label class="form-label" for="lieu">Lieu</label>
          <input class="form-input" type="text" id="lieu" name="lieu" maxlength="150"
              value="<?= e((string) ($values['lieu'] ?? '')) ?>" required>
        </div>
        <div class="form-field">
          <label class="form-label" for="capacite">Capacité</label>
          <input class="form-input" type="number" id="capacite" name="capacite" min="1" max="10000"
              value="<?= e((string) ($values['capacite'] ?? '')) ?>" required>
        </div>
        <div class="form-field">
          <label class="form-label" for="statut">Statut</label>
          <select class="form-select" id="statut" name="statut" required>
            <option value="brouillon"<?= ($values['statut'] ?? '') === 'brouillon' ? ' selected' : '' ?>>Brouillon</option>
            <option value="publie"<?= ($values['statut'] ?? '') === 'publie' ? ' selected' : '' ?>>Publié</option>
            <option value="annule"<?= ($values['statut'] ?? '') === 'annule' ? ' selected' : '' ?>>Annulé</option>
            <option value="termine"<?= ($values['statut'] ?? '') === 'termine' ? ' selected' : '' ?>>Terminé</option>
          </select>
        </div>
      </div>

      <div class="profile-form__actions">
        <button class="btn btn--primary" type="submit" data-loading="Enregistrement...">
          <?= icon('check') ?> <?= $editing ? 'Enregistrer les modifications' : 'Créer l’événement' ?>
        </button>
      </div>
    </form>
  </div>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
