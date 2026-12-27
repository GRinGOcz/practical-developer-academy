# Practical Developer Academy (P.D.A.)

Lokální offline výuka webového vývoje. *Learn by building.*

## Stav

Hotový je **základ aplikace a studijní průchod (fáze 1 a 2)**: osnova 200 lekcí a jedna pilotní lekce
(001) s výkladem, ukázkami, zadáním, nápovědami, otázkami, kontrolním seznamem, pokrokem a pracovní
složkou. Ostatní lekce jsou zatím jen v osnově. **Automatická kontrola řešení (runner) neexistuje**,
splnění zadání potvrzuje student sám.

| Ověřeno | Neověřeno |
|---|---|
| Linux (CachyOS, x86-64): instalace, start, stop, aktualizace, odinstalace | instalace a běh v Dockeru na Windows a macOS |
| CI: instalace, diagnostika a odinstalace na Ubuntu x86-64 a ARM64 | ostatní distribuce, rootless Docker |
| CI: testy PHP 8.4 a 8.5 na Linuxu (x86-64, ARM64), Windows (x86-64) a macOS (Intel, Apple Silicon) | Windows ARM64 |
| Celý průchod pilotní lekcí v Chromiu (desktop, 360 px, světlý i tmavý režim) | ostatní prohlížeče |

Výsledky CI jsou na GitHubu v záložce Actions. CI na Windows a macOS zkouší jen PHP kód, ne instalaci.
Windows EXE instalátor chybí.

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

## Pracovní složka

Tvůj kód je v adresáři `workspace/` (cesta je v `.env` jako `PDA_WORKSPACE_DIR`). Lekce ho vytvoří ze
starteru a existující soubory nikdy nepřepíše. Odinstalace ho nemaže, ani s `--delete-data`. Zálohuj si
ho jako běžnou složku, v Gitu akademie není.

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
`PDA_DB_PATH`, `PDA_CACHE_DIR`, `PDA_LOG_PATH`, `PDA_TIMEZONE`, `PDA_WORKSPACE_DIR`; pro Compose v `.env`
`PDA_PORT`, `PDA_WORKSPACE_DIR`, `PDA_UID` a `PDA_GID` (doplní je instalátor).

### Přidání lekce do katalogu

Osnova je v `courses/web-development/course.json`. Lekce se stavem `ready` musí mít `path` k adresáři
s `lesson.json`, soubory `theory`, `examples`, `assignment`, `hints` (alespoň dva nadpisy `##`),
`summary`, podle pravidel dokončení i `quiz`, `checklist` a `starter/`. Vzorem je lekce
`fundamentals/01-php-basics/web-001`, pravidla vynucuje `app/Learning/LessonReader.php`. Ukázka `php`
následovaná blokem `output` se v testech spustí a výstup se porovná.
