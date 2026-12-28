## Ukázka: tři hlášky a co znamenají

```text
PHP Parse error: syntax error, unexpected token "echo" in /var/www/web/index.php on line 7
```

Chyba zápisu. Obvykle chybí středník na řádku **před** uvedeným.

```text
PHP Warning: Undefined variable $totl in /var/www/web/index.php on line 12
```

Proměnná neexistuje, tady překlep místo `$total`.

```text
PHP Fatal error: Uncaught Error: Failed opening required '/var/www/web/udaje.php'
```

Soubor, který kód načítá, na tom místě není. Zkontroluj název i velikost písmen.
