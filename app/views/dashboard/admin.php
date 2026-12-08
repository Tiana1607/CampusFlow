<?php
/**
 * Tableau de bord administrateur.
 *
 * Variables fournies par AuthController :
 * - $user    : utilisateur connecté
 * - $flashes : messages flash de session
 * - $csrf    : jeton CSRF
 */
$nomComplet = trim((string) $user['prenom'] . ' ' . (string) $user['nom']);
$flashes = is_array($flashes ?? null) ? $flashes : [];
$csrf = (string) ($csrf ?? '');
$pageTitle = 'Espace administrateur';
$activeNav = 'dashboard';
$breadcrumbs = [['label' => 'Tableau de bord', 'href' => null]];

ob_start();
?>
<section class="hero">
    <div class="hero__body">
        <span class="hero__eyebrow"><?= icon('shield') ?> CampusFlow</span>
        <h1 class="hero__title">Espace administrateur</h1>
        <p class="hero__text">Bonjour <?= e($nomComplet) ?>.</p>
    </div>
</section>

<section class="card card--pad account-card">
    <div class="account-list">
        <p>Rôle : <span class="badge badge--sun">administrateur</span></p>
        <p>Adresse e-mail : <strong><?= e((string) $user['email']) ?></strong></p>
    </div>

    <div class="hero__actions">
        <a class="btn btn--primary" href="<?= e(url('/profil')) ?>"><?= icon('user') ?> Mon profil</a>
    </div>

    <form method="post" action="<?= e(url('/deconnexion')) ?>" data-once>
        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
        <button class="btn btn--secondary" type="submit" data-loading="Déconnexion...">Se déconnecter</button>
    </form>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
