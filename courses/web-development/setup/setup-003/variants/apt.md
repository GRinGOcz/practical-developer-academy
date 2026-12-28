Apache po instalaci na Debianu a Ubuntu hned běží a spouští se po startu počítače. Když to nechceš, použij `sudo systemctl disable apache2`. Hned po instalaci proto udělej krok 2 a server restartuj.

**1. Instalace**

```sh
sudo apt update
sudo apt install apache2 libapache2-mod-php
```

**2. Server jen pro tento počítač, port 8008**

Bez této úpravy by Apache poslouchal na všech síťových rozhraních a viděli by ho i ostatní v síti.

```sh
sudo sed -i 's/^Listen 80$/Listen 127.0.0.1:8008/' /etc/apache2/ports.conf
sudo sed -i 's/<VirtualHost \*:80>/<VirtualHost *:8008>/' /etc/apache2/sites-available/000-default.conf
sudo apache2ctl configtest
```

**3. Složka webu, do které smíš zapisovat**

```sh
sudo install -d -o "$USER" /var/www/html/vizitka
```

Zkopíruj do ní svůj `index.php` z pracovní složky, třeba `cp index.php /var/www/html/vizitka/` spuštěné v pracovní složce.

**4. Spuštění**

```sh
sudo systemctl restart apache2
systemctl status apache2 --no-pager
```

Otevři <http://127.0.0.1:8008/vizitka/>.

**5. Zastavení**

```sh
sudo systemctl stop apache2
```

**Návrat do původního stavu:** `sudo apt remove apache2 libapache2-mod-php` odinstaluje programy. Složku `/var/www/html/vizitka` smaž, jen když v ní nic nepotřebuješ.
