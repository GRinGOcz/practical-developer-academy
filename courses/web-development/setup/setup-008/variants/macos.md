Navazuje na Apache z Homebrew z lekcí 00.03 a 00.05.

**1. Složky dvou webů**

```sh
mkdir -p "$(brew --prefix)/var/dilna-web/public" "$(brew --prefix)/var/kavarna-web/public"
```

Do `public` patří `index.php`, o úroveň výš `firma.php`.

**2. Dva virtuální weby**

Celý blok vlož najednou.

```sh
conf="$(brew --prefix)/etc/httpd/httpd.conf"
test -e "$conf.pred-weby" || cp "$conf" "$conf.pred-weby"
grep -q 'ServerName dilna.test' "$conf" || cat >> "$conf" <<EOF
<VirtualHost *:8008>
    ServerName dilna.test
    DocumentRoot $(brew --prefix)/var/dilna-web/public
    SetEnv APP_ENV development
    <Directory $(brew --prefix)/var/dilna-web/public>
        Require all granted
    </Directory>
</VirtualHost>
<VirtualHost *:8008>
    ServerName kavarna.test
    DocumentRoot $(brew --prefix)/var/kavarna-web/public
    SetEnv APP_ENV development
    <Directory $(brew --prefix)/var/kavarna-web/public>
        Require all granted
    </Directory>
</VirtualHost>
EOF
```

Záloha vznikne jen napoprvé, při opakování bloku se nepřepíše.

**3. Nastavení PHP a vymyšlené domény**

```sh
inidir="$(php -r 'echo PHP_CONFIG_FILE_SCAN_DIR;')"
printf 'date.timezone=Europe/Prague\ndisplay_errors=On\n' > "$inidir/99-dilna.ini"
test -e /etc/hosts.zaloha || sudo cp /etc/hosts /etc/hosts.zaloha
grep -q 'dilna\.test' /etc/hosts || echo '127.0.0.1 dilna.test kavarna.test' | sudo tee -a /etc/hosts
```

Záloha vznikne jen napoprvé, při opakování bloku se nepřepíše.

**4. Kontrola a restart**

```sh
"$(brew --prefix)/bin/apachectl" configtest
brew services restart httpd
```

Otevři <http://dilna.test:8008/> a <http://kavarna.test:8008/>.

**Návrat:** obnov `httpd.conf` ze zálohy `httpd.conf.pred-weby` a smaž `99-dilna.ini`. Z `hosts` smaž jen přidaný řádek příkazem
`sudo sed -i '' '/^127\.0\.0\.1 dilna\.test kavarna\.test$/d' /etc/hosts`, obnova ze zálohy by zahodila i pozdější záznamy.
