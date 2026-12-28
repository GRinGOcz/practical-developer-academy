<?php

// Účet za objednávku. Stránka je schválně rozbitá, obsahuje několik chyb. Najdi je a oprav.
$prices = require __DIR__ . '/cenyk.php';

$customer = 'Kavárna Na rohu'
$rolls = 30;
$loaves = 5;

$total = $rolls * $prices['rohlik'] + $loaves * $prices['chlebb'];
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="utf-8">
    <title>Objednávka</title>
</head>
<body>
    <h1>Objednávka: <span id="customer"><?= htmlspecialchars($customr) ?></span></h1>
    <p>K úhradě: <span id="order-total"><?= $total ?></span> Kč</p>
</body>
</html>
