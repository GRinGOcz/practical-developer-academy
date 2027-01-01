---
name: nova-lekce
description: Připraví novou lekci akademie od zadání přes ověření v kontejneru až po commit. Použij, když má vzniknout nebo se dopsat lekce (například "udělej lekci 002").
argument-hint: "[číslo lekce, např. 002]"
model: sonnet
---

# Nová lekce

Lekce: $ARGUMENTS. Když číslo chybí, vezmi první `planned` lekci v pořadí a řekni, kterou.

## Vzory

Postup a pravidla jsou v `CLAUDE.md`, části 6 a 10. Před psaním si vzory přečti.

- `courses/web-development/fundamentals/01-php-basics/web-001`: lekce s kódem a automatickou kontrolou.
- `courses/web-development/setup/setup-009` a `tests/Integration/DebuggingLessonTest.php`: postupy podle systému a test, že starter neprojde a opravená verze ano.

## 1. Zadání

Najdi lekci v `CURRICULUM.md` a `courses/web-development/course.json`. Přečti předchozí lekce, ať víš, co už student zná. Než začneš psát, napiš uživateli v pár větách: co se lekce učí, jaké bude zadání (reálný webový úkol), co zkontroluje test a co jen kontrolní seznam.

Když zadání potřebuje něco, co kontrola neumí (databáze, HTTP požadavky, PHPUnit; umí jen `php-basic` a kontroly z `app/Testing/Suite.php::CHECKS`), zeptej se. Nový profil nebo kontrola je změna aplikace.

## 2. Obsah

Soubory a kroky podle `CLAUDE.md` části 10, "Přidání lekce". Navíc:

- Ukázky řeší jiný problém než zadání.
- Starter, nápovědy ani žádný soubor lekce neobsahuje řešení zadání.
- Každý nový pojem vysvětli při prvním použití.
- Ukázka s očekávaným výstupem je dvojice bloků `php` + `output`.

## 3. Test

U lekce s kontrolou napiš `tests/Integration/<Název>LessonTest.php` podle vzoru: starter neprojde, řešení projde. Řešení existuje jen v testu.

## 4. Ověření lokálně

```sh
composer check
php bin/catalog validate
```

## 5. Ověření v kontejneru

Lekce s automatickou kontrolou (potřebuje Docker a obraz z `DockerSandbox::IMAGE`, ten stáhne `./pda update`):

```sh
php .claude/skills/nova-lekce/check.php <složka lekce>                  # starter: musí NEPROJÍT
php .claude/skills/nova-lekce/check.php <složka lekce> <složka řešení>  # řešení: musí PROJÍT
```

Složku s řešením vytvoř přes `mktemp -d` mimo repozitář a po ověření ji smaž.

Lekce s instalačními postupy: příkazy z každé varianty spusť tak, jak jsou napsané, v jednorázových kontejnerech Debian, Ubuntu, Fedora, openSUSE a Arch. Kontejnery nemají systemd ani SELinux, napiš to do `verifiedOn`. `ready` dostane jen varianta, která opravdu prošla. Windows a macOS zůstávají `planned`, dokud neprojdou ve workflow `Lessons` (doplň je do `tests/E2E/setup003.ps1` a `.sh`).

Nakonec `./pda update` a projdi lekci na `http://127.0.0.1:8080`.

## 6. Audit a commit

1. Navrhni spustit `/audit-lekce <číslo>` a oprav, co uživatel vybere.
2. Aktualizuj `docs/PLAN.md` a `README.md`.
3. Zkontroluj `git status`, ať commit neobsahuje cizí soubory.
4. Shrň, co je ověřené a co ne, a zeptej se, jestli commitnout. Commit jen po souhlasu, `git push` dělá uživatel.
