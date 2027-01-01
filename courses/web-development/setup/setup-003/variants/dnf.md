Na Fedoře a příbuzných PHP obsluhuje samostatná služba `php-fpm`, proto se spouštějí dvě. Lekce potřebuje PHP 8.4 nebo novější, ověř si to podle lekce 00.02. Rocky Linux, AlmaLinux a RHEL mohou nabízet starší; potom zatím zůstaň u cvičného serveru akademie.

**0. Máš už na počítači webový server?**

```sh
rpm -qa httpd nginx
ss -tln | grep -E ':(80|8008) '
```

Pokud něco z toho vypíše program nebo obsazený port a server jsi nenainstaloval(a) kvůli tomuto postupu, **tady skonči**.
Postup mu mění port i nastavení a návrat ho odinstaluje. Lekci přeskoč a pokračuj se cvičným serverem akademie.

**1. Instalace**

```sh
sudo dnf install httpd php
```

**2. Server jen pro tento počítač, port 8008**

Bez této úpravy by Apache poslouchal na všech síťových rozhraních a viděli by ho i ostatní v síti.

```sh
test -e /etc/httpd/conf/httpd.conf.zaloha || sudo cp /etc/httpd/conf/httpd.conf /etc/httpd/conf/httpd.conf.zaloha
sudo sed -i 's/^Listen 80$/Listen 127.0.0.1:8008/' /etc/httpd/conf/httpd.conf
sudo apachectl configtest
```

Záloha vznikne jen napoprvé, při opakování bloku se nepřepíše.

**3. Složka webu, do které smíš zapisovat**

```sh
sudo install -d -o "$USER" /var/www/html/vizitka
```

Zkopíruj do ní svůj `index.php` z pracovní složky lekce 00.03, třeba `cp index.php /var/www/html/vizitka/` spuštěné v pracovní složce.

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

**Návrat do původního stavu:** `sudo dnf remove httpd php` odinstaluje programy. Udělej to jen s tím, co jsi nainstaloval(a) v tomto postupu, PHP z dřívějška z příkazu vynech. Složku `/var/www/html/vizitka` smaž, jen když v ní nic nepotřebuješ.
