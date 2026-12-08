<?php
/**
 * Fil d'Ariane.
 *
 * Variables attendues :
 * - $items : liste de ['label' => string, 'href' => ?string]
 *            Le dernier élément est toujours rendu comme page courante.
 */
$items = $items ?? [];

if (!is_array($items) || $items === []) {
    return;
}

$last = array_key_last($items);
?>
<nav class="breadcrumb" aria-label="Fil d’Ariane">
  <ol>
    <?php foreach ($items as $index => $item): ?>
      <?php $label = (string) ($item['label'] ?? ''); ?>
      <?php if ($label === '') { continue; } ?>
      <li>
        <?php if ($index === $last || empty($item['href'])): ?>
          <span class="breadcrumb__here" aria-current="page"><?= e($label) ?></span>
        <?php else: ?>
          <a href="<?= e((string) $item['href']) ?>"><?= e($label) ?></a>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ol>
</nav>
