## Zakázka: dva weby na jednom serveru

## Požadavky

1. `http://dilna.test:8008/` a `http://kavarna.test:8008/` ukazují dvě různé stránky.
2. Každý web má složku `public` a údaje o firmě v souboru nad ní.
3. Stránka dílny vypisuje hodnotu `APP_ENV` a časové pásmo PHP (`ini_get('date.timezone')`).
4. Adresa `http://dilna.test:8008/firma.php` vrací 404.
5. Soubor `hosts` i konfiguraci máš zálohované a cizí záznamy zůstaly beze změny.
