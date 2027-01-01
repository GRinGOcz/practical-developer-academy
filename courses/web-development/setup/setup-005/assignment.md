## Zakázka: web truhlářské dílny ve vlastní složce

## Požadavky

1. Před úpravou existuje záloha konfigurace.
2. Apache vydává stránky z nové složky `dilna`, ne z výchozí.
3. V té složce je tvůj `index.php` s názvem a popisem dílny.
4. Kontrola syntaxe hlásí, že je konfigurace v pořádku.
5. Vyzkoušej si chybu: schválně udělej v názvu direktivy překlep, spusť **jen kontrolu**, přečti hlášku a
   chybu oprav.

Po změně `DocumentRoot` přestane fungovat adresa `/vizitka/` z lekce 00.03: Apache ji hledá v nové složce.
Soubory v původní složce zůstaly, jen je server nevydává.
