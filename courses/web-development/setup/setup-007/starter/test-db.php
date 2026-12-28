<?php

// Ověření spojení s cvičnou databází. Spouští se jen v terminálu: php test-db.php
// Heslo sem doplň jen lokálně a soubor nikdy nedávej do složky webu.
$password = 'DOPLN_HESLO';

$pdo = new PDO('mysql:host=localhost;dbname=cvicna;charset=utf8mb4', 'cvicny', $password);
echo 'Připojeno: ', $pdo->query('SELECT VERSION()')->fetchColumn(), "\n";
