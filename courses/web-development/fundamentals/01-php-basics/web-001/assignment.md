## Zakázka: firemní vizitka

Drobná firma chce jednoduchou stránku se svými kontakty. Údaje se občas mění, proto je nechce hledat
uprostřed HTML. Všechny údaje si **vymysli**, nepoužívej skutečné osoby ani firmy.

## Požadavky

Uprav soubor `index.php` ve své pracovní složce tak, aby platilo:

1. Na začátku souboru jsou tři proměnné: `$companyName`, `$companyAddress` a `$companyDescription`.
   Do každé přiřaď text přímo v uvozovkách, například `$town = 'Brno';`.
2. Název firmy obsahuje znak `&` (například dva majitelé v názvu).
3. Název je vypsaný v prvku s `id="company-name"`, adresa v `id="company-address"` a popis
   v `id="company-description"`.
4. Stejný název je i v titulku stránky (`<title>`).
5. Každá hodnota z proměnné se vypisuje přes `htmlspecialchars()`.
6. V PHP části je alespoň jeden komentář.
7. Po změně hodnoty proměnné se změní stránka, aniž bys sahal do HTML.

## Jak stránku spustit

Potřebuješ PHP na svém počítači. Ověříš to příkazem `php -v`. Když ho nemáš, postup pro svůj systém
najdeš v [oficiálním návodu](https://www.php.net/manual/cs/install.php) (vlastní lekce o instalaci
zatím nejsou hotové).

V terminálu přejdi do své pracovní složky a spusť:

```sh
php -S 127.0.0.1:8000
```

Potom otevři <http://127.0.0.1:8000>. Server ukončíš stiskem Ctrl+C. Je určený jen pro zkoušení na
tvém počítači, ne pro veřejný web.

## Jak si práci zkontroluješ

V záložce **Testy** stiskni „Zkontrolovat řešení“. Kontrola tvůj soubor spustí. Do proměnných si přitom
na zkoušku dosadí jiný text se znaky `<`, `&` a uvozovkami a ověří, že se na stránce ukáže přesně tak.
Tvůj soubor nemění.

Zdrojový kód stránky si v prohlížeči prohlédni i sám (Ctrl+U, na Macu Option+Cmd+U): neuvidíš v něm
žádné PHP a `&` v názvu bude zapsaný jako `&amp;`.

**Bonus:** přidej čtvrtou proměnnou s rokem založení a vypiš ji v patičce.
