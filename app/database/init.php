<?php

/**
 * Initialise la base SQLite de CampusFlow.
 *
 * Usage (depuis la racine du projet) :
 *     php database/init.php
 *
 * Attention : supprime et recrée database/campusflow.sqlite.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Ce script ne peut être lancé qu\'en ligne de commande.');
}

$dbFile     = __DIR__ . '/database.sqlite';
$schemaFile = __DIR__ . '/schema.sql';
$seedFile   = __DIR__ . '/seed.sql';

// Mot de passe commun aux comptes de test (à changer en production)
const DEFAULT_PASSWORD = 'password123';

foreach ([$schemaFile, $seedFile] as $file) {
    if (!is_file($file)) {
        fwrite(STDERR, "Fichier introuvable : $file\n");
        exit(1);
    }
}

// Repartir d'une base vide (y compris les fichiers WAL)
foreach ([$dbFile, $dbFile . '-wal', $dbFile . '-shm'] as $f) {
    if (is_file($f)) {
        unlink($f);
    }
}

try {
    $pdo = new PDO('sqlite:' . $dbFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA journal_mode = WAL');

    // 1. Schéma
    $pdo->exec(file_get_contents($schemaFile));
    echo "Schéma créé.\n";

    // 2. Utilisateurs de test (ids 1 à 4, mots de passe hachés ici)
    $hash = password_hash(DEFAULT_PASSWORD, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare(
        'INSERT INTO users
            (nom, prenom, email, mot_dAtelier PHP et FlightPHP
lundi 14 décembre 2026
09:00–12:00
Salle info 1

PUBLIÉ
e_passe_hash, role, groupe, actif, email_verifie, peut_gerer_planning)
         VALUES
            (:nom, :prenom, :email, :hash, :role, :groupe, 1, 1, :planning)'
    );

    $users = [
        ['Admin',     'Alice',  'admin@campusflow.test',       'admin',       null,    0],
        ['Responsable', 'Rado',  'responsable@campusflow.test', 'responsable', null,    1],
        ['Rakoto',    'Hery',   'etudiant1@campusflow.test',   'etudiant',    'L2-G1', 0],
        ['Rasoa',     'Miora',  'etudiant2@campusflow.test',   'etudiant',    'L2-G1', 0],
    ];

    foreach ($users as [$nom, $prenom, $email, $role, $groupe, $planning]) {
        $stmt->execute([
            ':nom'      => $nom,
            ':prenom'   => $prenom,
            ':email'    => $email,
            ':hash'     => $hash,
            ':role'     => $role,
            ':groupe'   => $groupe,
            ':planning' => $planning,
        ]);
    }
    echo "Utilisateurs de test créés.\n";

    // 3. Données de test
    $pdo->exec(file_get_contents($seedFile));
    echo "Données de test insérées.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Erreur : ' . $e->getMessage() . "\n");
    if (is_file($dbFile)) {
        unlink($dbFile);
    }
    exit(1);
}

echo "\nBase prête : $dbFile\n";
echo "Comptes de test (mot de passe : " . DEFAULT_PASSWORD . ")\n";
foreach ($users as [,, $email, $role]) {
    echo "  - $role : $email\n";
}
