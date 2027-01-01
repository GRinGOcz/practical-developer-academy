PHP-FPM s Nginx mluví přes socket. Varování o `types_hash`, které vypíše kontrola, můžeš pominout. Nginx poběží na portu 8009, vedle Apache na 8008, a ukáže stejnou složku `/srv/dilna`.

**0. Máš už na počítači Nginx?**

```sh
pacman -Qq nginx 2>/dev/null
ss -tln | grep -E ':(80|8009) '
```

Pokud něco z toho vypíše program nebo obsazený port a Nginx jsi nenainstaloval(a) kvůli této lekci, **tady skonči**:
tvoje weby na něm by postup mohl vyřadit. Lekci přeskoč.

**1. Instalace**

```sh
sudo pacman -Syu --needed nginx php-fpm
```

**2. Vlastní nastavení v novém souboru (hlavní soubor se zálohuje)**

Web dostane vlastní soubor. V `/etc/nginx/nginx.conf` se mění jen dvě věci: přibude řádek, který takové soubory
načte, a výchozí web na portu 80 přestane být vidět ze sítě. Celý blok zkopíruj a vlož najednou.

```sh
test -e /etc/nginx/nginx.conf.puvodni || sudo cp /etc/nginx/nginx.conf /etc/nginx/nginx.conf.puvodni
sudo sed -i -e 's/^\([[:space:]]*listen[[:space:]]\+\)80;/\1127.0.0.1:80;/' -e '/^[[:space:]]*listen[[:space:]]\+\[::\]:80;/d' /etc/nginx/nginx.conf
grep -q 'conf\.d/\*\.conf' /etc/nginx/nginx.conf || sudo sed -i 's#^http {#http {\n    include /etc/nginx/conf.d/*.conf;#' /etc/nginx/nginx.conf
sudo install -d /etc/nginx/conf.d
sudo tee /etc/nginx/conf.d/dilna.conf >/dev/null <<'EOF'
server {
    listen 127.0.0.1:8009;
    root /srv/dilna;
    index index.php index.html;
    location / {
        try_files $uri $uri/ =404;
    }
    location ~ \.php$ {
        try_files $uri =404;
        include /etc/nginx/fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php-fpm/php-fpm.sock;
    }
}
EOF
```

Záloha vznikne jen napoprvé, při opakování bloku se nepřepíše.

**3. Kontrola a spuštění**

```sh
sudo nginx -t
sudo systemctl start php-fpm
sudo systemctl restart nginx
```

Otevři <http://127.0.0.1:8009/>.

**Zastavení:** `sudo systemctl stop nginx`. **Návrat:** `sudo rm /etc/nginx/conf.d/dilna.conf` a `sudo cp /etc/nginx/nginx.conf.puvodni /etc/nginx/nginx.conf`.
