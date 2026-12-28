## Soubor hosts nejde upravit

Je to systémový soubor. Na Linuxu a macOS potřebuje `sudo`, na Windows terminál spuštěný jako správce.

## Chyba 500 po zkopírování

Zkontroluj, že `firma.php` leží o úroveň nad `public` a že vrací pole s klíčem `name`.

## APP_ENV je prázdné

Řádek `SetEnv` musí být uvnitř bloku toho webu a server se musí restartovat.
