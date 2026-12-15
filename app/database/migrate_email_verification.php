<?php

/**
 * Migration : vérification e-mail.
 * Usage : php app/database/migrate_email_verification.php
 * Script idempotent : peut être relancé sans casser la base.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Ce script ne peut être lancé qu'en ligne de commande.\n");
}

$dbFile = __DIR__ . '/database.sqlite';

if (!is_file($dbFile)) {
    fwrite(STDERR, "Base introuvable : $dbFile\n");
    exit(1);
}

try {
    $pdo = new PDO('sqlite:' . $dbFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('PRAGMA foreign_keys = ON');

    // 1. Colonne users.email_verified_at
    $columns = [];
    foreach ($pdo->query('PRAGMA table_info(users)') as $column) {
        $columns[$column['name']] = true;
    }

    if (!isset($columns['email_verified_at'])) {
        $pdo->exec('ALTER TABLE users ADD COLUMN email_verified_at TEXT');
        echo "Colonne users.email_verified_at ajoutée.\n";
    } else {
        echo "Colonne users.email_verified_at déjà présente.\n";
    }

    // 2. Table tokens
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS tokens (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id     INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
            type        TEXT    NOT NULL CHECK (type IN ('inscription', 'changement_email')),
            token_hash  TEXT    NOT NULL UNIQUE,
            email_cible TEXT,
            expires_at  TEXT    NOT NULL,
            used_at     TEXT,
            created_at  TEXT    NOT NULL DEFAULT (datetime('now'))
        )"
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_tokens_user ON tokens(user_id, type)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_tokens_expires ON tokens(expires_at)');
    echo "Table tokens prête.\n";

    // 3. Table emails_bloques
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS emails_bloques (
            id         INTEGER PRIMARY KEY AUTOINCREMENT,
            email      TEXT    NOT NULL UNIQUE,
            motif      TEXT,
            bloque_par INTEGER REFERENCES users(id) ON DELETE SET NULL,
            created_at TEXT    NOT NULL DEFAULT (datetime('now'))
        )"
    );
    echo "Table emails_bloques prête.\n";

    // 4. Ne pas bloquer les comptes existants déjà approuvés
    $updated = $pdo->exec(
        "UPDATE users
         SET email_verified_at = COALESCE(email_verified_at, created_at)
         WHERE statut = 'approuve' AND email_verified_at IS NULL"
    );
    echo "Comptes existants marqués vérifiés : $updated\n";

    echo "Migration terminée.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Erreur : ' . $e->getMessage() . "\n");
    exit(1);
}
