# ADR 0001 – základ aplikace (fáze 1)

Stav: přijato 2026-12-27. Doplňuje PROJECT_SPEC.md, nemění závazný stack.

## Rozhodnutí

- **Kontejner `php:8.4-apache`**, běží jako `www-data` na portu 8080, root FS jen pro čtení, bez capabilities.
  Obrazy jsou připnuté multi-arch digestem. 8.4 je minimální podporovaná verze, takže ji provoz ověřuje.
- **Katalog se čte z SQLite**, do které se zapisuje jen kompletně validovaný manifest (`bin/catalog sync`).
  Vadný manifest proto nepřepíše poslední platný. Odstraněné lekce se archivují, nemažou.
- **Vlastní validátor manifestu** místo knihovny pro JSON Schema: kontroluje i cesty, symlinky a cykly.
- **Instalační kód nepotřebuje Composer** (`installer/common`), protože hostitel nemá adresář `vendor`.
- **Data** jsou v Docker volume `pda_data`, odděleně od kódu v image.

## Důsledky a otevřené body

- Záloha před migrací leží ve stejném volume. Chrání před vadnou migrací, ne před ztrátou volume.
- Hostitel zatím musí mít PHP 8.4.1+. Specifikace (§ 7.3) to od instalátoru nevyžaduje po studentovi;
  způsob přibalení runtime a nástroj pro Windows EXE je potřeba rozhodnout.
- Návrh runneru dostane vlastní ADR před fází 3.
