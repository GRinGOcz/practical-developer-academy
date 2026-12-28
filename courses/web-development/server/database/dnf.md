Balík `php-mysqlnd` doplní PHP o spojení s databází. Po instalaci by MariaDB poslouchala na celé síti, proto nevynechej krok 2.

**1. Instalace**

```sh
sudo dnf install mariadb-server php-mysqlnd
```

**2. Databáze jen pro tento počítač**

```sh
printf '[mysqld]\nbind-address=127.0.0.1\n' | sudo tee /etc/my.cnf.d/99-local.cnf
```

**3. Spuštění**

```sh
sudo systemctl start mariadb
sudo systemctl restart php-fpm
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

**Odinstalace:** `sudo dnf remove mariadb-server php-mysqlnd`. Data databází zůstanou v `/var/lib/mysql`.
