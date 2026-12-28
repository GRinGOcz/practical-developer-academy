## Server je tvůj

Máš Apache, PHP, databázi a umíš najít chybu. Teď to dej dohromady tak, aby to přežilo restart a aby ses
k tomu uměl(a) za měsíc vrátit.

## Start a stop

Služby nemusí běžet pořád. Napiš si, jak je spustit a zastavit.

## Dokumentace

Poznámka pro budoucí já: co je nainstalované, kde leží web a nastavení, na kterých portech služby
poslouchají a jak se spouštějí. **Hesla do ní nepiš.**

## Záloha a obnova

Záloha, kterou jsi nikdy nezkusil(a) obnovit, není ověřená. Patří do ní:

- **databáze**: výpis do souboru `.sql` (ten obsahuje příkazy, kterými se tabulky znovu vytvoří),
- **soubory webu**,
- **nastavení**, které jsi změnil(a).

Záloha na stejném disku neochrání před poruchou disku, proto ji zkopíruj i jinam.
