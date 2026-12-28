## Ukázka: dvě direktivy pro knihovnu

Takhle by vypadalo nastavení webu knihovny v jiné složce a s jiným pořadím výchozích souborů:

```apache
DocumentRoot "/var/www/knihovna"
<Directory "/var/www/knihovna">
    Require all granted
</Directory>
DirectoryIndex uvod.php index.html
```

- `Require all granted` dovolí soubory ze složky vydávat.
- Apache nejdřív hledá `uvod.php`, když není, `index.html`.

## Jak vypadá chyba v konfiguraci

```text
AH00526: Syntax error on line 12 of /etc/apache2/sites-enabled/000-default.conf:
Invalid command 'DocumentRot', perhaps misspelled or defined by a module not included
```

Hláška říká soubor, řádek i příčinu: překlep v názvu direktivy.
