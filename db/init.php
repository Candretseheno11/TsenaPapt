<?php
declare(strict_types=1);

/**
 * Crée la base SQLite : schéma + données de démonstration + mots de passe.
 * Usage :  php db/init.php            (première fois)
 *          php db/init.php --fresh    (supprime et recrée la base)
 */

const DEMO_PASSWORD = 'Papeterie2026!';   // mot de passe DE DÉMO, valable uniquement en local

if (!extension_loaded('pdo_sqlite')) {
    fwrite(STDERR, "L'extension pdo_sqlite est absente : activez « extension=pdo_sqlite » dans php.ini.\n");
    exit(1);
}

$dbFile = dirname(__DIR__) . '/data/papeterie.sqlite';
$fresh  = in_array('--fresh', $argv ?? [], true);

if (!is_dir(dirname($dbFile))) {
    mkdir(dirname($dbFile), 0775, true);
}

if (file_exists($dbFile)) {
    if (!$fresh) {
        fwrite(STDERR, "La base existe déjà. Utilisez « php db/init.php --fresh » pour la recréer.\n");
        exit(1);
    }
    foreach ([$dbFile, $dbFile . '-wal', $dbFile . '-shm'] as $file) {
        if (file_exists($file)) {
            unlink($file);
        }
    }
}

$pdo = new PDO('sqlite:' . $dbFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON');
$pdo->exec('PRAGMA journal_mode = WAL');   // lectures et écriture simultanées plus fluides

$pdo->exec(file_get_contents(__DIR__ . '/schema.sql'));
$pdo->exec(file_get_contents(__DIR__ . '/seed.sql'));

$stmt = $pdo->prepare("UPDATE users SET password_hash = :hash WHERE password_hash = '__A_REMPLACER__'");
$stmt->execute([':hash' => password_hash(DEMO_PASSWORD, PASSWORD_DEFAULT)]);

echo "Base créée : data/papeterie.sqlite\n\n";
echo "Comptes de démonstration (mot de passe : " . DEMO_PASSWORD . ")\n";
foreach ($pdo->query('SELECT email, role FROM users ORDER BY id') as $user) {
    printf("  %-32s %s\n", $user['email'], $user['role']);
}
foreach (['customers', 'products', 'orders', 'order_lines'] as $table) {
    printf("%-12s : %d lignes\n", $table, (int) $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn());
}
