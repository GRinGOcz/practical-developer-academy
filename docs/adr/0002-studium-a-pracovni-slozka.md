# ADR 0002 – studijní průchod a pracovní složka (fáze 2)

Stav: přijato 2026-12-27.

## Rozhodnutí

- **Formuláře bez API.** Studijní akce jsou obyčejné POST formuláře s přesměrováním 303, fungují i bez
  JavaScriptu. Specifikace uvádí cesty `/api/v1/...` jako návrh, JSON API přijde s testovacími joby.
- **CSRF** chrání tajný klíč instalace vložený do formuláře a kontrola hlavičky `Origin`. Cookie se
  nepoužívá, protože ji na `localhost` sdílejí všechny porty, tedy i studentovy cvičné servery.
- **Obsah se čte ze souborů** a při zobrazení prochází stejnou kontrolou (`LessonReader`) jako při importu.
- **Kontejner běží pod UID a GID studenta** (`PDA_UID`, `PDA_GID` v `.env`), aby mu soubory v pracovní
  složce patřily. Krátká služba `init` předá tomuto uživateli datový volume.
- **Pracovní složka** se kopíruje do dočasného adresáře a přejmenuje. Existující soubory se nepřepisují,
  nová kopie vzniká vedle (`web-001-2`).

## Otevřené body

- Rootless Docker a macOS s nastaveným UID nejsou vyzkoušené.
- Pokud se `docker compose up` spustí bez instalátoru a bez existující složky `workspace`, skončí chybou.
