# Practical Developer Academy (P.D.A.)

Lokální offline výuka webového vývoje. *Learn by building.*

## Stav

Hotové jsou **fáze 1 až 3 a začátek fáze 4**: osnova 200 lekcí, z toho jedenáct připravených (celý
modul 00 a 001), pracovní složka, pokrok, automatická kontrola řešení a volba operačního systému, podle které se
v lekcích zobrazují příkazy. Ostatní lekce jsou zatím jen v osnově. Kontrola umí jeden profil,
`php-basic` (jedna PHP stránka bez databáze a sítě).

Postupy v lekci 00.02 jsou ověřené pro rodiny APT, pacman, DNF, Zypper, pro macOS 15 (v CI) a pro
Windows (v CI na Windows Server, ne na Windows 11). Instalace Apache a PHP v lekci 00.03 je ověřená v kontejnerech
Linuxu (bez systemd a SELinux). Postupy 00.03 pro Windows (XAMPP) a Mac s Apple Silicon (Homebrew) prošly v CI. Pro Mac s
procesorem Intel postup 00.03 není. Lekce 00.04 až 00.07 jsou ověřené v kontejnerech Linuxu jako jedna
navazující cesta. Postupy 00.04 a 00.05 pro Windows a Mac s Apple Silicon prošly v CI, pro 00.06, 00.07 a 00.10 zatím nejsou, pro 00.08 a 00.09 prošly v CI. Pro Alpine a Void postup není, student dostane jen společný výklad.

| Ověřeno | Neověřeno |
|---|---|
| Linux (CachyOS, x86-64): instalace, kontrola řešení, export, odinstalace | instalace a kontrola v Dockeru na Windows a macOS |
| CI: instalace s přibaleným PHP a celá kontrola řešení na Ubuntu x86-64 a ARM64 | spuštění runneru na pozadí na Windows a macOS |
| CI: testy PHP 8.4 a 8.5 a příprava přibaleného PHP na Linuxu (x86-64, ARM64), Windows (x86-64) a macOS (Intel, Apple Silicon) | Windows ARM64, ostatní distribuce, rootless Docker |
| Záložka Testy v Chromiu (desktop, 360 px) | ostatní prohlížeče |

Výsledky CI jsou na GitHubu v záložce Actions. CI na Windows a macOS nemá Docker pro linuxové
kontejnery, zkouší tam jen PHP kód a přípravu PHP. Windows EXE instalátor chybí.

## Instalace

Je potřeba mít **Docker s Compose v2**. PHP mít nemusíte: když na počítači není PHP 8.4.1+
s rozšířeními dom, mbstring a tokenizer, instalátor se zeptá a stáhne samostatné PHP do složky
`runtime/`. Do systému ho neinstaluje a stažený soubor ověří kontrolním součtem. První instalace stahuje
obrazy a knihovny, takže potřebuje internet. Potom aplikace běží offline.

Bez internetu lze archiv PHP předem uložit do `installer/runtime/` (názvy a součty jsou v
`installer/common/php-runtime.txt`). Linuxové a macOS binárky pocházejí z
[static-php-cli](https://static-php.dev), jiného projektu než PHP, který součty nezveřejňuje. Součty
v repozitáři proto jen zaručují, že dostanete stejný soubor jako autor. Na Windows se stahuje oficiální
PHP, které potřebuje Microsoft Visual C++ Redistributable, a na ARM64 běží v emulaci.

| Systém | Příkaz z adresáře projektu |
|---|---|
| Linux | `sh installer/linux/install.sh` |
| macOS | `sh installer/macos/install.sh` nebo dvojklik na `installer/macos/Install.command` |
| Windows | `powershell -ExecutionPolicy Bypass -File installer\windows\install.ps1` |

Instalátor vypíše adresu, standardně <http://127.0.0.1:8080>. Když je port obsazený, vybere další volný
a zapíše ho do `.env`.

## Ovládání

Ve složce akademie. Na Windows pište `.\pda` místo `./pda`.

| Příkaz | Co dělá |
|---|---|
| `./pda start` | spustí aplikaci a runner |
| `./pda open` | spustí je a otevře prohlížeč |
| `./pda stop` | zastaví je |
| `./pda status` | ukáže stav kontejneru a runneru |
| `./pda update` | sestaví aplikaci z aktuálních souborů |
| `./pda diagnostics` | zkontroluje prostředí a běžící aplikaci |
| `./pda serve <lekce>` | cvičný server nad nejnovější pracovní složkou lekce na <http://127.0.0.1:8000>; kód běží přímo na počítači, jen pro vlastní kód |
| `./pda export [soubor]` | uloží pokrok a historii kontrol do JSON |
| `./pda import <soubor>` | doplní z exportu pokrok, který tu chybí |
| `./pda uninstall` | odstraní aplikaci, **data zůstanou** |
| `./pda uninstall --delete-data` | smaže i data, po potvrzení |

Na počítači může být jedna instalace akademie. Z jiné složky se nespustí, nezastaví ani nesmaže; novou verzi
rozbalte přes stávající, nebo nejdřív starou odinstalujte a zkopírujte soubor `.env` a složku `workspace`.

Zavření prohlížeče aplikaci nezastaví. Po restartu počítače se aplikace spustí znovu s Dockerem, **runner
ne**: spusťte `./pda start` nebo použijte zástupce akademie.

## Kontrola řešení

Tlačítko „Zkontrolovat řešení“ v záložce Testy zařadí požadavek do fronty. Vyzvedne si ho **runner**,
program běžící na vašem počítači mimo aplikaci. Zkopíruje pracovní složku a kopii spustí v dočasném
kontejneru bez sítě, jen pro čtení, bez oprávnění a s limity paměti, procesů a času. Webová aplikace váš
kód nespouští a k Dockeru nemá přístup. Podrobnosti a omezení jsou v
[ADR 0003](docs/adr/0003-runner.md).

## Varianty podle systému

Profily systémů jsou v `courses/environments.json`. Lekce je jmenuje v `lesson.json` pod `variants`
(ID profilu, `family:apt` nebo `os:linux`). Vybere se nejpřesnější varianta se stavem `ready`; ta musí
mít datum, prostředí ověření a zdroj. Příkazy se nikdy nespouštějí z aplikace, student je kopíruje.

## Konfigurátor serveru

Stránka **Konfigurátor serveru** (`/server`) složí postup pro vlastní Apache s PHP a volitelně MariaDB.
Jen ukazuje příkazy, nic nespouští. Část s Apache a PHP bere z lekce 00.03, databázi z lekce 00.07. MariaDB je ověřená v kontejnerech Linuxu (bez systemd a
SELinux), pro Windows a macOS zatím ověřený postup databáze není.

## Pracovní složka

Tvůj kód je v adresáři `workspace/` (cesta je v `.env` jako `PDA_WORKSPACE_DIR`). Lekce ho vytvoří ze
starteru a existující soubory nikdy nepřepíše. Odinstalace ho nemaže, ani s `--delete-data`. Zálohuj si
ho jako běžnou složku, v Gitu akademie není.

## Data a zálohy

Pokrok je v Docker volume `pda_data`. Před migrací databáze se uvnitř volume uloží záloha do
`backups/`. `./pda export` uloží pokrok do čitelného JSON souboru a `./pda import <soubor>` ho
doplní do jiné instalace. Import nic nepřepisuje: přidá chybějící lekce, nápovědy a kontroly,
nedokončenou lekci může označit za dokončenou, a otázky a kontrolní seznam převezme jen u lekcí,
kde tu žádné nejsou. Před zápisem zazálohuje databázi do `backups/`. Vlastní kód z `workspace/`
v exportu není a import na pracovní složky nesahá.

## Když něco nefunguje

1. `./pda diagnostics` řekne, která podmínka chybí.
2. `docker compose logs app` ukáže log aplikace.
3. „Port používá jiný program“: změňte `PDA_PORT` v souboru `.env` a spusťte `./pda start`.
4. Kontrola hlásí, že runner neběží: `./pda start`, jeho log je v `storage/logs/runner.log`.

## Vývoj

```sh
composer install
composer check                 # PHPCS, PHPStan (úroveň 8), PHPUnit
php bin/catalog validate       # kontrola manifestů kurzu
PDA_DOCKER_TESTS=1 composer test   # navíc bezpečnostní testy se skutečným kontejnerem
php tests/E2E/run.php          # celý průchod, jen nad instalací na vyhození (zapisuje pokrok)
```

Bez Dockeru:

```sh
php bin/migrate
php bin/catalog sync
php -S 127.0.0.1:8080 -t public public/index.php
```

Po změně obsahu nebo kódu v Dockeru spusťte `./pda update`.

Konfigurace přes proměnné prostředí: `PDA_APP_ENV` (`production`/`development`), `PDA_STORAGE_DIR`,
`PDA_DB_PATH`, `PDA_CACHE_DIR`, `PDA_LOG_PATH`, `PDA_TIMEZONE`, `PDA_WORKSPACE_DIR`; pro Compose v `.env`
`PDA_PORT`, `PDA_WORKSPACE_DIR`, `PDA_UID` a `PDA_GID` (doplní je instalátor).

### Přidání lekce do katalogu

Osnova je v `courses/web-development/course.json`. Lekce se stavem `ready` musí mít `path` k adresáři
s `lesson.json`, soubory `theory`, `examples`, `assignment`, `hints` (alespoň dva nadpisy `##`),
`summary`, podle pravidel dokončení i `quiz`, `checklist`, `starter/` a testy (`runner` v `lesson.json`,
případy v `tests/cases.json`). Vzorem je lekce
`fundamentals/01-php-basics/web-001`, pravidla vynucuje `app/Learning/LessonReader.php`. Ukázka `php`
následovaná blokem `output` se v testech spustí a výstup se porovná.
