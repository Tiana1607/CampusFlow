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

    <body>
        <main>
            <h1>Espace administrateur</h1>

            <?php foreach ($flashes as $flash): ?>
                <p role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>">
                    <?= $escape((string) $flash['message']) ?>
                </p>
            <?php endforeach; ?>

            <p>Bonjour <?= $escape($nomComplet) ?>.</p>
            <p>Rôle : administrateur</p>
            <p>Adresse e-mail : <?= $escape((string) $user['email']) ?></p>
            <p><a href="<?= $escape(BASE_URL . '/profil') ?>">Mon profil</a></p>

            <form method="post" action="<?= $escape(BASE_URL . '/deconnexion') ?>" data-once>
                <input type="hidden" name="_token" value="<?= $escape($csrf) ?>">
                <button type="submit" data-loading="Déconnexion...">Se déconnecter</button>
            </form>
        </main>

        <script src="<?= $escape(BASE_URL . '/js/forms.js') ?>" nonce="<?= $escape($nonce) ?>" defer></script>
    </body>

    </html>