<?php
/**
 * Formulaire de création ou modification d'une annonce.
 *
 * Variables fournies par AnnonceController :
 * - $user, $values, $formError, $editing, $annonceId, $csrf
 */
$values = is_array($values ?? null) ? $values : ['titre' => '', 'contenu' => '', 'statut' => 'brouillon'];
$titre = (string) ($values['titre'] ?? '');
$contenu = (string) ($values['contenu'] ?? '');
$statut = (string) ($values['statut'] ?? 'brouillon');
$editing = (bool) ($editing ?? false);
$annonceId = max(0, (int) ($annonceId ?? 0));
$formError = is_string($formError ?? null) ? $formError : '';
$csrf = is_string($csrf ?? null) ? $csrf : '';
$formAction = $editing
    ? url('/gestion-annonces/' . $annonceId . '/modifier')
    : url('/gestion-annonces/nouvelle');
$pageTitle = $editing ? 'Modifier une annonce' : 'Créer une annonce';
$activeNav = 'annonces';
$breadcrumbs = [
    ['label' => 'Tableau de bord', 'href' => url('/espace-responsable')],
    ['label' => 'Annonces', 'href' => url('/gestion-annonces')],
    ['label' => 'Gestion des annonces', 'href' => url('/gestion-annonces?mode=gestion')],
    ['label' => $pageTitle],
];

ob_start();
?>
<div class="page-head">
  <div class="page-head__titles">
    <h1 class="page-title"><?= e($pageTitle) ?></h1>
    <p class="muted">Renseignez le titre, le contenu et le statut de publication.</p>
  </div>
  <div class="page-head__actions">
    <a class="btn btn--secondary" href="<?= e(url('/gestion-annonces?mode=gestion')) ?>">
      <?= icon('chevron-left') ?> Retour à la gestion
    </a>
  </div>
</div>

<section class="card" aria-labelledby="annonce-form-titre">
  <div class="card__head">
    <h2 class="card__title" id="annonce-form-titre">Informations de l’annonce</h2>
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
        <input class="form-input" type="text" id="titre" name="titre" value="<?= e($titre) ?>"
            maxlength="150" required>
      </div>

      <div class="form-field">
        <label class="form-label" for="contenu">Contenu</label>
        <textarea class="form-input form-textarea" id="contenu" name="contenu"
            maxlength="10000" rows="8" required><?= e($contenu) ?></textarea>
      </div>

      <div class="form-field">
        <label class="form-label" for="statut">Statut</label>
        <select class="form-select" id="statut" name="statut" required>
          <option value="brouillon"<?= $statut === 'brouillon' ? ' selected' : '' ?>>Brouillon</option>
          <option value="publie"<?= $statut === 'publie' ? ' selected' : '' ?>>Publié</option>
        </select>
      </div>

      <div class="profile-form__actions">
        <button class="btn btn--primary" type="submit" data-loading="Enregistrement...">
          <?= icon('check') ?> <?= $editing ? 'Enregistrer les modifications' : 'Créer l’annonce' ?>
        </button>
      </div>
    </form>
  </div>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
