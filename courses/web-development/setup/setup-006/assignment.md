## Zakázka: stejný web na druhém serveru

## Požadavky

1. Nginx poslouchá na `127.0.0.1:8009` a ukazuje stejnou složku jako Apache.
2. Na stránce je vidět hodnota `PHP_SAPI`.
3. Stejná stránka na portu 8008 a 8009 běží zároveň. Zapiš si, čím se liší.
4. Neexistující adresa na Nginx vrátí 404.
5. Zastav PHP-FPM, obnov stránku a najdi, jakou chybu Nginx vrátí. Potom službu zase spusť.

Na Windows a macOS postup pro tuto lekci zatím chybí. Lekci tam přeskoč a pokračuj další.
