Na Archu a příbuzných se musí datová složka jednou připravit a rozšíření PHP zapnout.

**0. Máš už na počítači databázi?**

```sh
pacman -Qq mariadb mysql 2>/dev/null
ss -tln | grep ':3306 '
```

Pokud něco z toho vypíše program nebo obsazený port a databázi jsi nenainstaloval(a) kvůli tomuto postupu, **tady skonči**.
Může ji používat jiný projekt: postup mění její nastavení a odinstalace by ho vyřadila. Lekci přeskoč.

**1. Instalace**

```sh
sudo pacman -Syu --needed mariadb
sudo mariadb-install-db --user=mysql --basedir=/usr --datadir=/var/lib/mysql
sudo sed -i 's/^;extension=pdo_mysql$/extension=pdo_mysql/' /etc/php/php.ini
```

**2. Databáze jen pro tento počítač**

```sh
printf '[mysqld]\nbind-address=127.0.0.1\n' | sudo tee /etc/my.cnf.d/99-local.cnf
```

**3. Spuštění**

```sh
sudo systemctl start mariadb
sudo systemctl restart httpd
```

**4. Cvičná databáze a uživatel**

Spusť `sudo mariadb`, místo `ZMENTE_HESLO` napiš vlastní heslo a vlož:

```sql
CREATE DATABASE cvicna CHARACTER SET utf8mb4;
CREATE USER 'cvicny'@'localhost' IDENTIFIED BY 'ZMENTE_HESLO';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES ON cvicna.* TO 'cvicny'@'localhost';
```

Příkazem `exit` se vrátíš do terminálu. Aplikace se hlásí jako `cvicny`, nikdy jako `root`.

**5. Zastavení**

```sh
sudo systemctl stop mariadb
```

**Odinstalace:** `sudo pacman -Rs mariadb`. Udělej to jen s databází, kterou jsi nainstaloval(a) v tomto postupu. Data databází zůstanou v `/var/lib/mysql`.
