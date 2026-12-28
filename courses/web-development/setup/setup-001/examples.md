## Ukázka: otevírací doba kavárny

Jiný úkol než tvůj, stejný princip. Soubor `index.html`:

```html
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="utf-8">
    <title>Kavárna Na rohu</title>
</head>
<body>
    <h1>Kavárna Na rohu</h1>
    <p>Otevřeno: pondělí až pátek 8–18 hodin</p>
    <p><a href="nabidka.html">Nabídka</a></p>
</body>
</html>
```

Řádek po řádku:

- `<!DOCTYPE html>` říká prohlížeči, že jde o dnešní HTML.
- `<meta charset="utf-8">` zajistí správné zobrazení háčků a čárek.
- `<title>` je nápis na záložce prohlížeče.
- `<h1>` je hlavní nadpis, `<p>` odstavec a `<a href="…">` odkaz.

## Jak vypadá výpis serveru

Když si prohlížeč o stránku řekne, vývojový server do terminálu zapíše řádek podobný tomuto:

```text
127.0.0.1:51234 [200]: GET /
```

`GET` znamená „pošli mi“, `/` je hlavní stránka a `200` že se to povedlo. Číslo `51234` je port
prohlížeče, pokaždé jiný.

## Obvyklé chyby

- Server v terminálu neběží: prohlížeč hlásí, že se nelze připojit.
- Upravený soubor neuložíš: po obnovení stránky se nic nezmění.
- Soubor se jmenuje `index.html.txt`: editor nebo systém přidal druhou příponu.
