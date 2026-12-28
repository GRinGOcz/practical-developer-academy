## Proč začínáme tady

Než napíšeš první webovou stránku, potřebuješ vědět, kdo si s kým vlastně povídá. Bez toho vypadají
chyby jako kouzla: „stránka nejde“, a nevíš, kde hledat.

## Klient a server

Představ si kavárnu. Host si řekne o kávu, obsluha ji připraví a přinese. Host neleze za pult.

- **Klient** je program, který si o něco říká. Na webu je to hlavně prohlížeč.
- **Server** je program, který čeká na požadavky a odpovídá na ně.

Server tedy není nutně velká skříň v datovém centru. Je to **program**, a může běžet i na tvém notebooku.

## Proces

Program uložený na disku nic nedělá. Teprve když ho spustíš, vznikne **proces**: běžící program. Server
odpovídá jen po dobu, kdy jeho proces běží. Když ho ukončíš, stránka přestane být dostupná, i když soubory
na disku zůstaly.

## IP adresa, port a localhost

- **IP adresa** určuje počítač v síti, podobně jako adresa domu.
- **Port** je číslo od 1 do 65535, které určuje program na tom počítači, jako číslo bytu. Dva programy
  nemohou současně čekat na stejné adrese a portu.
- **127.0.0.1**, zvaná také **localhost**, je adresa „já sám“. Požadavek na ni neopustí tvůj počítač.

## HTTP

**HTTP** je domluva, jak si klient a server povídají. Klient pošle **požadavek** („dej mi stránku `/`“)
a server vrátí **odpověď** se stavovým kódem a obsahem. Kód `200` znamená v pořádku, `404` nenalezeno.

Adresa `http://127.0.0.1:8000/kontakt.html` se čte po částech:

| Část | Význam |
|---|---|
| `http` | jakou domluvou se mluví |
| `127.0.0.1` | na kterém počítači |
| `8000` | který program tam (port) |
| `/kontakt.html` | co po něm chci |

## Otevření souboru není totéž

Když na soubor `index.html` poklepeš, prohlížeč ho přečte přímo z disku. V adrese uvidíš `file:///…`.
Žádný server, požadavek ani stavový kód neexistuje. Pro obyčejné HTML to vypadá stejně, ale mnoho věcí
na webu takto nefunguje, a PHP nefunguje vůbec.

## Statická stránka a PHP

- **Statická stránka** je hotový soubor. Server ho pošle tak, jak leží na disku.
- **PHP stránka** se nejdřív na serveru vykoná a prohlížeči se pošle jen výsledek. Prohlížeč PHP neumí.

## Vývojový a produkční server

**Vývojový server** je pro zkoušení: běží na tvém počítači, ukazuje podrobné chyby a smí se kdykoli
rozbít. **Produkční server** obsluhuje skutečné návštěvníky z internetu, musí být zabezpečený,
zálohovaný a aktualizovaný. V tomto modulu stavíš jen vývojový. Nikdy ho nezpřístupňuj do internetu.
