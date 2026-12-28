## Stránka se vůbec neotevře

Zkontroluj, že server běží, a že v adrese je `http://127.0.0.1:8008/vizitka/`. Chybu při startu obvykle
prozradí kontrola konfigurace z kroku 2.

## Port 8008 je obsazený

Najdi, co na něm čeká (příkazy na porty jsou v minulé lekci). Můžeš zvolit jiné číslo, ale uprav ho v
konfiguraci i v adrese.

## Místo stránky vidím PHP kód nebo se soubor stáhne

PHP není zapojené. Projdi znovu krok 2 a potom server zastav a spusť.

## 403 Forbidden

Apache nesmí soubor číst, nebo ve složce chybí `index.php`. Nezkoušej to spravit příkazem `chmod 777`.
