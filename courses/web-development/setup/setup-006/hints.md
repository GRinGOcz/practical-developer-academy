## Port 8009 je obsazený

Zjisti, co na něm čeká. Často je to dřívější spuštění Nginx.

## Jak zastavím PHP-FPM

Služba se jmenuje `php-fpm`, na Debianu a Ubuntu má v názvu verzi. Zjistíš ji příkazem
`systemctl list-units "*fpm*"`.

## 403 nebo 404 na hlavní stránce

Zkontroluj, že v `root` je složka, kde opravdu leží `index.php`.
