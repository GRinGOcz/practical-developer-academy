## Server je tvůj

Máš Apache, PHP, databázi a umíš najít chybu. Teď to dej dohromady tak, aby to přežilo restart a aby ses
k tomu uměl(a) za měsíc vrátit.

## Hotová stránka a databáze

Kód ani SQL psát nemusíš, programování začíná v modulu 01 a SQL v modulu 04. Ve starteru máš:

| Soubor | Kam patří | Co dělá |
|---|---|---|
| `index.php` | `dilna-web/public` | vypíše služby z databáze |
| `db.php` | `dilna-web`, o úroveň výš | přihlášení k databázi, přepiš jen heslo |
| `schema.sql` | zůstává v pracovní složce | založí tabulku se třemi službami |

Tabulku založíš příkazem spuštěným v pracovní složce. Zeptá se na heslo uživatele `cvicny`:

```text
mariadb -u cvicny -p cvicna < schema.sql
```

Znak `<` předá programu obsah souboru, jako bys ho napsal(a) na klávesnici.

## Bez databázového serveru: SQLite

Když nemáš MariaDB (na Windows a macOS zatím chybí ověřený postup její instalace), použij **SQLite**: databáze
je jeden soubor a nic dalšího se nespouští. Potřebuješ rozšíření `pdo_sqlite` z lekce 00.04.

1. Do `dilna-web` zkopíruj `sqlite.php` a `db.php` a v `db.php` použij řádek pro SQLite z jeho komentáře.
2. V té složce spusť `php sqlite.php`. Na Windows s XAMPP `C:\xampp\php\php.exe sqlite.php`.
3. **Záloha** je kopie souboru `data.sqlite` do složky se zálohami, **obnova** jeho zkopírování zpět.

## Start a stop

Služby nemusí běžet pořád. Napiš si, jak je spustit a zastavit.

## Dokumentace

Poznámka pro budoucí já: co je nainstalované, kde leží web a nastavení, na kterých portech služby
poslouchají a jak se spouštějí. **Hesla do ní nepiš.**

## Záloha a obnova

Záloha, kterou jsi nikdy nezkusil(a) obnovit, není ověřená. Patří do ní:

- **databáze**: výpis do souboru `.sql` (ten obsahuje příkazy, kterými se tabulky znovu vytvoří),
- **soubory webu**,
- **nastavení**, které jsi změnil(a).

Záloha na stejném disku neochrání před poruchou disku, proto ji zkopíruj i jinam.
