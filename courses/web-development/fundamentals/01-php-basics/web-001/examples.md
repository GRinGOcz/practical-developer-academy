## Lístek na dveře kavárny

Kavárna chce stránku se svým názvem a otevírací dobou. Údaje, které se mohou změnit, dáme do
proměnných na začátek souboru.

```php
<?php
$cafeName = 'Kavárna Zrnko & Pěna';
$openingNote = 'Po–Pá 8:00–17:00';
?>
<h1><?php echo htmlspecialchars($cafeName); ?></h1>
<p><?php echo htmlspecialchars($openingNote); ?></p>
```

```output
<h1>Kavárna Zrnko &amp; Pěna</h1>
<p>Po–Pá 8:00–17:00</p>
```

Co se tu děje krok za krokem:

1. PHP uloží do dvou proměnných dva řetězce. Zatím nic nevypíše.
2. Značka `?>` PHP ukončí, takže `<h1>` se pošle tak, jak je.
3. Uvnitř nadpisu PHP znovu začne, upraví název a vypíše ho.

## Kratší zápis pro výpis

Místo `<?php echo ... ?>` se dá psát `<?= ... ?>`. Dělá totéž.

```php
<?php $dish = 'Jablečný koláč'; ?>
<li><?= htmlspecialchars($dish) ?></li>
```

```output
<li>Jablečný koláč</li>
```

## Spojování textu

Tečka spojí dva řetězce. Mezery si musíš přidat sám.

```php
<?php
$street = 'Lipová 5';
$town = 'Horní Lhota';
echo $street . ', ' . $town;
```

```output
Lipová 5, Horní Lhota
```
