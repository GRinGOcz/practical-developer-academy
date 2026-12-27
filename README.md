# Practical Developer Academy (P.D.A.)

Lokální offline výuka webového vývoje. *Learn by building.*

## Stav

Hotový je **základ aplikace (fáze 1)**: přehled, osnova 200 lekcí, databáze, kontrola manifestů a spuštění
v Dockeru. **Žádná lekce zatím nemá obsah** a automatická kontrola řešení (runner) neexistuje.

| Ověřeno | Neověřeno |
|---|---|
| Linux (CachyOS, x86-64): instalace, start, stop, aktualizace, odinstalace | Windows, macOS, ARM64 |
| Testy na PHP 8.4 a 8.5, UI v Chromiu (desktop, 360 px, světlý i tmavý režim) | ostatní prohlížeče, ostatní distribuce |

CI konfigurace je v `.github/workflows/ci.yml`, ale ještě nikdy neběžela. Windows EXE instalátor chybí.

## Instalace

Zatím je potřeba mít na počítači **PHP 8.4.1+** a **Docker s Compose v2**. První instalace stahuje obrazy
a knihovny, takže potřebuje internet. Potom aplikace běží offline.

| Systém | Příkaz z adresáře projektu |
|---|---|
| Linux | `sh installer/linux/install.sh` |
| macOS | `sh installer/macos/install.sh` nebo dvojklik na `installer/macos/Install.command` |
| Windows | `powershell -ExecutionPolicy Bypass -File installer\windows\install.ps1` |

Instalátor vypíše adresu, standardně <http://127.0.0.1:8080>. Když je port obsazený, vybere další volný
a zapíše ho do `.env`.

## Ovládání

| Příkaz | Co dělá |
|---|---|
| `php bin/pda start` | spustí aplikaci |
| `php bin/pda open` | spustí ji a otevře prohlížeč |
| `php bin/pda stop` | zastaví ji |
| `php bin/pda status` | ukáže stav kontejneru |
| `php bin/pda update` | sestaví aplikaci z aktuálních souborů |
| `php bin/diagnostics` | zkontroluje prostředí a běžící aplikaci |
| `php bin/pda uninstall` | odstraní aplikaci, **data zůstanou** |
| `php bin/pda uninstall --delete-data` | smaže i data, po potvrzení |

Zavření prohlížeče aplikaci nezastaví. Po restartu počítače se spustí znovu, pokud se spouští Docker a
aplikaci jste nezastavili příkazem `stop`.

## Data a zálohy

Pokrok je v Docker volume `pda_data`. Před migrací databáze se uvnitř volume uloží záloha do
`backups/`. Export na jiný počítač zatím není.

## Když něco nefunguje

1. `php bin/diagnostics` řekne, která podmínka chybí.
2. `docker compose logs app` ukáže log aplikace.
3. „Port používá jiný program“: změňte `PDA_PORT` v souboru `.env` a spusťte `php bin/pda start`.

## Vývoj

```sh
composer install
composer check                 # PHPCS, PHPStan (úroveň 8), PHPUnit
php bin/catalog validate       # kontrola manifestů kurzu
```

Bez Dockeru:

```sh
php bin/migrate
php bin/catalog sync
php -S 127.0.0.1:8080 -t public public/index.php
```

Po změně obsahu nebo kódu v Dockeru spusťte `php bin/pda update`.

Konfigurace přes proměnné prostředí: `PDA_APP_ENV` (`production`/`development`), `PDA_STORAGE_DIR`,
`PDA_DB_PATH`, `PDA_CACHE_DIR`, `PDA_LOG_PATH`, `PDA_TIMEZONE`; pro Compose `PDA_PORT` v `.env`.

### Přidání lekce do katalogu

Osnova je v `courses/web-development/course.json`. Lekce se stavem `ready` musí mít `path` k adresáři
s `lesson.json` a soubory `theory`, `examples`, `assignment`, `hints`, `summary`
(přesná pravidla kontroluje `app/Learning/CourseLoader.php`; sekce `runner` navíc vyžaduje
`testSuiteVersion`). Zobrazení obsahu lekce přijde ve fázi 2.
