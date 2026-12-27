# ADR 0003 – runner, testovací kontejner a přibalené PHP (fáze 3)

Stav: přijato 2026-12-27.

## Rozhodnutí

- **Runner běží na počítači studenta, ne v aplikaci.** Aplikace jen řadí požadavky do fronty. Runner si je
  vyzvedává přes `/internal/runner/*` s tokenem instalace. Požadavky s hlavičkou `Origin` (z prohlížeče)
  API odmítá. Runner databázi neotevírá.
- **Žádný příkaz ani cesta od klienta.** Lekce vybírá profil a kontroly z pevného seznamu
  (`app/Testing/Suite.php`). Runner čte sadu testů ze svého adresáře `courses/` a kontroluje, že má stejnou
  verzi obsahu jako aplikace.
- **Snímek místo živé složky.** Kopie vynechává `.git` a `.env*`, odmítá odkazy a junctions a má limit
  počtu a velikosti souborů. Její otisk runner posílá v prvním heartbeatu; specifikace navrhovala
  samostatný endpoint `/snapshot`.
- **Kontejner:** bez sítě, kořen i snímek jen pro čtení, uživatel 65534, bez capabilities,
  `no-new-privileges`, 1 CPU, 256 MB, 64 procesů, limit času a výstupu hlídá i runner. Obraz je připnutý
  digestem.
- **Hodnotí se mimo kontejner.** Studentův kód vrací jen text stránky, rozhodnutí prošlo/neprošlo dělá
  runner a server. Chyba prostředí a překročení času se neukazují jako neúspěch studenta.
- **Přibalené PHP** se použije, jen když systémové nevyhovuje. Verze a součty jsou v
  `installer/common/php-runtime.txt`, stahuje se po souhlasu.

## Omezení

- Kontrola není ochrana proti podvádění: kdo chce, může stránku napsat tak, aby testy obelstil.
- Token je v `.env` čitelný pro uživatele počítače a pro procesy běžící pod ním.
- Kontejner sdílí jádro s hostem (na Windows a macOS s virtuálním strojem Dockeru).
- Runner se po restartu počítače sám nespustí.
- Linuxové a macOS PHP staví třetí strana (static-php-cli) bez zveřejněných součtů; starší verze mohou ze
  serveru zmizet. Verze se musí ručně aktualizovat.
- Runner na Windows a macOS zatím neběžel nad skutečným Dockerem.
