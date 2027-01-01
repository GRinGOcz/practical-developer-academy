<?php

// Jen pro postup se SQLite (bez databázového serveru). Zkopíruj do dilna-web vedle db.php.
//   php sqlite.php            založí data.sqlite se službami
//   php sqlite.php delete 2   smaže službu s id 2, na zkoušku obnovy
$pdo = new PDO('sqlite:' . __DIR__ . '/data.sqlite');
$pdo->exec('CREATE TABLE IF NOT EXISTS services (id INTEGER PRIMARY KEY, name TEXT NOT NULL, price INTEGER NOT NULL)');

if (($argv[1] ?? '') === 'delete') {
    $pdo->prepare('DELETE FROM services WHERE id = ?')->execute([(int) ($argv[2] ?? 0)]);
    exit("Smazáno.\n");
}

// Novou službu přidáš dalším řádkem s novým číslem a dalším spuštěním.
$services = [
    [1, 'Oprava kapajícího kohoutku', 450],
    [2, 'Výměna zámku', 700],
    [3, 'Montáž police', 300],
];
$insert = $pdo->prepare('INSERT OR IGNORE INTO services (id, name, price) VALUES (?, ?, ?)');
foreach ($services as $service) {
    $insert->execute($service);
}
echo "Databáze je připravená.\n";
