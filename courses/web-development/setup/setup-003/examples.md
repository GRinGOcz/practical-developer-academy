## Ukázka: stránka pekárny

Jiný úkol než tvůj. Soubor `index.php` ve složce webu `pekarna`:

```php
<?php
$today = date('j. n. Y');
?>
<!DOCTYPE html>
<html lang="cs">
<head><meta charset="utf-8"><title>Pekárna U lípy</title></head>
<body>
    <h1>Pekárna U lípy</h1>
    <p>Dnes je <?= $today ?>, čerstvé pečivo od 6 hodin.</p>
</body>
</html>
```

Nové zápisy (podrobně je probírá modul 01):

- `$today` je proměnná, pojmenované místo na hodnotu,
- `date('j. n. Y')` je funkce, která vrátí dnešní datum ve tvaru den. měsíc. rok,
- `<?= $today ?>` je zkratka za `<?php echo $today; ?>`, tedy „sem vypiš tuto hodnotu“.

Prohlížeč dostane hotové datum. Otevři si zdrojový kód (Ctrl+U): žádné `date` v něm nenajdeš.

## Jak poznat, že PHP neběží

Když na stránce nebo ve zdrojovém kódu **vidíš `<?php`**, Apache soubor poslal tak, jak leží, a PHP se
nevykonalo. Takový server nevystavuj: prozradil by zdrojový kód.

## Adresa a soubor

| Soubor | Adresa |
|---|---|
| složka webu `/pekarna/index.php` | `http://127.0.0.1:8008/pekarna/` |
| složka webu `/pekarna/cenik.php` | `http://127.0.0.1:8008/pekarna/cenik.php` |
