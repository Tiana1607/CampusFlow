<?php
/**
 * Détail d'une annonce publiée (étudiant).
 *
 * Variables fournies par AnnonceController :
 * - $user, $annonce
 */
$annonce = isset($annonce) && is_array($annonce) ? $annonce : [];
$titre = (string) ($annonce['titre'] ?? '');
$contenu = (string) ($annonce['contenu'] ?? '');
$auteur = trim((string) ($annonce['auteur_prenom'] ?? '') . ' ' . (string) ($annonce['auteur_nom'] ?? ''));
$datePublication = (string) ($annonce['published_at'] ?? '');
$publishedAt = $datePublication !== '' ? strtotime($datePublication) : false;
$iso = $publishedAt !== false ? date('c', $publishedAt) : '';

$pageTitle = $titre !== '' ? $titre : 'Détail de l’annonce';
$activeNav = 'annonces';
$breadcrumbs = [
    ['label' => 'Tableau de bord', 'href' => url('/espace-etudiant')],
    ['label' => 'Annonces', 'href' => url('/annonces')],
    ['label' => $pageTitle],
];

ob_start();
?>
<div class="page-head">
  <div class="page-head__titles">
    <h1 class="page-title"><?= e($titre) ?></h1>
    <p class="page-subtitle">Détail de l’annonce</p>
  </div>
  <div class="page-head__actions">
    <a class="btn btn--secondary" href="<?= e(url('/annonces')) ?>">
      <?= icon('chevron-left') ?> Retour aux annonces
    </a>
  </div>
</div>

<article class="card" aria-labelledby="annonce-titre">
  <div class="card__head">
    <div>
      <h2 class="card__title" id="annonce-titre"><?= e($titre) ?></h2>
      <p class="card__sub">
        Publiée par <?= e($auteur) ?>
        <?php if ($publishedAt !== false): ?>
          <span aria-hidden="true"> · </span>
          <time datetime="<?= e($iso) ?>"><?= e(date_fr($publishedAt)) ?></time>
        <?php endif; ?>
      </p>
    </div>
  </div>
  <div class="card__body">
    <p><?= nl2br(e($contenu)) ?></p>
  </div>
</article>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
