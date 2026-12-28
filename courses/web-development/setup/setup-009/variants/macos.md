**Logy serveru**

```sh
tail -n 20 "$(brew --prefix)/var/log/httpd/error_log"
```

**Kdo čeká na portech**

```sh
netstat -anv -p tcp | grep LISTEN
```

**Zapnutá rozšíření PHP**

```sh
php -m
```
