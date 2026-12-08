<?php
/**
 * Modale de confirmation.
 *
 * Variables attendues :
 * - $id           : identifiant de la modale (défaut : confirmModal)
 * - $title        : question affichée
 * - $text         : description de l'action
 * - $note         : avertissement complémentaire (facultatif)
 * - $confirmLabel : libellé du bouton de confirmation
 * - $cancelLabel  : libellé du bouton d'annulation
 * - $action       : URL du formulaire de confirmation (facultatif)
 * - $method       : méthode HTTP du formulaire (défaut : post)
 * - $csrf         : jeton CSRF facultatif
 *
 * Le premier bouton portant [data-modal-open] de la page ouvre cette modale.
 */
$id = $id ?? 'confirmModal';
$title = $title ?? 'Confirmer cette action ?';
$text = $text ?? 'Cette action ne peut pas être annulée.';
$note = $note ?? null;
$confirmLabel = $confirmLabel ?? 'Confirmer';
$cancelLabel = $cancelLabel ?? 'Annuler';
$action = $action ?? null;
$method = $method ?? 'post';
$csrf = is_string($csrf ?? null) ? $csrf : '';
?>
<div class="modal" id="<?= e($id) ?>" hidden>
  <div class="modal__overlay" data-modal-close></div>
  <div class="modal__card" role="dialog" aria-modal="true" aria-labelledby="<?= e($id) ?>Title">
    <div class="modal__head">
      <h2 class="modal__title" id="<?= e($id) ?>Title"><?= e($title) ?></h2>
      <button class="modal__close" type="button" aria-label="Fermer" data-modal-close><?= icon('x') ?></button>
    </div>
    <div class="modal__body">
      <p data-confirm-text><?= e($text) ?></p>
      <?php if ($note !== null && (string) $note !== ''): ?>
        <p class="modal__note"><?= icon('alert') ?> <?= e((string) $note) ?></p>
      <?php endif; ?>
    </div>
    <div class="modal__actions">
      <button class="btn btn--ghost" type="button" data-modal-close><?= e($cancelLabel) ?></button>

      <?php if ($action !== null && (string) $action !== ''): ?>
        <form method="<?= e($method) ?>" action="<?= e((string) $action) ?>">
          <?php if ($csrf !== ''): ?>
            <input type="hidden" name="_token" value="<?= e($csrf) ?>">
          <?php endif; ?>
          <button class="btn btn--danger" type="submit"><?= icon('trash') ?> <?= e($confirmLabel) ?></button>
        </form>
      <?php else: ?>
        <button class="btn btn--danger" type="button" data-modal-confirm><?= icon('trash') ?> <?= e($confirmLabel) ?></button>
      <?php endif; ?>
    </div>
  </div>
</div>
