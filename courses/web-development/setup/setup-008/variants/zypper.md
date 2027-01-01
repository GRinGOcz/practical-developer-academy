Navazuje na Apache z lekcí 00.03 a 00.05.

**1. Složky dvou webů**

```sh
sudo install -d -o "$USER" /srv/www/dilna-web/public /srv/www/kavarna-web/public
```

Do `/srv/www/dilna-web/public` zkopíruj svůj `index.php` z pracovní složky této lekce, soubor `firma.php` patří
o úroveň výš, do `/srv/www/dilna-web`. Pro kavárnu vytvoř vlastní dvojici.

**2. Dva virtuální weby**

Celý blok zkopíruj a vlož najednou.

```sh
sudo tee /etc/apache2/vhosts.d/weby.conf >/dev/null <<'EOF'
<VirtualHost *:8008>
    ServerName dilna.test
    DocumentRoot /srv/www/dilna-web/public
    SetEnv APP_ENV development
    <Directory /srv/www/dilna-web/public>
        Require all granted
    </Directory>
</VirtualHost>
<VirtualHost *:8008>
    ServerName kavarna.test
    DocumentRoot /srv/www/kavarna-web/public
    SetEnv APP_ENV development
    <Directory /srv/www/kavarna-web/public>
        Require all granted
    </Directory>
</VirtualHost>
EOF
```

**3. Nastavení PHP pro web**

```sh
printf 'date.timezone=Europe/Prague\ndisplay_errors=On\n' | sudo tee /etc/php8/conf.d/99-dilna.ini
```

**4. Vymyšlené domény**

```sh
test -e /etc/hosts.zaloha || sudo cp /etc/hosts /etc/hosts.zaloha
grep -q 'dilna\.test' /etc/hosts || echo '127.0.0.1 dilna.test kavarna.test' | sudo tee -a /etc/hosts
```

Záloha vznikne jen napoprvé, při opakování bloku se nepřepíše.

**5. Kontrola a restart**

```sh
sudo start_apache2 -t
sudo systemctl restart apache2
```

Otevři <http://dilna.test:8008/> a <http://kavarna.test:8008/>.

**Návrat:** přidaný řádek z `hosts` smaž příkazem `sudo sed -i '/^127\.0\.0\.1 dilna\.test kavarna\.test$/d' /etc/hosts` (obnova ze zálohy by zahodila i pozdější záznamy), smaž `/etc/apache2/vhosts.d/weby.conf` a `/etc/php8/conf.d/99-dilna.ini` a server restartuj.
