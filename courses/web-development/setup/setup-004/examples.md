## Ukázka: skript pro květinářství

Jiný úkol než tvůj. Soubor `ceny.php` přepočítá ceny se zdražením o pět procent:

```php
<?php
$prices = ['růže' => 60, 'tulipán' => 35];

foreach ($prices as $flower => $price) {
    echo $flower, ': ', round($price * 1.05), " Kč\n";
}
```

Spustíš ho příkazem:

```text
php ceny.php
```

```text
růže: 63 Kč
tulipán: 37 Kč
```

`\n` je konec řádku. V terminálu se nic nevykresluje jako HTML.

## Krátký kód bez souboru

```sh
php -r "echo PHP_SAPI;"
```

`-r` vykoná kód zadaný přímo v příkazu. Vypíše `cli`.
