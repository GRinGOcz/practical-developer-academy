<?php

// Hotová stránka závěrečného projektu. Tvým úkolem je server a databáze, tento kód neupravuj.
// db.php patří o úroveň výš, mimo složku public, protože obsahuje heslo.
$db = require __DIR__ . '/../db.php';
$pdo = new PDO($db['dsn'], $db['user'], $db['password']);
$services = $pdo->query('SELECT name, price FROM services ORDER BY id');
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="utf-8">
    <title>Služby řemeslníka</title>
</head>
<body>
    <h1>Naše služby</h1>
    <ul>
<?php foreach ($services as $service) { ?>
        <li><?= htmlspecialchars($service['name']) ?>: <?= htmlspecialchars((string) $service['price']) ?> Kč</li>
<?php } ?>
    </ul>
</body>
</html>
