## Od cvičného serveru k vlastnímu

Zatím ti stránky ukazoval cvičný server akademie. Teď si postavíš vlastní, který na akademii nezávisí.

## Z čeho se skládá

Představ si zase kavárnu:

- **Apache** je obsluha u pultu. Přijímá požadavky prohlížeče a vrací odpovědi.
- **PHP** je kuchař. Když objednávka potřebuje něco připravit (soubor `.php`), obsluha ji předá jemu.
- **Složka webu** (anglicky *document root*) je vitrína: jen to, co je v ní, se smí vydat ven.

Obyčejný obrázek nebo HTML vydá Apache rovnou. U souboru `.php` nechá kód nejdřív vykonat.

Spojení Apache s PHP může být dvojí: **modul** (PHP běží uvnitř Apache) nebo samostatný proces
**PHP-FPM**, kterému Apache práci posílá. Podrobněji v lekcích 00.05 a 00.06.

## Konfigurace

Chování serveru řídí textové soubory. Dvě pravidla:

1. Před úpravou udělej **zálohu**.
2. Po úpravě zkontroluj syntaxi, než server spustíš. Jedna překlepnutá řádka ho dokáže zastavit.

## Kdo se k serveru dostane

Řádek `Listen` určuje, kde Apache čeká. Samotné `Listen 80` znamená **všechna síťová rozhraní**: tvůj
server by viděli i ostatní v kavárenské síti. `Listen 127.0.0.1:8008` ho nechá jen pro tvůj počítač.
Port 8008 se neplete s akademií ani s cvičným serverem a Linux se zabezpečením SELinux na něm Apache povoluje.

## Hotový balík, nebo balíčky systému

**XAMPP** je jeden instalátor s Apache, PHP a databází. Na Windows je to rychlá cesta. Na Linuxu dáváme
přednost balíčkům distribuce: opravy přicházejí spolu se systémem. Při naší zkoušce 28. 12. 2026 navíc
XAMPP 8.4.29 na Fedoře nespustil PHP a na openSUSE nespustil Apache.

Instalace potřebuje internet a mění systém. Postup pro svůj systém najdeš níže. Akademie ho sama
nespouští.
