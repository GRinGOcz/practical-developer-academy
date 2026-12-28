## Zakázka: firemní vizitka na vlastním serveru

Řemeslník chce stránku se seznamem služeb, které si bude sám měnit v databázi.

## Požadavky

1. Web běží na tvém serveru na `http://dilna.test:8008/`.
2. Služby s cenami jsou v tabulce databáze `cvicna`, stránka je z ní čte přes PDO.
3. Heslo je v souboru mimo složku `public`.
4. Všechny texty z databáze jsou vypsané přes `htmlspecialchars()`.
5. V `dokumentace.md` je popsáno nastavení, spuštění, zastavení, záloha a obnova.
6. Po restartu počítače web znovu spustíš podle své dokumentace.
7. Smažeš jeden řádek z tabulky a obnovíš ho ze zálohy.

Na Windows a macOS ověřený postup pro databázi zatím chybí.
