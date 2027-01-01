<?php

// Přihlášení k databázi. Přepiš jen heslo na to, které máš z lekce 00.07.
// Se SQLite místo MariaDB nahraď celé pole tímto:
//   return ['dsn' => 'sqlite:' . __DIR__ . '/data.sqlite', 'user' => null, 'password' => null];
return [
    'dsn' => 'mysql:host=localhost;dbname=cvicna;charset=utf8mb4',
    'user' => 'cvicny',
    'password' => 'ZMENTE_HESLO',
];
