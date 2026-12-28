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
    <!-- Doplň výpis prostředí (APP_ENV) a časového pásma PHP. -->
</body>
</html>
