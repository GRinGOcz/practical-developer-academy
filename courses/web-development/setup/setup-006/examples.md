## Ukázka: statický web muzea

Jiný úkol než tvůj, bez PHP:

```nginx
server {
    listen 127.0.0.1:8100;
    root /var/www/muzeum;
    index index.html;
    location / {
        try_files $uri $uri/ =404;
    }
}
```

## Obvyklé chyby

- Chybí středník: `nginx -t` ukáže řádek.
- **502 Bad Gateway**: Nginx se nemá komu ozvat. PHP-FPM neběží, nebo je špatná cesta k socketu.
- Stránka PHP se stáhne jako soubor: chybí blok `location ~ \.php$`.
