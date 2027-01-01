## Jedno PHP, více vchodů

V minulé lekci PHP pracovalo pro webový server. Stejný jazyk ale umíš spustit i sám z terminálu. Způsobu,
jakým PHP běží, se říká **SAPI** (rozhraní mezi PHP a tím, kdo ho volá):

| SAPI | Kdo PHP spouští | K čemu |
|---|---|---|
| `cli` | ty v terminálu | skripty, nástroje, údržba |
| `apache2handler` | modul uvnitř Apache | webové stránky |
| `fpm-fcgi` | služba PHP-FPM | webové stránky, obvykle s Nginx |
| `cli-server` | `php -S` | zkoušení na vlastním počítači |

## Nastavení se může lišit

Chování PHP řídí soubor `php.ini`. **Terminál a webový server ho často čtou z různého místa.** Když
skript v terminálu funguje a na webu ne, bývá to právě tím. Příkaz `php --ini` ukáže, co čte terminál.

## Rozšíření

**Rozšíření** přidává PHP schopnosti. Kurz bude potřebovat:

- `mbstring`: správná práce s textem s háčky a čárkami,
- `PDO`: jednotný přístup k databázím,
- `pdo_sqlite` a `pdo_mysql`: ovladače pro konkrétní databáze.

## Zápis, který budeš potřebovat

PHP a jeho proměnné se učí až od lekce 001. Tady stačí tři věci, ukázané na jiném rozšíření:

```php
<?php
echo 'Verze: ', PHP_VERSION, "\n";

if (extension_loaded('curl')) {
    echo "curl: zapnuté\n";
} else {
    echo "curl: vypnuté\n";
}
```

- `echo` vypíše text. Části se oddělují čárkou, `\n` uvnitř dvojitých uvozovek je konec řádku.
- `PHP_VERSION` je **konstanta**: hodnota se jménem, píše se bez dolaru.
- `extension_loaded('curl')` se zeptá, jestli je rozšíření zapnuté. `if` spustí první blok, když ano, a
  `else` druhý, když ne. Samotné `echo` odpovědi „ne“ by nevypsalo nic.

## Vestavěný server

`php -S 127.0.0.1:8000` spustí v aktuální složce jednoduchý server. Je pohodlný na zkoušení, ale
obsluhuje málo požadavků naráz a nemá ochrany skutečného serveru. **Do produkce nepatří.**

## Composer

**Composer** stahuje do projektu cizí knihovny. Teď ho nepotřebuješ, přijde v modulu 03.
