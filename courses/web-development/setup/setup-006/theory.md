## Proč druhý server

**Nginx** je druhý nejběžnější webový server. Na cizích serverech ho potkáš, proto je dobré vědět, v čem
se liší.

## Nginx sám PHP neumí

Soubory vydává sám, ale PHP kód předá jinému programu: **PHP-FPM**. To je služba, která drží připravené
procesy PHP. Domlouvají se protokolem **FastCGI**.

```text
prohlížeč  →  Nginx  →(FastCGI)→  PHP-FPM  →  výsledek zpět
```

V kavárně je to obsluha a kuchyně v oddělené místnosti: objednávka prochází okénkem.

## Socket nebo TCP

Okénko může být dvojí:

- **unixový socket**: soubor, přes který si programy na jednom počítači předávají data, například
  `/run/php/php-fpm.sock`,
- **TCP**: adresa a port, například `127.0.0.1:9000`. Funguje i mezi počítači, proto ho nikdy
  nevystavuj do sítě.

## Jak číst nastavení

Nginx používá **bloky** ve složených závorkách a každý řádek končí středníkem.

- `server` je jeden web, `listen` jeho adresa a `root` jeho složka.
- `location` platí pro adresy, které odpovídají vzoru.
- `try_files` zkusí najít soubor; `=404` řekne „jinak nenalezeno“.

## Dva servery vedle sebe

Na jednom portu může čekat jen jeden program. Apache necháváme na 8008 a Nginx dostane 8009.
