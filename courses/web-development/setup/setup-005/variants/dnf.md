Navazuje na server z lekce 00.03. Konfigurace webu je tady v souboru `/etc/httpd/conf/httpd.conf`.

**1. Které moduly jsou zapnuté**

```sh
sudo httpd -M
```

**2. Záloha, nová složka webu a změna nastavení**

```sh
test -e /etc/httpd/conf/httpd.conf.pred-dilnou || sudo cp /etc/httpd/conf/httpd.conf /etc/httpd/conf/httpd.conf.pred-dilnou
sudo install -d -o "$USER" /var/www/dilna
sudo sed -i 's#"/var/www/html"#"/var/www/dilna"#g' /etc/httpd/conf/httpd.conf
```

Záloha vznikne jen napoprvé, při opakování bloku se nepřepíše.

Zkopíruj do `/var/www/dilna` svůj `index.php` z pracovní složky této lekce.

**3. Kontrola a načtení nového nastavení**

```sh
sudo apachectl configtest
sudo systemctl restart httpd
```

Otevři <http://127.0.0.1:8008/>.

**Návrat:** `sudo cp /etc/httpd/conf/httpd.conf.pred-dilnou /etc/httpd/conf/httpd.conf` a server restartuj.
