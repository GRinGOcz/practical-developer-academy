Příkazy zadej do aplikace Terminál. Nic neinstalují ani nemění a nepotřebují `sudo`.

**Který systém a jaký procesor**

```sh
sw_vers
uname -m
```

**Je PHP nainstalované?**

```sh
command -v php
```

**Správce balíčků Homebrew (nemusí být nainstalovaný)**

```sh
command -v brew
```

**Které porty někdo používá**

```sh
lsof -nP -iTCP -sTCP:LISTEN
```
