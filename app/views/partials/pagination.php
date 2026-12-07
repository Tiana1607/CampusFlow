<?php
/**
 * Pagination.
 *
 * Variables attendues :
 * - $page    : page courante (1-based)
 * - $pages   : nombre total de pages
 * - $label   : libellé accessible de la navigation
 * - $baseUrl : URL de base (défaut : URL courante sans query string)
 * - $query   : paramètres à conserver dans les liens
 * - $urlFor  : closure facultative qui reçoit le numéro de page et retourne une URL
 * - $param   : nom du paramètre de page (défaut : page)
 */
$page = max(1, (int) ($page ?? 1));
$pages = max(1, (int) ($pages ?? 1));
$label = $label ?? 'Pagination';
$query = is_array($query ?? null) ? $query : [];
$param = $param ?? 'page';
$baseUrl = $baseUrl ?? (strtok((string) ($_SERVER['REQUEST_URI'] ?? '/'), '?') ?: '/');

if ($pages <= 1 && $page <= 1) {
    return;
}

$urlFor = $urlFor ?? static function (int $target) use ($baseUrl, $query, $param): string {
    $query[$param] = $target;

    return $baseUrl . (str_contains($baseUrl, '?') ? '&' : '?') . http_build_query($query);
};

$items = [1];
$start = max(2, $page - 2);
$end = min($pages - 1, $page + 2);

if ($start > 2) {
    $items[] = 'gap';
}

for ($i = $start; $i <= $end; $i++) {
    $items[] = $i;
}

if ($end < $pages - 1) {
    $items[] = 'gap';
}

if ($pages > 1) {
    $items[] = $pages;
}
?>
<nav class="pagination" aria-label="<?= e($label) ?>">
  <?php if ($page > 1): ?>
    <a href="<?= e($urlFor($page - 1)) ?>" rel="prev">Précédent</a>
  <?php else: ?>
    <span class="is-disabled" aria-disabled="true">Précédent</span>
  <?php endif; ?>

  <?php foreach ($items as $item): ?>
    <?php if ($item === 'gap'): ?>
      <span class="pagination__gap" aria-hidden="true">…</span>
    <?php elseif ((int) $item === $page): ?>
      <span aria-current="page"><?= (int) $item ?></span>
    <?php else: ?>
      <a href="<?= e($urlFor((int) $item)) ?>"><?= (int) $item ?></a>
    <?php endif; ?>
  <?php endforeach; ?>

  <?php if ($page < $pages): ?>
    <a href="<?= e($urlFor($page + 1)) ?>" rel="next">Suivant</a>
  <?php else: ?>
    <span class="is-disabled" aria-disabled="true">Suivant</span>
  <?php endif; ?>
</nav>
