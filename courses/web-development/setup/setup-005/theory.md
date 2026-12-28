## Server už máš, teď mu porozumíš

V lekci 00.03 jsi Apache nainstaloval(a) a spustil(a). Teď mu změníš, **odkud** vydává stránky.

## Konfigurační soubory

Nastavení Apache jsou obyčejné textové soubory složené z **direktiv**: jméno a hodnota na řádku.

| Direktiva | Co říká |
|---|---|
| `Listen` | na jaké adrese a portu čekat |
| `DocumentRoot` | ze které složky vydávat soubory |
| `<Directory>` | co se v dané složce smí |
| `LoadModule` | který modul zapnout |
| `DirectoryIndex` | který soubor vydat, když adresa končí složkou |

## Moduly

Apache je stavebnice. **Modul** přidává schopnost: obsluhu PHP, šifrování, přepisování adres. Zbytečné
moduly zapnuté nemají být.

## Start, stop, restart, reload

- **restart** server zastaví a spustí; nové nastavení se určitě načte, na chvíli neodpovídá,
- **reload** jen znovu načte nastavení, spojení nepřeruší,
- před oběma zkontroluj **syntaxi**. S chybou v konfiguraci by po restartu nenaběhl.

## Vlastní složka webu

Každý projekt patří do své složky. Apache ji musí umět číst, ty do ní psát. Složka v tvém domovském
adresáři se na to nehodí: server do něj často nesmí, proto ji zakládáme mezi ostatními weby.
