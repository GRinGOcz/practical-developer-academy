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
sudo tar -czf ~/zaloha/web.tar.gz \
    /srv/www/dilna-web /srv/www/dilna /etc/apache2/listen.conf /etc/apache2/default-server.conf /etc/apache2/vhosts.d/weby.conf /etc/sysconfig/apache2 \
    /etc/php8/conf.d/99-dilna.ini /etc/my.cnf.d/99-local.cnf /etc/hosts
tar -tzf ~/zaloha/web.tar.gz
```

Poslední příkaz zálohy vypíše, co v archivu je. Když hlásí, že některý soubor neexistuje, tu část jsi nedělal(a);
ostatní se zazálohovaly. Po lekci 00.06 přidej i `/etc/nginx/conf.d/dilna.conf`.

**Obnova databáze**

```sh
sudo mariadb cvicna < ~/zaloha/cvicna.sql
```

Soubory z archivu nejdřív rozbal jinam a zkontroluj: `mkdir ~/obnova && tar -xzf ~/zaloha/web.tar.gz -C ~/obnova`.
