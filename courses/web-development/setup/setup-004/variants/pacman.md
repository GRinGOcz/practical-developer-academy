Na Archu a příbuzných je rozšíření po instalaci vypnuté, zapíná ho řádek v `php.ini`.

**1. Instalace PHP pro terminál a rozšíření**

```sh
sudo pacman -Syu --needed php php-sqlite
sudo sed -i 's/^;extension=pdo_sqlite$/extension=pdo_sqlite/' /etc/php/php.ini
```

**2. Ověření**

```sh
php -v
php --ini
php -m
```

`-v` vypíše verzi, `--ini` soubory s nastavením, `-m` zapnutá rozšíření. Ve výpisu hledej `mbstring`,
`PDO` a `pdo_sqlite`.
