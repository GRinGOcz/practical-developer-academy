<?php

// V serveru patří firma.php o úroveň výš, mimo složku public.
$firm = require __DIR__ . '/../firma.php';
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="utf-8">
    <title><?= htmlspecialchars($firm['name']) ?></title>
</head>
<body>
    <h1><?= htmlspecialchars($firm['name']) ?></h1>
    <p>APP_ENV: <?= htmlspecialchars((string) getenv('APP_ENV')) ?></p>
    <p>Časové pásmo PHP: <?= htmlspecialchars((string) ini_get('date.timezone')) ?></p>
</body>
</html>
