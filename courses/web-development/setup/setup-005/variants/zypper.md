Navazuje na server z lekce 00.03. Konfigurace webu je tady v souboru `/etc/apache2/default-server.conf`.

**1. Které moduly jsou zapnuté**

```sh
sudo start_apache2 -M
```

**2. Záloha, nová složka webu a změna nastavení**

```sh
test -e /etc/apache2/default-server.conf.pred-dilnou || sudo cp /etc/apache2/default-server.conf /etc/apache2/default-server.conf.pred-dilnou
sudo install -d -o "$USER" /srv/www/dilna
sudo sed -i 's#/srv/www/htdocs#/srv/www/dilna#g' /etc/apache2/default-server.conf
```

Záloha vznikne jen napoprvé, při opakování bloku se nepřepíše.

Zkopíruj do `/srv/www/dilna` svůj `index.php` z pracovní složky této lekce.

**3. Kontrola a načtení nového nastavení**

```sh
sudo start_apache2 -t
sudo systemctl restart apache2
```

Otevři <http://127.0.0.1:8008/>.

**Návrat:** `sudo cp /etc/apache2/default-server.conf.pred-dilnou /etc/apache2/default-server.conf` a server restartuj.
