**Nabízí tvůj systém dost nové PHP?**

```sh
sudo apt update
apt-cache policy php-cli
```

Na řádku `Candidate` (v češtině `Kandidát`) je verze, která by se nainstalovala, například `2:8.4+96`. Když za
dvojtečkou není aspoň **8.4**, **nic neinstaluj**: Ubuntu 24.04 a distribuce z něj odvozené nabízejí starší PHP.
Lekci přeskoč a pokračuj se cvičným serverem akademie.

**1. Instalace PHP pro terminál a rozšíření**

```sh
sudo apt install php-cli php-mbstring php-sqlite3
```

**2. Ověření**

```sh
php -v
php --ini
php -m
```

`-v` vypíše verzi, `--ini` soubory s nastavením, `-m` zapnutá rozšíření. Ve výpisu hledej `mbstring`,
`PDO` a `pdo_sqlite`.
