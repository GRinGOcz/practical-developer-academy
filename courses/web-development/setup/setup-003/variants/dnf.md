Na Fedoře a příbuzných PHP obsluhuje samostatná služba `php-fpm`, proto se spouštějí dvě. Lekce potřebuje PHP 8.4 nebo novější, ověř si to podle minulé lekce. Rocky Linux, AlmaLinux a RHEL mohou nabízet starší; potom zatím zůstaň u cvičného serveru akademie.

**1. Instalace**

```sh
sudo dnf install httpd php
```

**2. Server jen pro tento počítač, port 8008**

Bez této úpravy by Apache poslouchal na všech síťových rozhraních a viděli by ho i ostatní v síti.

```sh
sudo sed -i 's/^Listen 80$/Listen 127.0.0.1:8008/' /etc/httpd/conf/httpd.conf
sudo apachectl configtest
```

**3. Složka webu, do které smíš zapisovat**

```sh
sudo install -d -o "$USER" /var/www/html/vizitka
```

Zkopíruj do ní svůj `index.php` z pracovní složky, třeba `cp index.php /var/www/html/vizitka/` spuštěné v pracovní složce.

**4. Spuštění**

```sh
sudo systemctl start php-fpm httpd
systemctl status httpd --no-pager
```

Otevři <http://127.0.0.1:8008/vizitka/>.

**5. Zastavení**

```sh
sudo systemctl stop httpd php-fpm
```

**Návrat do původního stavu:** `sudo dnf remove httpd php` odinstaluje programy. Složku `/var/www/html/vizitka` smaž, jen když v ní nic nepotřebuješ.
