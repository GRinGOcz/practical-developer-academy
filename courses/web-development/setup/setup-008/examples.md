## Ukázka: web knihovny

Jiný úkol než tvůj:

```apache
<VirtualHost *:8008>
    ServerName knihovna.test
    DocumentRoot /var/www/knihovna/public
</VirtualHost>
```

`/var/www/knihovna/nastaveni.php` leží nad `public`, takže adresa `http://knihovna.test:8008/nastaveni.php`
vrátí 404.

## Obvyklé chyby

- Doména nejde otevřít: chybí řádek v `hosts`, nebo je v něm překlep.
- Obě domény ukazují totéž: v blocích chybí `ServerName`, nebo se server nerestartoval.
- Prohlížeč místo stránky hledá na internetu: napiš celou adresu i s `http://`.
