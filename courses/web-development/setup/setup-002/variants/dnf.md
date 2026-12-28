Žádný z příkazů nic neinstaluje ani nemění a nepotřebuje `sudo`.

**Který systém a jaký procesor**

```sh
cat /etc/os-release
uname -m
```

V řádku `PRETTY_NAME` je název systému (u některých odvozených distribucí jméno té původní).
`x86_64` je běžný procesor Intel nebo AMD, `aarch64` je ARM.

**Je PHP nainstalované?**

```sh
command -v php
```

Vypíše cestu k programu. Když nevypíše nic, v PATH žádné PHP není. To je v pořádku.

**Jakou verzi PHP nabízí správce balíčků (DNF)**

```sh
dnf info php-cli
```

Řádek `Version` ukazuje nabízenou verzi. Příkaz si může nejdřív stáhnout seznam balíčků. Kurz potřebuje PHP 8.4 nebo novější; například Rocky Linux 10 nabízí ve výchozím repozitáři jen 8.3, to se řeší až při instalaci.

**Které porty někdo používá**

```sh
ss -ltn
```

Každý řádek `LISTEN` je program čekající na spojení; za poslední dvojtečkou ve sloupci místní adresy je port.
