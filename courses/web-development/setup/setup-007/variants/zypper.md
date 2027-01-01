Balík `php8-mysql` doplní PHP o spojení s databází. Po instalaci by MariaDB poslouchala na celé síti, proto nevynechej krok 2.

**0. Máš už na počítači databázi?**

```sh
rpm -qa mariadb mysql-community-server
ss -tln | grep ':3306 '
```

Pokud něco z toho vypíše program nebo obsazený port a databázi jsi nenainstaloval(a) kvůli tomuto postupu, **tady skonči**.
Může ji používat jiný projekt: postup mění její nastavení a odinstalace by ho vyřadila. Lekci přeskoč.

**1. Instalace**

```sh
sudo zypper install mariadb mariadb-client php8-mysql
```

**2. Databáze jen pro tento počítač**

```sh
printf '[mysqld]\nbind-address=127.0.0.1\n' | sudo tee /etc/my.cnf.d/99-local.cnf
```

**3. Spuštění**

```sh
sudo systemctl start mariadb
sudo systemctl restart apache2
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

**Odinstalace:** `sudo zypper remove mariadb mariadb-client php8-mysql`. Udělej to jen s databází, kterou jsi nainstaloval(a) v tomto postupu. Data databází zůstanou v `/var/lib/mysql`.
