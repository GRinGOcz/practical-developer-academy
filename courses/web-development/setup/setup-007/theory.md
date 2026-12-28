## Proč databáze

Objednávky, články nebo uživatele nechceš ukládat do textových souborů. **Databáze** je program, který
data ukládá do tabulek, hledá v nich a hlídá, aby se nerozbila.

## Dvě databáze, které potkáš

| | SQLite | MariaDB / MySQL |
|---|---|---|
| Co to je | knihovna a jeden soubor | služba, která běží na pozadí |
| Instalace | stačí rozšíření `pdo_sqlite` | server a rozšíření `pdo_mysql` |
| Uživatelé a hesla | nemá | má |
| Typické použití | malé aplikace, nástroje | weby s více návštěvníky |

**MariaDB** vychází z MySQL a pro kurz se chovají stejně.

## Účet root a účet aplikace

`root` smí v databázi všechno. Aplikace proto dostává **vlastního uživatele** s právy jen ke své
databázi. Když ji někdo napadne, nedostane se dál.

## PDO

**PDO** je jednotný způsob, jak se PHP ptá databáze. Spojení popisuje řetězec **DSN**:

```text
mysql:host=localhost;dbname=cvicna;charset=utf8mb4
sqlite:/cesta/k/souboru.sqlite
```

SQL, tedy jazyk dotazů, se naučíš v modulu 04.

## Kam s heslem

Heslo nikdy nepatří do složky webu ani do Gitu. V této lekci ho máš jen v pokusném skriptu ve své
pracovní složce.
