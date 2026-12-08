<?php
/**
 * Tableau de bord administrateur.
 *
 * Contenu volontairement minimal : il sera complété après validation
 * des sections par les professeurs. Seuls le layout et ses partiels
 * sont utilisés pour le moment.
 *
 * Variables fournies par AuthController :
 * - $user : utilisateur connecté
 */
$pageTitle = 'Espace administrateur';
$activeNav = 'dashboard';

ob_start();
?>
<h1 class="page-title">Espace administrateur</h1>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/app.php';
