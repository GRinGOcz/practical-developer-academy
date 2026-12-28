## Ukázka: SQLite pro seznam přání

Bez jakéhokoli serveru, jiný úkol než tvůj:

```php
<?php
$pdo = new PDO('sqlite:' . __DIR__ . '/prani.sqlite');
$pdo->exec('CREATE TABLE IF NOT EXISTS wishes (title TEXT)');
$pdo->prepare('INSERT INTO wishes (title) VALUES (?)')->execute(['kolo']);

foreach ($pdo->query('SELECT title FROM wishes') as $row) {
    echo $row['title'], "\n";
}
```

Otazník v `VALUES (?)` je místo pro hodnotu, která se předá zvlášť. Tak se do databáze nikdy nevkládá
text přímo do dotazu.

## Obvyklé chyby

- `Access denied`: jiné jméno nebo heslo.
- `Can't connect` nebo `No such file or directory`: databázová služba neběží.
- `could not find driver`: chybí rozšíření `pdo_mysql`.
