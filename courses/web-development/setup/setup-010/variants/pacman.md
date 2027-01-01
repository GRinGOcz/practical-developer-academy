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
sudo tar -czf ~/zaloha/web.tar.gz \
    /srv/dilna-web /srv/dilna /etc/httpd/conf/httpd.conf /etc/httpd/conf/extra/weby.conf \
    /etc/php/conf.d/99-dilna.ini /etc/php/php.ini /etc/my.cnf.d/99-local.cnf /etc/hosts
tar -tzf ~/zaloha/web.tar.gz
```

Poslední příkaz zálohy vypíše, co v archivu je. Když hlásí, že některý soubor neexistuje, tu část jsi nedělal(a);
ostatní se zazálohovaly. Po lekci 00.06 přidej i `/etc/nginx/conf.d/dilna.conf`.

**Obnova databáze**

```sh
sudo mariadb cvicna < ~/zaloha/cvicna.sql
```

Soubory z archivu nejdřív rozbal jinam a zkontroluj: `mkdir ~/obnova && tar -xzf ~/zaloha/web.tar.gz -C ~/obnova`.
