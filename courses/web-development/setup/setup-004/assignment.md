## Zakázka: zjisti, co tvoje PHP umí

Než na počítač nasadíš web zákazníka, potřebuješ vědět, jaké PHP na něm je.

## Požadavky

1. Uprav `info.php` ve své pracovní složce: vypíše verzi PHP, hodnotu `PHP_SAPI` a u `mbstring` a
   `pdo_sqlite`, jestli jsou zapnuté.
2. Spusť ho v terminálu příkazem `php info.php`.
3. Potom v téže složce spusť `php -S 127.0.0.1:8000` a otevři <http://127.0.0.1:8000/info.php>.
4. Porovnej, co se v terminálu a v prohlížeči liší, a vysvětli proč.
