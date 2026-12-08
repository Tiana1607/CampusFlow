<?php
/**
 * Messages flash.
 *
 * Variables attendues :
 * - $messages : liste de ['type' => string, 'label' => ?string, 'message' => string]
 */
$messages = $messages ?? [];
$asToast = (bool) ($asToast ?? false);

if (!is_array($messages) || $messages === []) {
    return;
}

$types = [
    'success' => ['icon' => 'check', 'label' => 'Succès', 'role' => 'status'],
    'error' => ['icon' => 'error', 'label' => 'Erreur', 'role' => 'alert'],
    'warning' => ['icon' => 'alert', 'label' => 'Avertissement', 'role' => 'status'],
    'info' => ['icon' => 'info', 'label' => 'Information', 'role' => 'status'],
];
?>
<div class="flash-stack<?= $asToast ? ' flash-stack--toast' : '' ?>" aria-live="polite">
  <?php foreach ($messages as $message): ?>
    <?php
    $type = (string) ($message['type'] ?? 'info');
    $meta = $types[$type] ?? $types['info'];
    $label = $message['label'] ?? $meta['label'];
    $text = (string) ($message['message'] ?? '');
    ?>
    <div class="flash flash--<?= e($type) ?>" role="<?= e($meta['role']) ?>">
      <span class="flash__icon" aria-hidden="true"><?= icon($meta['icon']) ?></span>
      <div class="flash__body">
        <p class="flash__label"><?= e($label) ?></p>
        <p class="flash__msg"><?= e($text) ?></p>
      </div>
      <button class="flash__close" type="button" aria-label="Fermer le message" data-dismiss><?= icon('x') ?></button>
    </div>
  <?php endforeach; ?>
</div>
