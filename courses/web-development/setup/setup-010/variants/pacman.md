**Spuštění a zastavení všeho**

```sh
sudo systemctl start httpd mariadb
```

```sh
sudo systemctl stop httpd mariadb
```

**Záloha databáze, webu a nastavení**

Před zálohou databáze musí MariaDB běžet, takže ji případně znovu spusť prvním blokem.

```sh
mkdir -p ~/zaloha
sudo mariadb-dump cvicna > ~/zaloha/cvicna.sql
sudo tar -czf ~/zaloha/web.tar.gz /srv/dilna-web /etc/httpd/conf/extra/weby.conf
```

**Obnova databáze**

```sh
sudo mariadb cvicna < ~/zaloha/cvicna.sql
```

Soubory z archivu nejdřív rozbal jinam a zkontroluj: `mkdir ~/obnova && tar -xzf ~/zaloha/web.tar.gz -C ~/obnova`.
