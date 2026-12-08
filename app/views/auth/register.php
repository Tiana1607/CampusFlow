<?php
/**
 * Écran d'inscription.
 *
 * Variables fournies par AuthController :
 * - $error   : message d'erreur éventuel
 * - $old     : valeurs saisies à conserver
 * - $flashes : messages flash de session
 * - $csrf    : jeton CSRF
 */
$error = $error ?? null;
$old = $old ?? ['nom' => '', 'prenom' => '', 'email' => ''];
$flashes = is_array($flashes ?? null) ? $flashes : [];
$csrf = (string) ($csrf ?? '');
$pageTitle = 'Inscription';
$showLoginButton = false;

ob_start();
?>
<section class="auth-card auth-card--wide" aria-labelledby="register-title">
  <h1 class="auth-card__title" id="register-title">Créer un compte CampusFlow</h1>

  <p class="muted" style="margin-top: 0">
    Après l’inscription, un administrateur validera votre compte et lui attribuera
    un rôle. Vous pourrez vous connecter une fois la validation effectuée.
  </p>

  <?php partial('flash', ['messages' => $flashes]); ?>

  <?php if ($error !== null && $error !== ''): ?>
    <div class="flash flash--error flash--auth" role="alert">
      <span class="flash__icon" aria-hidden="true"><?= icon('error') ?></span>
      <div class="flash__body">
        <p class="flash__label">Erreur</p>
        <p class="flash__msg"><?= e($error) ?></p>
      </div>
    </div>
  <?php endif; ?>

  <form class="auth-form" method="post" action="<?= e(url('/inscription')) ?>" data-once>
    <input type="hidden" name="_token" value="<?= e($csrf) ?>">

    <div class="form-field">
      <label class="form-label" for="nom">Nom</label>
      <input class="form-input" type="text" id="nom" name="nom" value="<?= e((string) $old['nom']) ?>"
        autocomplete="family-name" required autofocus>
    </div>

    <div class="form-field">
      <label class="form-label" for="prenom">Prénom</label>
      <input class="form-input" type="text" id="prenom" name="prenom" value="<?= e((string) $old['prenom']) ?>"
        autocomplete="given-name" required>
    </div>

    <div class="form-field">
      <label class="form-label" for="email">Adresse e-mail</label>
      <input class="form-input" type="email" id="email" name="email" value="<?= e((string) $old['email']) ?>"
        autocomplete="email" required>
    </div>

    <div class="form-field">
      <label class="form-label" for="mot_de_passe">Mot de passe</label>
      <input class="form-input" type="password" id="mot_de_passe" name="mot_de_passe"
        autocomplete="new-password" minlength="8" required>
    </div>

    <div class="form-field">
      <label class="form-label" for="confirmation">Confirmation du mot de passe</label>
      <input class="form-input" type="password" id="confirmation" name="confirmation"
        autocomplete="new-password" minlength="8" required>
    </div>

    <button class="btn btn--primary btn--block" type="submit" data-loading="Inscription...">Créer mon compte</button>
  </form>

  <div class="auth-card__foot">
    <p>Déjà un compte ? <a href="<?= e(url('/connexion')) ?>">Se connecter</a></p>
  </div>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/auth.php';
