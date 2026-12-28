**Logy serveru**

```sh
sudo tail -n 20 /var/log/httpd/error_log
sudo tail -n 20 /var/log/php-fpm/www-error.log
```

`tail -n 20` vypíše posledních dvacet řádků. Chyby PHP tady zapisuje služba PHP-FPM do `/var/log/php-fpm/www-error.log`; soubor vznikne až s první chybou.

**Kdo čeká na portech**

```sh
sudo ss -ltnp
```

Poslední sloupec ukazuje program, kterému port patří.

**Zapnutá rozšíření PHP**

```sh
php -m
```
