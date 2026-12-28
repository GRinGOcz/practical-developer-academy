**1. Instalace PHP pro terminál a rozšíření**

```sh
sudo dnf install php-cli php-mbstring php-pdo
```

**2. Ověření**

```sh
php -v
php --ini
php -m
```

`-v` vypíše verzi, `--ini` soubory s nastavením, `-m` zapnutá rozšíření. Ve výpisu hledej `mbstring`,
`PDO` a `pdo_sqlite`.
