## Zakázka: oprav účet pekárny

Kolega nechal rozdělanou stránku s objednávkou a ta nefunguje. Opravuj ji ve své pracovní složce.

## Požadavky

1. Stránka se vykoná bez chyb a varování.
2. Zobrazuje jméno odběratele z proměnné `$customer` (vypsané dál přes `htmlspecialchars()`) a celkovou cenu
   spočítanou z ceníku.
3. Ceník v `cenik.php` je správně, ten neměň. Cenu nepiš do stránky ručně.

Postupuj po jedné chybě: `./pda serve setup-009` spustí cvičný server a jeho terminál ukazuje hlášky.
Řešení ověříš v záložce **Testy**.
