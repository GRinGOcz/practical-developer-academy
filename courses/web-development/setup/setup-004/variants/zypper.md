Na openSUSE je příkaz `php` v samostatném balíčku `php8-cli`.

**1. Instalace PHP pro terminál a rozšíření**

```sh
sudo zypper install php8-cli php8-mbstring php8-sqlite
```

**2. Ověření**

```sh
php -v
php --ini
php -m
```

`-v` vypíše verzi, `--ini` soubory s nastavením, `-m` zapnutá rozšíření. Ve výpisu hledej `mbstring`,
`PDO` a `pdo_sqlite`.
