<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Ce script ne peut être lancé qu'en ligne de commande.\n");
}

$databaseFile = __DIR__ . '/database.sqlite';
foreach (array_slice($argv, 1) as $argument) {
    if (str_starts_with($argument, '--database=')) {
        $databaseFile = substr($argument, strlen('--database='));
    } else {
        fwrite(STDERR, "Option inconnue : $argument\n");
        exit(2);
    }
}

if (!is_file($databaseFile)) {
    fwrite(STDERR, "Base introuvable : $databaseFile\nL'outil de migration ne crée ni ne réinitialise la base.\n");
    exit(1);
}

$migrationDirectory = __DIR__ . '/migrations';
$migrationFiles = glob($migrationDirectory . '/*.sql');

if ($migrationFiles === false) {
    fwrite(STDERR, "Impossible de lire le dossier de migrations.\n");
    exit(1);
}

sort($migrationFiles, SORT_STRING);

try {
    $pdo = new PDO('sqlite:' . $databaseFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS schema_migrations (
            version TEXT PRIMARY KEY,
            applied_at TEXT NOT NULL DEFAULT (datetime(\'now\'))
        )'
    );

    foreach ($migrationFiles as $migrationFile) {
        $version = pathinfo($migrationFile, PATHINFO_FILENAME);
        $check = $pdo->prepare('SELECT 1 FROM schema_migrations WHERE version = :version');
        $check->execute([':version' => $version]);

        if ($check->fetchColumn() !== false) {
            echo "Déjà appliquée : $version\n";
            continue;
        }

        $sql = file_get_contents($migrationFile);
        if ($sql === false) {
            throw new RuntimeException("Impossible de lire la migration : $migrationFile");
        }

        $pdo->beginTransaction();
        try {
            $pdo->exec($sql);
            $record = $pdo->prepare('INSERT INTO schema_migrations (version) VALUES (:version)');
            $record->execute([':version' => $version]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        echo "Migration appliquée : $version\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Erreur de migration : ' . $e->getMessage() . "\n");
    exit(1);
}

echo "Migrations terminées. Base conservée : $databaseFile\n";
