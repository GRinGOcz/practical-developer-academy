## Jeden server, více webů

Na jednom počítači může běžet hodně webů na stejné adrese a portu. Server je rozliší podle **jména**,
které prohlížeč pošle v hlavičce `Host`. Každému webu patří blok, kterému Apache říká **virtuální web**
(`VirtualHost`).

Když jméno neodpovídá žádnému bloku, odpoví **první** z nich. Proto se po přidání webů může na
`127.0.0.1:8008` ukazovat jiná stránka než dřív.

## Vymyšlené domény

Než se prohlížeč někoho zeptá na adresu domény, podívá se do souboru **hosts**. Řádek
`127.0.0.1 dilna.test` znamená „jméno dilna.test je tento počítač“. Funguje to jen u tebe. Koncovka
`.test` je vyhrazená pro zkoušení a nikdy nebude skutečnou doménou.

## Složka public

```text
dilna-web/
├── firma.php        údaje, na web se nedostane
└── public/          jediná složka, kterou server vydává
    └── index.php
```

`DocumentRoot` ukazuje na `public`. Cokoli nad ní prohlížeč nezíská, ale PHP to přečíst smí. Sem patří
nastavení a hesla.

## php.ini

Nastavení PHP se dá doplnit vlastním souborem s koncovkou `.ini` v určené složce. Původní `php.ini` tak
zůstane beze změny. Po úpravě server restartuj. Pamatuj, že terminál může číst jiné nastavení než web.

## Proměnné prostředí

Stejný kód běží u tebe i na ostrém serveru, liší se jen nastavení. To se předává **proměnnými prostředí**,
například `APP_ENV=development`. V PHP je přečte `getenv('APP_ENV')`.

Na vývoji chyby zobrazuj (`display_errors=On`), na ostrém serveru nikdy.

## Hotová stránka k tomu

PHP pro tuto lekci máš ve starteru hotové, tvůj úkol je server. V souboru `firma.php` změň jen text v
uvozovkách. Stránka dělá toto:

- `require __DIR__ . '/../firma.php'` načte soubor o složku výš a dostane z něj údaje o firmě,
- `getenv('APP_ENV')` přečte proměnnou prostředí od serveru,
- `ini_get('date.timezone')` přečte nastavení PHP,
- `htmlspecialchars()` připraví text pro vypsání do HTML.

## Lokální HTTPS

Šifrování na vlastním počítači vyžaduje certifikát, kterému prohlížeč důvěřuje. Pro tento kurz potřeba
není, vrátíme se k němu u produkčního nasazení.
