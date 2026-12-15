<?php
$nomComplet = trim((string) $user['prenom'] . ' ' . (string) $user['nom']);
$flashes = is_array($flashes ?? null) ? $flashes : [];
$csrf = (string) ($csrf ?? '');
$stats = is_array($stats ?? null) ? $stats : [];
$cours = is_array($cours ?? null) ? $cours : [];
$annonces = is_array($annonces ?? null) ? $annonces : [];
$evenements = is_array($evenements ?? null) ? $evenements : [];
$inscriptions = is_array($inscriptions ?? null) ? $inscriptions : [];
$roles = is_array($roles ?? null) ? $roles : [];
$signalements = is_array($signalements ?? null) ? $signalements : [];
$comptesEnAttente = is_array($comptesEnAttente ?? null) ? $comptesEnAttente : [];
$demandesCompte = is_array($demandesCompte ?? null) ? $demandesCompte : [];
$commandesStats = is_array($commandesStats ?? null) ? $commandesStats : [];
$recettesCommandes = is_array($recettesCommandes ?? null) ? $recettesCommandes : [];
$produitsDemandes = is_array($produitsDemandes ?? null) ? $produitsDemandes : [];
$comptesEnAttenteTotal = (int) ($comptesEnAttenteTotal ?? count($comptesEnAttente));
$demandesCompteTotal = (int) ($demandesCompteTotal ?? count($demandesCompte));
$pageTitle = 'Espace administrateur';
$activeNav = 'dashboard';
$breadcrumbs = [['label' => 'Tableau de bord', 'href' => null]];
$moisCourts = [
    1 => 'janv.', 2 => 'févr.', 3 => 'mars', 4 => 'avr.', 5 => 'mai', 6 => 'juin',
    7 => 'juil.', 8 => 'août', 9 => 'sept.', 10 => 'oct.', 11 => 'nov.', 12 => 'déc.',
];
$typesDemande = [
    'email' => 'Changement d’e-mail',
    'mot_de_passe' => 'Nouveau mot de passe',
    'reinitialisation' => 'Réinitialisation',
];
$statutsSignalement = [
    'nouveau' => 'Nouveau',
    'en_cours' => 'En cours',
    'resolu' => 'Résolu',
    'rejete' => 'Rejeté',
];
$maxInscriptions = 1;
foreach ($inscriptions as $point) {
    $maxInscriptions = max($maxInscriptions, (int) ($point['total'] ?? 0));
}
$maxRoles = 1;
foreach ($roles as $total) {
    $maxRoles = max($maxRoles, (int) $total);
}
$maxSignalements = 1;
foreach ($signalements as $total) {
    $maxSignalements = max($maxSignalements, (int) $total);
}
$maxRecettes = 1;
$totalRecettes = 0;
foreach ($recettesCommandes as $point) {
    $total = (int) ($point['total'] ?? 0);
    $maxRecettes = max($maxRecettes, $total);
    $totalRecettes += $total;
}

ob_start();
?>
<div class="page-head">
    <div class="page-head__titles">
        <span class="hero__eyebrow"><?= icon('shield') ?> CampusFlow</span>
        <h1 class="hero__title">Bonjour <?= e($nomComplet) ?></h1>
        <p class="hero__text">Vue d’ensemble de la plateforme et des comptes à valider.</p>
    </div>

    <div class="page-head__actions">
        <a class="btn btn--secondary" href="<?= e(url('/catalogue-admin')) ?>">
            <?= icon('file') ?> Gérer le catalogue
        </a>
        <a class="btn btn--secondary" href="<?= e(url('/commandes')) ?>">
            <?= icon('clipboard') ?> Commandes
        </a>
        <a class="btn btn--primary" href="<?= e(url('/utilisateurs-en-attente')) ?>">
            <?= icon('clock') ?> Comptes en attente
        </a>
        <a class="btn btn--ghost" href="<?= e(url('/utilisateurs')) ?>">
            <?= icon('users') ?> Utilisateurs
        </a>
    </div>
</div>

<section class="stats stats--three">
    <?php foreach ($stats as $stat): ?>
        <article class="stat stat--<?= e((string) ($stat['tone'] ?? 'sun')) ?>">
            <div class="stat__top">
                <span class="stat__icon"><?= icon((string) ($stat['icon'] ?? 'chart')) ?></span>
            </div>
            <p class="stat__value"><?= (int) ($stat['value'] ?? 0) ?></p>
            <p class="stat__label"><?= e((string) ($stat['label'] ?? '')) ?></p>
            <?php if (!empty($stat['hint'])): ?>
                <p class="muted stat__hint"><?= e((string) $stat['hint']) ?></p>
            <?php endif; ?>
            <?php if (!empty($stat['calcul'])): ?>
                <p class="muted stat__calculated">Calculé le <?= e((string) $stat['calcul']) ?></p>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</section>

<div class="section-space" aria-hidden="true"></div>

<section aria-labelledby="commerce-title">
    <h2 class="page-title" id="commerce-title">Ventes et commandes</h2>
    <p class="muted section-gap--small">Les recettes comptent uniquement les paiements confirmés; les commandes non payées, annulées ou refusées sont exclues.</p>
    <div class="stats">
        <?php
        $commerceStats = [
            ['key' => 'a_payer', 'label' => 'À payer', 'hint' => 'Paiement en attente', 'icon' => 'clock', 'tone' => 'amber', 'href' => '/commandes?mode=toutes&paiement=a_payer'],
            ['key' => 'paye', 'label' => 'Commandes payées', 'hint' => 'Paiement confirmé', 'icon' => 'check', 'tone' => 'cyan', 'href' => '/commandes?mode=toutes&paiement=paye'],
            ['key' => 'en_cours', 'label' => 'En cours', 'hint' => 'Commandes traitées', 'icon' => 'clipboard', 'tone' => 'pink', 'href' => '/commandes?mode=toutes&statut=en_cours'],
            ['key' => 'terminee', 'label' => 'Terminées', 'hint' => 'Commandes finalisées', 'icon' => 'check', 'tone' => 'sun', 'href' => '/commandes?mode=toutes&statut=terminee'],
        ];
        ?>
        <?php foreach ($commerceStats as $commerceStat): ?>
            <article class="stat stat--<?= e($commerceStat['tone']) ?>">
                <div class="stat__top">
                    <span class="stat__icon"><?= icon($commerceStat['icon']) ?></span>
                </div>
                <p class="stat__value"><?= (int) ($commandesStats[$commerceStat['key']] ?? 0) ?></p>
                <p class="stat__label"><?= e($commerceStat['label']) ?></p>
                <p class="muted stat__hint"><?= e($commerceStat['hint']) ?></p>
                <a class="card__link" href="<?= e(url($commerceStat['href'])) ?>">Voir les commandes <?= icon('arrow-right') ?></a>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<div class="section-space" aria-hidden="true"></div>

<div class="grid grid--main">
    <section class="card">
        <div class="card__head">
            <div>
                <h2 class="card__title">Recettes confirmées</h2>
                <p class="card__sub">Six derniers mois · paiements confirmés, hors commandes annulées ou refusées</p>
            </div>
        </div>
        <div class="card__body">
            <?php if ($recettesCommandes === [] || $totalRecettes === 0): ?>
                <?php partial('empty_state', [
                    'icon' => 'chart',
                    'title' => 'Aucune recette sur la période',
                    'text' => 'Les paiements confirmés apparaîtront ici.',
                ]); ?>
            <?php else: ?>
                <div class="chart">
                    <?php foreach ($recettesCommandes as $point): ?>
                        <?php $hauteur = (int) round(((int) ($point['total'] ?? 0)) / $maxRecettes * 100); ?>
                        <a class="chart__col" href="<?= e(url('/commandes?mode=toutes&paiement=paye&date_debut=' . rawurlencode((string) $point['date_debut']) . '&date_fin=' . rawurlencode((string) $point['date_fin']))) ?>"
                            aria-label="<?= e((string) $point['label']) ?> : <?= number_format((int) $point['total'], 0, ',', ' ') ?> MGA de paiements confirmés">
                            <span class="chart__bar chart__bar--cyan" style="height: <?= max(4, $hauteur) ?>%"
                                title="<?= number_format((int) $point['total'], 0, ',', ' ') ?> MGA"></span>
                            <span class="chart__label"><?= e((string) $point['label']) ?></span>
                            <span class="chart__label"><?= number_format((int) $point['total'], 0, ',', ' ') ?> MGA</span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="card">
        <div class="card__head">
            <div>
                <h2 class="card__title">Articles les plus demandés</h2>
                <p class="card__sub">Quantités des commandes non annulées ou refusées</p>
            </div>
            <a class="card__link" href="<?= e(url('/catalogue-admin')) ?>">Catalogue <?= icon('arrow-right') ?></a>
        </div>
        <div class="card__body">
            <?php if ($produitsDemandes === []): ?>
                <?php partial('empty_state', [
                    'icon' => 'file',
                    'title' => 'Aucune commande enregistrée',
                    'text' => 'Les services et billets commandés apparaîtront ici.',
                ]); ?>
            <?php else: ?>
                <div class="feed">
                    <?php foreach ($produitsDemandes as $produit): ?>
                        <div class="feed__item">
                            <span class="feed__icon"><?= icon($produit['type'] === 'billet' ? 'calendar' : 'file') ?></span>
                            <div class="feed__body">
                                <p class="feed__title"><?= e((string) $produit['nom']) ?></p>
                                <p class="feed__meta"><?= $produit['type'] === 'billet' ? 'Billet' : 'Service' ?></p>
                            </div>
                            <span class="badge badge--info"><?= (int) $produit['quantite'] ?> commandé<?= (int) $produit['quantite'] === 1 ? '' : 's' ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<div class="section-space" aria-hidden="true"></div>

<div class="grid grid--main">
    <section class="card">
        <div class="card__head">
            <div>
                <p class="card__title">Inscriptions aux événements</p>
                <p class="card__sub">Six derniers mois</p>
            </div>
        </div>
        <div class="card__body">
            <div class="chart">
                <?php foreach ($inscriptions as $point): ?>
                    <?php $hauteur = (int) round(((int) ($point['total'] ?? 0)) / $maxInscriptions * 100); ?>
                    <div class="chart__col">
                        <div class="chart__bar" style="height: <?= max(4, $hauteur) ?>%"
                            title="<?= (int) ($point['total'] ?? 0) ?> inscription(s)"></div>
                        <span class="chart__label"><?= e((string) ($point['label'] ?? '')) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="card">
        <div class="card__head">
            <div>
                <p class="card__title">Utilisateurs par rôle</p>
                <p class="card__sub">Comptes approuvés</p>
            </div>
        </div>
        <div class="card__body">
            <div class="chart">
                <?php foreach ($roles as $role => $total): ?>
                    <?php $hauteur = (int) round(((int) $total) / $maxRoles * 100); ?>
                    <div class="chart__col">
                        <div class="chart__bar chart__bar--cyan" style="height: <?= max(4, $hauteur) ?>%"
                            title="<?= (int) $total ?> <?= e(role_label((string) $role)) ?>"></div>
                        <span class="chart__label"><?= e(role_label((string) $role)) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
</div>

<div class="section-space" aria-hidden="true"></div>

<div class="grid grid--2">
    <section class="card">
        <div class="card__head">
            <div>
                <p class="card__title">Comptes en attente</p>
                <p class="card__sub"><?= $comptesEnAttenteTotal ?> à valider</p>
            </div>
            <a class="card__link" href="<?= e(url('/utilisateurs-en-attente')) ?>">Tout voir <?= icon('arrow-right') ?></a>
        </div>
        <div class="card__body">
            <?php if ($comptesEnAttente === []): ?>
                <?php partial('empty_state', [
                    'icon' => 'check',
                    'title' => 'Aucun compte en attente',
                    'text' => 'Toutes les inscriptions ont été traitées.',
                ]); ?>
            <?php else: ?>
                <div class="feed">
                    <?php foreach ($comptesEnAttente as $compte): ?>
                        <div class="feed__item">
                            <span class="feed__icon feed__icon--amber"><?= icon('user') ?></span>
                            <div class="feed__body">
                                <a class="feed__title" href="<?= e(url('/utilisateur?id=' . (int) $compte['id'])) ?>">
                                    <?= e(trim((string) $compte['prenom'] . ' ' . (string) $compte['nom'])) ?>
                                </a>
                                <p class="feed__meta">
                                    <span><?= e((string) $compte['email']) ?></span>
                                </p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="card">
        <div class="card__head">
            <div>
                <p class="card__title">Demandes de compte</p>
                <p class="card__sub"><?= $demandesCompteTotal ?> en attente</p>
            </div>
            <a class="card__link" href="<?= e(url('/demandes-compte')) ?>">Tout voir <?= icon('arrow-right') ?></a>
        </div>
        <div class="card__body">
            <?php if ($demandesCompte === []): ?>
                <?php partial('empty_state', [
                    'icon' => 'check',
                    'title' => 'Aucune demande',
                    'text' => 'Les demandes d’e-mail ou de mot de passe apparaîtront ici.',
                ]); ?>
            <?php else: ?>
                <div class="feed">
                    <?php foreach ($demandesCompte as $demande): ?>
                        <div class="feed__item">
                            <span class="feed__icon feed__icon--pink"><?= icon('file') ?></span>
                            <div class="feed__body">
                                <p class="feed__title">
                                    <?= e($typesDemande[(string) $demande['type']] ?? (string) $demande['type']) ?>
                                </p>
                                <p class="feed__meta">
                                    <span><?= e(trim((string) $demande['prenom'] . ' ' . (string) $demande['nom'])) ?></span>
                                    <span class="dot"></span>
                                    <span><?= e((string) $demande['email']) ?></span>
                                </p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<div class="section-space" aria-hidden="true"></div>

<div class="grid grid--2">
    <section class="card">
        <div class="card__head">
            <div>
                <p class="card__title">Signalements</p>
                <p class="card__sub">Répartition par statut</p>
            </div>
        </div>
        <div class="card__body">
            <div class="chart">
                <?php foreach ($signalements as $statut => $total): ?>
                    <?php $hauteur = (int) round(((int) $total) / $maxSignalements * 100); ?>
                    <div class="chart__col">
                        <div class="chart__bar chart__bar--cyan" style="height: <?= max(4, $hauteur) ?>%"
                            title="<?= (int) $total ?> signalement(s)"></div>
                        <span class="chart__label"><?= e($statutsSignalement[(string) $statut] ?? (string) $statut) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="card">
        <div class="card__head">
            <div>
                <p class="card__title">Prochains cours</p>
                <p class="card__sub">Tous groupes confondus</p>
            </div>
            <a class="card__link" href="<?= e(url('/emploi-du-temps')) ?>">Tout voir <?= icon('arrow-right') ?></a>
        </div>
        <div class="card__body">
            <?php if ($cours === []): ?>
                <?php partial('empty_state', [
                    'icon' => 'clock',
                    'title' => 'Aucun cours à venir',
                    'text' => 'Les cours planifiés apparaîtront ici.',
                ]); ?>
            <?php else: ?>
                <div class="schedule">
                    <?php foreach ($cours as $item): ?>
                        <div class="schedule__row">
                            <span class="schedule__time"><?= e((string) $item['heure_debut']) ?></span>
                            <span class="schedule__bar schedule__bar--amber"></span>
                            <div class="schedule__body">
                                <a class="schedule__title" href="<?= e(url('/cours?id=' . (int) $item['id'])) ?>">
                                    <?= e((string) $item['intitule']) ?>
                                </a>
                                <p class="schedule__room">
                                    <?= e((string) $item['groupe']) ?>
                                    <?php if (!empty($item['salle_nom'])): ?>
                                        · <?= e((string) $item['salle_nom']) ?>
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<div class="section-space" aria-hidden="true"></div>

<div class="grid grid--main">
    <section class="card">
        <div class="card__head">
            <div>
                <p class="card__title">Annonces récentes</p>
                <p class="card__sub">Publications visibles</p>
            </div>
            <a class="card__link" href="<?= e(url('/annonces')) ?>">Toutes <?= icon('arrow-right') ?></a>
        </div>
        <div class="card__body">
            <?php if ($annonces === []): ?>
                <?php partial('empty_state', [
                    'icon' => 'megaphone',
                    'title' => 'Aucune annonce',
                    'text' => 'Les annonces publiées apparaîtront ici.',
                ]); ?>
            <?php else: ?>
                <div class="feed">
                    <?php foreach ($annonces as $annonce): ?>
                        <?php $publie = !empty($annonce['published_at']) ? strtotime((string) $annonce['published_at']) : false; ?>
                        <div class="feed__item">
                            <span class="feed__icon"><?= icon('megaphone') ?></span>
                            <div class="feed__body">
                                <a class="feed__title" href="<?= e(url('/annonces/' . (int) $annonce['id'])) ?>">
                                    <?= e((string) $annonce['titre']) ?>
                                </a>
                                <p class="feed__meta">
                                    <?php if ($publie !== false): ?>
                                        <span><?= e(date_fr($publie)) ?></span>
                                        <span class="dot"></span>
                                    <?php endif; ?>
                                    <span><?= e(excerpt((string) $annonce['contenu'], 100)) ?></span>
                                </p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="card">
        <div class="card__head">
            <div>
                <p class="card__title">Événements à venir</p>
                <p class="card__sub">Le calendrier du campus</p>
            </div>
            <a class="card__link" href="<?= e(url('/evenements')) ?>">Agenda <?= icon('arrow-right') ?></a>
        </div>
        <div class="card__body">
            <?php if ($evenements === []): ?>
                <?php partial('empty_state', [
                    'icon' => 'calendar',
                    'title' => 'Aucun événement',
                    'text' => 'Les prochains événements apparaîtront ici.',
                ]); ?>
            <?php else: ?>
                <?php foreach ($evenements as $evenement): ?>
                    <?php $debut = strtotime((string) $evenement['date_debut']); ?>
                    <div class="event">
                        <span class="event__date event__date--pink">
                            <?php if ($debut !== false): ?>
                                <span class="event__day"><?= e(date('j', $debut)) ?></span>
                                <span class="event__month"><?= e($moisCourts[(int) date('n', $debut)] ?? '') ?></span>
                            <?php else: ?>
                                <span class="event__day">—</span>
                            <?php endif; ?>
                        </span>
                        <div class="event__body">
                            <a class="event__title" href="<?= e(url('/evenements/' . (int) $evenement['id'])) ?>">
                                <?= e((string) $evenement['titre']) ?>
                            </a>
                            <p class="event__meta">
                                <?php if ($debut !== false): ?>
                                    <span><?= icon('calendar') ?> <?= e(date_fr($debut)) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($evenement['lieu'])): ?>
                                    <span class="dot"></span>
                                    <span><?= icon('map-pin') ?> <?= e((string) $evenement['lieu']) ?></span>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
