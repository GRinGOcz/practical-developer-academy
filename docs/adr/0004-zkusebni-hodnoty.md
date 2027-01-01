# ADR 0004 – zkušební hodnoty kontrol

Stav: přijato 2027-01-01.

## Rozhodnutí

Lekce dál jen vybírá kontrolu z pevného seznamu a vyplňuje data, nedodává kód. Dvě kontroly přijímají
zkušební hodnoty:

- `page-with`: `set` dosadí do prvního přiřazení `$name = literál;` text, číslo, `true`, `false` nebo `null`,
  `files` nahradí soubory v kopii pracovní složky (`null` soubor odstraní). Text prvku `element` se musí
  přesně rovnat `equals`.
- `function-returns`: zavolá funkci `function` ze souboru `file` (jinak vstupní soubor) s argumenty `args`
  a porovná návratovou hodnotu s `returns` včetně typu.

Pevný čas se předává jako text v proměnné (`"set": {"now": "2027-01-04 10:00"}`), ze kterého stránka vytvoří
`DateTimeImmutable`. Zadání lekce to musí říct.

```json
{ "id": "limit", "label": "Na hranici už je potřeba servis", "required": true, "check": "page-with",
  "set": { "km": 15000 }, "element": "state", "equals": "Servis", "feedback": "Zkontroluj porovnání." }
```

## Omezení

Dosadit jde jen do proměnné, do které se ve vstupním souboru přiřazuje literál. Pole se předávají soubory
nebo argumenty funkce.
