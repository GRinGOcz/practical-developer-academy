## Ukázka: procházení složek

Jiná zakázka než tvoje: fotografka má na disku složku webu a chceš zjistit, co v ní je. Tyto příkazy
fungují v PowerShellu i na Linuxu a macOS.

```sh
cd fotografka
pwd
ls
cd ..
```

- `cd fotografka` vstoupí do složky,
- `pwd` vypíše, kde jsi,
- `ls` vypíše obsah,
- `cd ..` se vrátí o úroveň výš.

## Jak číst chybovou hlášku

```text
bash: phpp: command not found
```

Zleva: kdo hlášku píše (`bash`), čeho se týká (`phpp`) a co je špatně (příkaz nenalezen). Tady jde o
překlep.
