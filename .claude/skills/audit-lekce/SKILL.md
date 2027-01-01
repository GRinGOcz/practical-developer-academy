---
name: audit-lekce
description: Zkontroluje jednu hotovou lekci (řešení projde, typické chyby neprojdou, nic nevysvětleného, srozumitelnost pro začátečníka) a zapíše nálezy do docs/audit-XX.md. Nic neopravuje.
argument-hint: "[číslo lekce, např. 001 nebo 00.09]"
model: opus
effort: high
context: fork
---

# Audit lekce

Lekce: $ARGUMENTS. Když číslo chybí, neprováděj audit a vrať, že je potřeba.

Jediný soubor, který v projektu smíš vytvořit nebo změnit, je `docs/audit-XX.md` (XX je číslo lekce, např. `docs/audit-001.md`). Lekci, testy ani aplikaci neopravuj, necommituj. Pomocné soubory dávej do `mktemp -d` mimo repozitář a po sobě je smaž. Na hostiteli nespouštěj instalační příkazy z lekcí.

Složku lekce najdeš přes `courses/web-development/course.json` (`number` → `path`). Přečti všechny její soubory a pravidla v `CLAUDE.md`, částech 6 a 10.

## 1. Vzorové řešení projde

Napiš řešení jen podle zadání a výkladu, bez čtení testu z `tests/Integration`. Pak:

```sh
php .claude/skills/nova-lekce/check.php <složka lekce> <složka s řešením>
```

Když správné řešení neprojde, zjisti, jestli je chyba v zadání, nebo v kontrole. Zkus i jiné rozumné řešení (jiné uvozovky, mezery, pořadí, zápis). Kontrola nemá vynucovat styl, který zadání nežádá.

## 2. Typická chybná řešení neprojdou

Nejdřív spusť nezměněný starter. Potom po jednom chyby, které začátečník skutečně udělá, například: syntaktická chyba, překlep v proměnné, text napsaný přímo do HTML místo proměnné, chybějící escapování, chybějící nebo přejmenovaný prvek, ponechaný zástupný text. Doplň chyby, které plynou z tohoto zadání. Chyba, která projde, je nález. Zkontroluj i to, jestli hlášku u neúspěchu začátečník pochopí a dovede ho k opravě.

Lekce bez automatické kontroly: napiš to do auditu a posuď, jestli jde každý bod kontrolního seznamu objektivně ověřit.

## 3. Nic nevysvětleného

Projdi zadání, starter, ukázky, nápovědy, kvíz a hlášky testů. Každý pojem, funkce, příkaz a syntaxe musí být vysvětlené v této nebo dřívější lekci (pořadí určuje `order`). Dřívější lekce si opravdu otevři, nehádej.

## 4. Pochopí to začátečník

Čti jako člověk, který zná jen předchozí lekce. Hledej skoky v postupu, pojmy bez definice, příkazy bez vysvětlení co a proč, chybějící očekávaný výsledek, nejednoznačné zadání, ukázku, která prozrazuje řešení. Zkontroluj, že tvrzení ve výkladu platí; co ověřit nemůžeš, tak označ.

## Zápis nálezů

```markdown
# Audit lekce XX

Datum: RRRR-MM-DD. Commit: `<git rev-parse --short HEAD>`.

## Co bylo spuštěno
Řešení a chybné varianty s výsledkem každé z nich.

## Nálezy
| # | Závažnost | Soubor | Problém | Proč vadí | Stav |
|---|---|---|---|---|---|

## Neověřeno
Co se nepodařilo zkontrolovat a proč.
```

Závažnost: **kritická** (správné řešení neprojde, soubor prozrazuje řešení, příkaz může poškodit počítač), **vysoká** (chybné řešení projde, věcná chyba ve výkladu), **střední** (nevysvětlený pojem, nejasné zadání), **nízká** (formulace, překlep). Stav nového nálezu je `otevřený`.

Když soubor už existuje, dřívější nálezy nemaž: ověř je a nastav `opravený`, nebo nech `otevřený`. Nálezy bez důkazu nezapisuj.

Na konci vrať počet nálezů podle závažnosti, tři nejdůležitější a cestu k souboru.
