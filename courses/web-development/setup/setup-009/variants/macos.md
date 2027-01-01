**Logy serveru**

```sh
tail -n 20 "$(brew --prefix)/var/log/httpd/error_log"
```

**Kdo čeká na portech**

```sh
lsof -nP -iTCP -sTCP:LISTEN
```

Sloupec `COMMAND` je název programu, `PID` číslo jeho procesu a v `NAME` je za dvojtečkou port. Bez `sudo`
uvidíš jen programy spuštěné pod tvým účtem.

**Zapnutá rozšíření PHP**

```sh
php -m
```
