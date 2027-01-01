## Zakázka: firemní vizitka na vlastním serveru

Řemeslník chce stránku se seznamem služeb, které si bude sám měnit v databázi.

Hotové `index.php`, `db.php` a `schema.sql` máš ve starteru. Tvým úkolem je server, databáze,
dokumentace a záloha, ne programování.

## Požadavky

1. Web běží na tvém serveru na `http://dilna.test:8008/`.
2. Soubor `schema.sql` založil v databázi `cvicna` tabulku služeb a stránka je ukazuje. Bez MariaDB to samé
   udělá `sqlite.php` se SQLite.
3. Soubor `db.php` s tvým heslem (u SQLite i soubor s databází) leží mimo složku `public`.
4. Službu, kterou v databázi přidáš nebo přejmenuješ, stránka po obnovení ukáže.
5. V `dokumentace.md` je popsáno nastavení, spuštění, zastavení, záloha a obnova.
6. Po restartu počítače web znovu spustíš podle své dokumentace.
7. Smažeš jeden řádek z tabulky a obnovíš ho ze zálohy.

Na Windows a macOS ověřený postup instalace MariaDB zatím chybí, použij tam SQLite podle teorie.
