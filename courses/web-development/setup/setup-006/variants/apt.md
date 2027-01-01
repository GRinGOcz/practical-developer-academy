PHP-FPM na Debianu a Ubuntu po instalaci rovnou běží a s Nginx mluví přes socket. Nginx poběží na portu 8009, vedle Apache na 8008, a ukáže stejnou složku `/var/www/dilna`.

**0. Máš už na počítači Nginx?**

```sh
dpkg -l nginx 2>/dev/null | grep '^ii'
ss -tln | grep -E ':(80|8009) '
```

Pokud něco z toho vypíše program nebo obsazený port a Nginx jsi nenainstaloval(a) kvůli této lekci, **tady skonči**:
tvoje weby na něm by postup mohl vyřadit. Lekci přeskoč.

Na Debianu a Ubuntu se Nginx hned po instalaci spustí, po startu počítače se spouští sám a jeho výchozí web
čeká na portu 80 **pro všechny v síti**. Po instalaci proto hned udělej kroky 2 a 3.

**1. Instalace**

```sh
sudo apt install nginx php-fpm
```

**2. Vlastní nastavení v novém souboru**

Do `/etc/nginx/nginx.conf` se nesahá. Nový soubor přidá jeden web a první příkaz vypne výchozí web Nginx, který čeká
na portu 80 i pro ostatní v síti. Celý blok zkopíruj a vlož najednou.

```sh
sudo rm -f /etc/nginx/sites-enabled/default
sudo tee /etc/nginx/conf.d/dilna.conf >/dev/null <<'EOF'
server {
    listen 127.0.0.1:8009;
    root /var/www/dilna;
    index index.php index.html;
    location / {
        try_files $uri $uri/ =404;
    }
    location ~ \.php$ {
        try_files $uri =404;
        include /etc/nginx/fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php-fpm.sock;
    }
}
EOF
```

**3. Kontrola a spuštění**

```sh
sudo nginx -t
sudo systemctl restart nginx
```

Otevři <http://127.0.0.1:8009/>.

**Zastavení:** `sudo systemctl stop nginx`. **Návrat:** `sudo rm /etc/nginx/conf.d/dilna.conf`, výchozí web vrátí `sudo ln -sf /etc/nginx/sites-available/default /etc/nginx/sites-enabled/default`.

Obnovený výchozí web bude po restartu Nginx zase vidět ze sítě. Když Nginx dál nepoužíváš, vypni ho:
`sudo systemctl disable --now nginx`.
