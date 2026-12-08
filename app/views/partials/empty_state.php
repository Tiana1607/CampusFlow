<?php
/**
 * État vide / aucun résultat.
 *
 * Variables attendues :
 * - $icon   : nom d'icône du sprite (défaut : inbox)
 * - $title  : titre principal
 * - $text   : texte explicatif (facultatif)
 * - $action : ['label' => string, 'href' => string, 'icon' => ?string, 'class' => ?string]
 */
$icon = $icon ?? 'inbox';
$title = $title ?? 'Aucun élément pour le moment';
$text = $text ?? '';
$action = $action ?? null;
?>
<section class="empty">
  <span class="empty__icon" aria-hidden="true"><?= icon((string) $icon) ?></span>
  <h2 class="empty__title"><?= e($title) ?></h2>

  <?php if ((string) $text !== ''): ?>
    <p class="empty__text"><?= e($text) ?></p>
  <?php endif; ?>

  <?php if (is_array($action) && isset($action['label'])): ?>
    <a class="btn <?= e((string) ($action['class'] ?? 'btn--primary')) ?>" href="<?= e((string) ($action['href'] ?? '#')) ?>">
      <?= !empty($action['icon']) ? icon((string) $action['icon']) : '' ?>
      <?= e((string) $action['label']) ?>
    </a>
  <?php endif; ?>
</section>
