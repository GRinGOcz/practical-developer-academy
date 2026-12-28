**Logy serveru**

```sh
sudo tail -n 20 /var/log/apache2/error.log
```

`tail -n 20` vypíše posledních dvacet řádků. Chyby PHP najdeš ve stejném souboru.

**Kdo čeká na portech**

```sh
sudo ss -ltnp
```

Poslední sloupec ukazuje program, kterému port patří.

**Zapnutá rozšíření PHP**

```sh
php -m
```
