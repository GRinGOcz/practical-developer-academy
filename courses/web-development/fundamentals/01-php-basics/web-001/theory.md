## K čemu PHP je

Představ si firmu, která má na webu svůj název na padesáti stránkách. Když se přejmenuje, musí někdo
přepsat padesát souborů. S PHP napíšeš název **na jedno místo** a stránky se z něj poskládají samy.

PHP je programovací jazyk, který běží **na serveru** a nejčastěji vyrábí HTML.

## Klient a server

- **Klient** je program, který o něco žádá. U webu je to tvůj prohlížeč.
- **Server** je program, který na žádosti odpovídá. Může běžet na vzdáleném počítači, nebo na tvém.
- **HTTP** je dohoda, jak si spolu povídají: prohlížeč pošle *požadavek*, server vrátí *odpověď*.

Je to jako objednávka v kavárně. Ty (klient) řekneš, co chceš, obsluha (server) to v kuchyni
připraví a přinese. Do kuchyně nevidíš, dostaneš jen hotový výsledek. Přirovnání ale kulhá v jedné
věci: server si mezi dvěma požadavky sám nepamatuje, kdo jsi.

```text
prohlížeč  --- požadavek: "chci index.php" --->  server
                                                 server spustí PHP
prohlížeč  <--- odpověď: hotové HTML ----------  server
```

Prohlížeč tedy **nikdy neuvidí tvůj PHP kód**, jen to, co kód vypsal.

Proto nestačí soubor `index.php` otevřít dvojklikem. Prohlížeč PHP spustit neumí. Potřebuje server,
který to udělá za něj. Na zkoušení stačí server vestavěný přímo v PHP.

## PHP značky

V souboru `.php` můžeš míchat obyčejné HTML a PHP. PHP kód začíná značkou `<?php` a končí `?>`.
Všechno mimo tyto značky se pošle prohlížeči beze změny.

```php
<p>Tohle je obyčejné HTML.</p>
<p><?php echo 'A tohle vypsalo PHP.'; ?></p>
```

```output
<p>Tohle je obyčejné HTML.</p>
<p>A tohle vypsalo PHP.</p>
```

## Příkaz echo a řetězce

`echo` znamená „vypiš“. Text v uvozovkách se jmenuje **řetězec** (anglicky *string*).
Každý příkaz končí **středníkem**, podobně jako věta tečkou.

```php
<?php
echo 'Dobrý den, ';
echo 'vítejte.';
```

```output
Dobrý den, vítejte.
```

Když soubor obsahuje jen PHP, koncová značka `?>` se vynechává.

## Proměnná

**Proměnná** je pojmenovaná krabička s hodnotou. Název začíná znakem `$` a píše se anglicky,
víceslovný názvem `$takhleDohromady`. Znak `=` neznamená „rovná se“, ale **„ulož do“**.

```php
<?php
$cafeName = 'U Modré konvice';
echo $cafeName;
```

```output
U Modré konvice
```

PHP rozlišuje velká a malá písmena: `$cafeName` a `$cafename` jsou dvě různé proměnné.

## Komentáře

Komentář je poznámka pro lidi. PHP ji přeskočí a do stránky se nedostane.

```php
<?php
// Poznámka na jeden řádek.
/* Poznámka,
   která má řádků víc. */
echo 'Vidět je jen tohle.';
```

```output
Vidět je jen tohle.
```

## Escapování: bezpečný výpis textu

Prohlížeč bere znaky `<`, `>` a `&` jako součást HTML. Když je text z proměnné obsahuje, může se
stránka rozbít. A pokud ten text jednou napsal návštěvník, mohl by ti do stránky vložit vlastní kód.
Tomu útoku se říká **XSS**.

Obrana se jmenuje **escapování**: nebezpečné znaky se přepíšou na neškodný zápis, který prohlížeč
jen zobrazí. V PHP to dělá `htmlspecialchars()`. Je to *funkce*, tedy hotový nástroj: do závorek mu
dáš text a on vrátí upravený. Vlastní funkce se naučíš psát v lekci 006.

```php
<?php
$note = 'Káva <silná> & horká';
echo htmlspecialchars($note);
```

```output
Káva &lt;silná&gt; &amp; horká
```

V prohlížeči se zobrazí přesně `Káva <silná> & horká`. **Pravidlo: cokoli vypisuješ z proměnné do
HTML, obal do `htmlspecialchars()`.**

## Časté chyby

| Co uvidíš | Obvyklá příčina |
|---|---|
| `Parse error: syntax error, unexpected ...` | Chybí středník nebo uvozovka, obvykle na řádku **před** tím z hlášky. |
| `Warning: Undefined variable $...` | Překlep v názvu proměnné nebo špatná velikost písmen. |
| V prohlížeči je vidět PHP kód | Soubor jsi otevřel dvojklikem, nebo se nejmenuje `.php`. |
| Místo `č` a `ř` jsou divné znaky | Soubor není uložený v UTF-8, nebo stránce chybí `<meta charset="utf-8">`. |
