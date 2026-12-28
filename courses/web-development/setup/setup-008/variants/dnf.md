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
sudo tee /etc/httpd/conf.d/weby.conf >/dev/null <<'EOF'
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
```

**3. Nastavení PHP pro web**

```sh
printf 'date.timezone=Europe/Prague\ndisplay_errors=On\n' | sudo tee /etc/php.d/99-dilna.ini
```

**4. Vymyšlené domény**

```sh
sudo cp /etc/hosts /etc/hosts.zaloha
echo '127.0.0.1 dilna.test kavarna.test' | sudo tee -a /etc/hosts
```

**5. Kontrola a restart**

```sh
sudo apachectl configtest
sudo systemctl restart php-fpm httpd
```

Otevři <http://dilna.test:8008/> a <http://kavarna.test:8008/>.

**Návrat:** `sudo cp /etc/hosts.zaloha /etc/hosts`, smaž `/etc/httpd/conf.d/weby.conf` a `/etc/php.d/99-dilna.ini` a server restartuj.
