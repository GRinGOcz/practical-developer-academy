Na openSUSE mluví PHP-FPM s Nginx přes TCP na portu 9000 tohoto počítače, ne přes socket. Nginx poběží na portu 8009, vedle Apache na 8008, a ukáže stejnou složku `/srv/www/dilna`.

**1. Instalace**

```sh
sudo zypper install nginx php8-fpm
```

**2. Vlastní nastavení (původní se zálohuje)**

Celý blok zkopíruj a vlož najednou.

```sh
test -e /etc/nginx/nginx.conf.puvodni || sudo cp /etc/nginx/nginx.conf /etc/nginx/nginx.conf.puvodni
sudo tee /etc/nginx/nginx.conf >/dev/null <<'EOF'
user nginx;
worker_processes 1;
events {}
http {
    include /etc/nginx/mime.types;
    default_type application/octet-stream;
    server {
        listen 127.0.0.1:8009;
        root /srv/www/dilna;
        index index.php index.html;
        location / {
            try_files $uri $uri/ =404;
        }
        location ~ \.php$ {
            try_files $uri =404;
            include /etc/nginx/fastcgi_params;
            fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
            fastcgi_pass 127.0.0.1:9000;
        }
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

**Zastavení:** `sudo systemctl stop nginx`. **Návrat:** `sudo cp /etc/nginx/nginx.conf.puvodni /etc/nginx/nginx.conf`.
