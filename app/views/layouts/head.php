<?php
/**
 * En-tête HTML commun.
 *
 * Variables attendues :
 * - $pageTitle       : titre de la page (obligatoire)
 * - $pageDescription : meta description (facultatif)
 * - $bodyClass       : classes supplémentaires du <body> (facultatif)
 */
$pageTitle = $pageTitle ?? 'CampusFlow';
$pageDescription = $pageDescription ?? 'CampusFlow, la plateforme de vie universitaire : annonces, événements, emplois du temps et demandes.';
$bodyClass = $bodyClass ?? '';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title><?= e($pageTitle) ?> — CampusFlow</title>
  <meta name="description" content="<?= e($pageDescription) ?>">
  <link rel="icon" type="image/png" href="<?= asset('img/logo.png') ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
    rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('css/campusflow.css') ?>">
</head>

<body id="top" <?= $bodyClass !== '' ? ' class="' . e($bodyClass) . '"' : '' ?>>
  <?php require __DIR__ . '/icons.php'; ?>
  <a class="skip-link" href="#contenu">Aller au contenu</a>