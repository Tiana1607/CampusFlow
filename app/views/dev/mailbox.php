<?php
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$mails = $mails ?? [];
$flashes = $flashes ?? [];
$csrf = $csrf ?? '';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Boîte mail de développement - CampusFlow</title>
</head>

<body>
    <main>
        <h1>Boîte mail de développement</h1>
        <p>Les e-mails ne sont pas réellement envoyés. Ils sont enregistrés ici pour les tests.</p>

        <?php foreach ($flashes as $flash): ?>
            <p role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>">
                <?= $escape((string) $flash['message']) ?>
            </p>
        <?php endforeach; ?>

        <?php if ($mails === []): ?>
            <p>Aucun e-mail simulé pour le moment.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($mails as $mail): ?>
                    <li>
                        <p><strong>
                                <?= $escape((string) ($mail['subject'] ?? '')) ?>
                            </strong></p>
                        <p>À :
                            <?= $escape((string) ($mail['to'] ?? '')) ?>
                        </p>
                        <p>Date :
                            <?= $escape((string) ($mail['created_at'] ?? '')) ?>
                        </p>
                        <p>
                            <a href="<?= $escape((string) ($mail['body'] ?? '')) ?>">
                                <?= $escape((string) ($mail['body'] ?? '')) ?>
                            </a>
                        </p>
                    </li>
                <?php endforeach; ?>
            </ul>

            <form method="post" action="<?= $escape(BASE_URL . '/boite-mail') ?>">
                <input type="hidden" name="_token" value="<?= $escape($csrf) ?>">
                <button type="submit">Vider la boîte</button>
            </form>
        <?php endif; ?>

        <p><a href="<?= $escape(BASE_URL . '/') ?>">Retour à l'accueil</a></p>
    </main>
</body>

</html>