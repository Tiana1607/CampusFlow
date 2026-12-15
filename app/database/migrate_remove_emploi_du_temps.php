<?php

/**
 * Migration : retrait des modules « emploi du temps » et « salles ».
 * Usage : php app/database/migrate_remove_emploi_du_temps.php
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

function tableExists(PDO $pdo, string $table): bool
{
    $statement = $pdo->prepare(
        "SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = ?"
    );
    $statement->execute([$table]);

    return (int) $statement->fetchColumn() > 0;
}

function columnExists(PDO $pdo, string $table, string $column): bool
{
    if (!tableExists($pdo, $table)) {
        return false;
    }

    foreach ($pdo->query("PRAGMA table_info($table)") as $row) {
        if ($row['name'] === $column) {
            return true;
        }
    }

    return false;
}

try {
    $pdo = new PDO('sqlite:' . $dbFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Les contraintes FOREIGN KEY sont désactivées pendant la migration :
    // on supprime d'abord les dépendances, puis les tables parentes.
    $pdo->exec('PRAGMA foreign_keys = OFF');
    $pdo->beginTransaction();

    if (columnExists($pdo, 'signalements', 'salle_id')) {
        // On conserve le nom de la salle comme simple texte avant de supprimer la relation.
        $pdo->exec(
            "UPDATE signalements
             SET localisation = COALESCE(
                 (SELECT s.nom FROM salles s WHERE s.id = signalements.salle_id),
                 localisation
             )
             WHERE salle_id IS NOT NULL
               AND (localisation IS NULL OR localisation = '')"
        );
        $pdo->exec('ALTER TABLE signalements DROP COLUMN salle_id');
        echo "Colonne signalements.salle_id supprimée.\n";
    } else {
        echo "Colonne signalements.salle_id déjà absente.\n";
    }

    foreach (['cours', 'salles'] as $table) {
        if (tableExists($pdo, $table)) {
            $pdo->exec("DROP TABLE $table");
            echo "Table $table supprimée.\n";
        } else {
            echo "Table $table déjà absente.\n";
        }
    }

    if (columnExists($pdo, 'users', 'peut_gerer_planning')) {
        $pdo->exec('ALTER TABLE users DROP COLUMN peut_gerer_planning');
        echo "Colonne users.peut_gerer_planning supprimée.\n";
    } else {
        echo "Colonne users.peut_gerer_planning déjà absente.\n";
    }

    if (tableExists($pdo, 'journaux')) {
        $deleted = $pdo->exec(
            "DELETE FROM journaux
             WHERE objet_type IN ('cours', 'salle')
                OR action IN (
                    'creation_cours', 'modification_cours',
                    'suppression_cours', 'restauration_cours'
                )"
        );
        echo "Traces du journal supprimées : $deleted\n";
    }

    if (tableExists($pdo, 'notifications')) {
        $deleted = $pdo->exec(
            "DELETE FROM notifications
             WHERE lien LIKE '/salle%'
                OR lien LIKE '/cours%'
                OR lien LIKE '/emploi-du-temps%'"
        );
        echo "Notifications obsolètes supprimées : $deleted\n";
    }

    if (tableExists($pdo, 'annonces')) {
        $updated = $pdo->exec(
            "UPDATE annonces
             SET titre = 'Maintenance du bâtiment B',
                 contenu = 'Le bâtiment B est fermé pour travaux jusqu''à nouvel ordre. Les activités sont déplacées vers le bâtiment C.'
             WHERE titre = 'Maintenance de la salle B201'"
        );
        echo "Annonces de démonstration mises à jour : $updated\n";
    }

    if (tableExists($pdo, 'notifications')) {
        $updated = $pdo->exec(
            "UPDATE notifications
             SET message = 'Nouvelle annonce : Maintenance du bâtiment B'
             WHERE message LIKE '%Maintenance de la salle B201%'"
        );
        echo "Notifications de démonstration mises à jour : $updated\n";
    }

    if (tableExists($pdo, 'schema_migrations')) {
        $statement = $pdo->prepare(
            'INSERT OR IGNORE INTO schema_migrations (version) VALUES (?)'
        );
        $statement->execute(['20261215_002_sans_planning']);
    }

    $pdo->commit();
    $pdo->exec('PRAGMA foreign_keys = ON');

    echo "Migration terminée.\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $pdo->exec('PRAGMA foreign_keys = ON');
    fwrite(STDERR, 'Erreur : ' . $e->getMessage() . "\n");
    exit(1);
}
