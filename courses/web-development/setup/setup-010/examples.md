## Ukázka: tabulka pro půjčovnu kol

Jiný úkol než tvůj. Tabulku založí správce databáze:

```sql
CREATE TABLE bikes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    price INT NOT NULL
);
INSERT INTO bikes (name, price) VALUES ('Horské kolo', 350);
```

## Jak vypadá řádek dokumentace

```text
Web:       /var/www/dilna-web, veřejná část public/
Adresa:    http://dilna.test:8008/
Spuštění:  viz lekce 00.10, služby apache2 a mariadb
Záloha:    ~/zaloha, obnova databáze z cvicna.sql
```
