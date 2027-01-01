## Stránka hlásí chybu připojení

Běží MariaDB? Sedí jméno databáze, uživatel a heslo?

## Jak přidám nebo změním službu

Spusť `mariadb -u cvicny -p cvicna` a napiš třeba
`UPDATE services SET price = 500 WHERE id = 1;`. Příkazem `exit` skončíš.

## Stránka neukazuje služby

Ověř přímo v databázi, že v tabulce řádky jsou.

## Po restartu nic neběží

Služby se nemusí spouštět samy. Spusť je podle dokumentace.
