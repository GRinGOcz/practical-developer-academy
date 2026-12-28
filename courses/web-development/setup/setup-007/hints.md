## Access denied

Heslo ve skriptu se musí shodovat s heslem u `CREATE USER`. Uživatele můžeš smazat příkazem
`DROP USER 'cvicny'@'localhost';` a založit znovu.

## Nelze se připojit

Zkontroluj stav služby `mariadb`.

## could not find driver

PHP v terminálu nemá `pdo_mysql`. Podívej se na `php -m` a na krok s instalací.
