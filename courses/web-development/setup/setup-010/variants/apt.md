**Spuštění a zastavení všeho**

```sh
sudo systemctl start apache2 mariadb
```

```sh
sudo systemctl stop apache2 mariadb
```

**Záloha databáze, webu a nastavení**

Před zálohou databáze musí MariaDB běžet, takže ji případně znovu spusť prvním blokem.

```sh
mkdir -p ~/zaloha
sudo mariadb-dump cvicna > ~/zaloha/cvicna.sql
sudo tar -czf ~/zaloha/web.tar.gz /var/www/dilna-web /etc/apache2/sites-available/weby.conf
```

**Obnova databáze**

```sh
sudo mariadb cvicna < ~/zaloha/cvicna.sql
```

Soubory z archivu nejdřív rozbal jinam a zkontroluj: `mkdir ~/obnova && tar -xzf ~/zaloha/web.tar.gz -C ~/obnova`.
