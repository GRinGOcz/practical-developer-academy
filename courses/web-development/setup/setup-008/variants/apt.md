Navazuje na Apache z lekcí 00.03 a 00.05.

**1. Složky dvou webů**

```sh
sudo install -d -o "$USER" /var/www/dilna-web/public /var/www/kavarna-web/public
```

Do `/var/www/dilna-web/public` zkopíruj svůj `index.php` z pracovní složky této lekce, soubor `firma.php` patří
o úroveň výš, do `/var/www/dilna-web`. Pro kavárnu vytvoř vlastní dvojici.

**2. Dva virtuální weby**

Celý blok zkopíruj a vlož najednou.

```sh
sudo tee /etc/apache2/sites-available/weby.conf >/dev/null <<'EOF'
<VirtualHost *:8008>
    ServerName dilna.test
    DocumentRoot /var/www/dilna-web/public
    SetEnv APP_ENV development
    <Directory /var/www/dilna-web/public>
        Require all granted
    </Directory>
</VirtualHost>
<VirtualHost *:8008>
    ServerName kavarna.test
    DocumentRoot /var/www/kavarna-web/public
    SetEnv APP_ENV development
    <Directory /var/www/kavarna-web/public>
        Require all granted
    </Directory>
</VirtualHost>
EOF
sudo a2ensite weby
```

**3. Nastavení PHP pro web**

```sh
printf 'date.timezone=Europe/Prague\ndisplay_errors=On\n' | sudo tee /etc/php/$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')/apache2/conf.d/99-dilna.ini
```

**4. Vymyšlené domény**

```sh
test -e /etc/hosts.zaloha || sudo cp /etc/hosts /etc/hosts.zaloha
grep -q 'dilna\.test' /etc/hosts || echo '127.0.0.1 dilna.test kavarna.test' | sudo tee -a /etc/hosts
```

Záloha vznikne jen napoprvé, při opakování bloku se nepřepíše.

**5. Kontrola a restart**

```sh
sudo apache2ctl configtest
sudo systemctl restart apache2
```

Otevři <http://dilna.test:8008/> a <http://kavarna.test:8008/>.

**Návrat:** přidaný řádek z `hosts` smaž příkazem `sudo sed -i '/^127\.0\.0\.1 dilna\.test kavarna\.test$/d' /etc/hosts` (obnova ze zálohy by zahodila i pozdější záznamy), smaž `/etc/apache2/sites-available/weby.conf` a `/etc/php/$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')/apache2/conf.d/99-dilna.ini` a server restartuj.
