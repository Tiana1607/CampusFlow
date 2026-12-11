<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Ce script ne peut être lancé qu'en ligne de commande.");
}

$dbFile     = __DIR__ . '/database.sqlite';
$schemaFile = __DIR__ . '/schema.sql';
$seedFile   = __DIR__ . '/seed.sql';

const DEFAULT_PASSWORD = 'password123';

foreach ([$schemaFile, $seedFile] as $file) {
    if (!is_file($file)) {
        fwrite(STDERR, "Fichier introuvable : $file\n");
        exit(1);
    }
}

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

    $pdo->exec(file_get_contents($schemaFile));
    echo "Schéma créé.\n";

    $hash = password_hash(DEFAULT_PASSWORD, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare(
        'INSERT INTO users
            (nom, prenom, email, mot_de_passe_hash, role, groupe, actif, statut, peut_gerer_planning)
         VALUES
            (:nom, :prenom, :email, :hash, :role, :groupe, :actif, :statut, :planning)'
    );

    $users = [
        ['Admin',       'Alice', 'admin@campusflow.test',       'admin',       null,    1, 'approuve',   0],
        ['Responsable', 'Rado',  'responsable@campusflow.test', 'responsable', null,    1, 'approuve',   1],
        ['Rakoto',      'Hery',  'etudiant1@campusflow.test',   'etudiant',    'L2-G1', 1, 'approuve',   0],
        ['Rasoa',       'Miora', 'etudiant2@campusflow.test',   'etudiant',    'L2-G1', 1, 'approuve',   0],
        ['Attente',     'Nina',  'enattente@campusflow.test',   'etudiant',    null,    0, 'en_attente', 0],
    ];

    foreach ($users as [$nom, $prenom, $email, $role, $groupe, $actif, $statut, $planning]) {
        $stmt->execute([
            ':nom'      => $nom,
            ':prenom'   => $prenom,
            ':email'    => $email,
            ':hash'     => $hash,
            ':role'     => $role,
            ':groupe'   => $groupe,
            ':actif'    => $actif,
            ':statut'   => $statut,
            ':planning' => $planning,
        ]);
    }
    echo "Utilisateurs de test créés.\n";

    // Comptes de démo déjà approuvés = e-mail considéré comme vérifié
    $pdo->exec(
        "UPDATE users
         SET email_verified_at = created_at
         WHERE statut = 'approuve' AND email_verified_at IS NULL"
    );

    // Le compte de démonstration « en attente » a déjà confirmé son e-mail :
    // cela permet de tester l'approbation manuelle par un administrateur.
    $pdo->exec(
        "UPDATE users
         SET email_verified_at = created_at
         WHERE statut = 'en_attente' AND email_verified_at IS NULL"
    );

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
foreach ($users as [, , $email, $role, , , $statut]) {
    echo "  - $role ($statut) : $email\n";
}
