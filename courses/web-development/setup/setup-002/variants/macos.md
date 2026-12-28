Příkazy zadej do aplikace Terminál. Nic neinstalují ani nemění a nepotřebují `sudo`.

**Který systém a jaký procesor**

```sh
sw_vers
uname -m
```

`arm64` je Apple Silicon, `x86_64` procesor Intel.

**Je PHP nainstalované?**

```sh
command -v php
```

Vypíše cestu k programu. Když nevypíše nic, v PATH žádné PHP není. To je v pořádku.

**Správce balíčků Homebrew (nemusí být nainstalovaný)**

```sh
command -v brew
```

Prázdný výsledek znamená, že Homebrew nainstalovaný není.

**Které porty někdo používá**

```sh
netstat -an -p tcp | grep LISTEN
```

Každý řádek je program čekající na spojení. Port je číslo za poslední **tečkou** ve sloupci místní adresy.
