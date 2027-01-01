## Chyba je informace

Když něco nefunguje, server ti obvykle řekne proč. Jen to nemusí říct do prohlížeče.

## Postup, který funguje

1. **Přečti hlášku celou.** Co, ve kterém souboru, na kterém řádku.
2. **Zúži místo.** Je to prohlížeč, server, PHP, nebo databáze?
3. **Podívej se do logu.**
4. **Změň jednu věc** a zkus to znovu.
5. Když změna nepomohla, vrať ji.

## Stavové kódy

| Kód | Význam | Kde hledat |
|---|---|---|
| 403 | přístup zakázán | práva k souborům, chybí `index.php` |
| 404 | nenalezeno | adresa, `DocumentRoot`, název souboru |
| 500 | chyba na serveru | log serveru a PHP |
| 502 | prostředník se nedovolal | běží PHP-FPM? sedí socket? |

## Log

**Log** je soubor, do kterého program zapisuje, co se dělo. Nejnovější záznamy jsou na konci.

## Zápis v opravovaném souboru

Rozbitý účet z této lekce používá PHP, které se podrobně učí až v modulu 01. Na opravu stačí poznat:

```php
<?php
$fees = require __DIR__ . '/poplatky.php';
$days = 3;
$sum = $days * $fees['kolo'];
```

A soubor `poplatky.php`:

```php
<?php
return ['kolo' => 200, 'helma' => 50];
```

- Slovo s `$` je **proměnná**, pojmenovaná schránka na hodnotu. Každý příkaz končí středníkem.
- `require` načte jiný soubor. `__DIR__` je složka souboru, ve kterém kód právě běží, tečka texty spojuje.
- `return [...]` v načteném souboru předá **pole**: seznam hodnot pod jmény (**klíči**). `$fees['kolo']` je
  hodnota pod klíčem `kolo`, tedy 200.
- `*` násobí a `+` sčítá.

## Obsazený port

Když server hlásí `Address already in use`, na portu už někdo čeká. Zjisti kdo, a teprve potom rozhodni,
jestli ho ukončit, nebo zvolit jiný port.

## Co nedělat

- `chmod 777` na celou složku: každý pak smí cokoli přepsat.
- Vypnout firewall nebo SELinux „na zkoušku“ a zapomenout na to.
- Zobrazovat chyby návštěvníkům na ostrém webu.
