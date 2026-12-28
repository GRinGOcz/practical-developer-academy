**1. Instalace PHP pro terminál a rozšíření**

```sh
sudo apt install php-cli php-mbstring php-sqlite3
```

**2. Ověření**

```sh
php -v
php --ini
php -m
```

`-v` vypíše verzi, `--ini` soubory s nastavením, `-m` zapnutá rozšíření. Ve výpisu hledej `mbstring`,
`PDO` a `pdo_sqlite`.
