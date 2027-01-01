Navazuje na Apache z lekcí 00.03 a 00.05.

**1. Složky dvou webů**

```sh
sudo install -d -o "$USER" /srv/dilna-web/public /srv/kavarna-web/public
```

Do `/srv/dilna-web/public` zkopíruj svůj `index.php` z pracovní složky této lekce, soubor `firma.php` patří
o úroveň výš, do `/srv/dilna-web`. Pro kavárnu vytvoř vlastní dvojici.

**2. Dva virtuální weby**

Celý blok zkopíruj a vlož najednou.

```sh
test -e /etc/httpd/conf/httpd.conf.pred-weby || sudo cp /etc/httpd/conf/httpd.conf /etc/httpd/conf/httpd.conf.pred-weby
sudo tee /etc/httpd/conf/extra/weby.conf >/dev/null <<'EOF'
<VirtualHost *:8008>
    ServerName dilna.test
    DocumentRoot /srv/dilna-web/public
    SetEnv APP_ENV development
    <Directory /srv/dilna-web/public>
        Require all granted
    </Directory>
</VirtualHost>
<VirtualHost *:8008>
    ServerName kavarna.test
    DocumentRoot /srv/kavarna-web/public
    SetEnv APP_ENV development
    <Directory /srv/kavarna-web/public>
        Require all granted
    </Directory>
</VirtualHost>
EOF
grep -q '^Include conf/extra/weby\.conf' /etc/httpd/conf/httpd.conf || echo 'Include conf/extra/weby.conf' | sudo tee -a /etc/httpd/conf/httpd.conf
```

**3. Nastavení PHP pro web**

```sh
printf 'date.timezone=Europe/Prague\ndisplay_errors=On\n' | sudo tee /etc/php/conf.d/99-dilna.ini
```

**4. Vymyšlené domény**

```sh
test -e /etc/hosts.zaloha || sudo cp /etc/hosts /etc/hosts.zaloha
grep -q 'dilna\.test' /etc/hosts || echo '127.0.0.1 dilna.test kavarna.test' | sudo tee -a /etc/hosts
```

Záloha vznikne jen napoprvé, při opakování bloku se nepřepíše.

**5. Kontrola a restart**

```sh
sudo apachectl configtest
sudo systemctl restart httpd
```

Otevři <http://dilna.test:8008/> a <http://kavarna.test:8008/>.

**Návrat:** přidaný řádek z `hosts` smaž příkazem `sudo sed -i '/^127\.0\.0\.1 dilna\.test kavarna\.test$/d' /etc/hosts` (obnova ze zálohy by zahodila i pozdější záznamy), smaž `/etc/httpd/conf/extra/weby.conf` a `/etc/php/conf.d/99-dilna.ini` a server restartuj. Z `/etc/httpd/conf/httpd.conf` odstraň řádek `Include conf/extra/weby.conf`.
