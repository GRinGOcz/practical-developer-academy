Příkaz `a2enmod` zapíná modul Apache, tady modul, který vykonává PHP.

**1. Instalace**

```sh
sudo zypper install apache2 apache2-mod_php8 php8
```

**2. Server jen pro tento počítač, port 8008**

Bez této úpravy by Apache poslouchal na všech síťových rozhraních a viděli by ho i ostatní v síti.

```sh
sudo a2enmod php8
sudo sed -i 's/^Listen 80$/Listen 127.0.0.1:8008/' /etc/apache2/listen.conf
```

**3. Složka webu, do které smíš zapisovat**

```sh
sudo install -d -o "$USER" /srv/www/htdocs/vizitka
```

Zkopíruj do ní svůj `index.php` z pracovní složky, třeba `cp index.php /srv/www/htdocs/vizitka/` spuštěné v pracovní složce.

**4. Spuštění**

```sh
sudo start_apache2 -t
sudo systemctl start apache2
systemctl status apache2 --no-pager
```

Otevři <http://127.0.0.1:8008/vizitka/>.

**5. Zastavení**

```sh
sudo systemctl stop apache2
```

**Návrat do původního stavu:** `sudo zypper remove apache2 apache2-mod_php8 php8` odinstaluje programy. Složku `/srv/www/htdocs/vizitka` smaž, jen když v ní nic nepotřebuješ.
