## Zakázka: statická vizitka

Truhlářská dílna chce zatím jen jednu stránku s názvem, popisem a kontaktem. Údaje si **vymysli**.

## Požadavky

Ve své pracovní složce uprav soubor `index.html`:

1. Titulek záložky i hlavní nadpis obsahují název firmy.
2. Stránka má aspoň dva odstavce: čím se firma zabývá a jak ji kontaktovat.
3. Háčky a čárky se zobrazují správně.

## Zobraz ji dvěma způsoby

**1. Jako soubor.** Poklepej na `index.html` a přečti si adresu v prohlížeči.

**2. Přes server.** Akademie má připravený cvičný server. Otevři terminál ve složce akademie (ve
Windows v Průzkumníku pravým tlačítkem a „Otevřít v terminálu“, na Linuxu a macOS obdobně nebo příkazem
`cd cesta/ke/složce`; terminálu se věnuje další lekce) a spusť:

```sh
./pda serve setup-001
```

Na Windows:

```powershell
.\pda serve setup-001
```

Potom otevři <http://127.0.0.1:8000> a sleduj, co přibylo v terminálu. Server ukončíš stiskem Ctrl+C.

## Vyzkoušej

- Otevři <http://127.0.0.1:8000/neexistuje.html> a najdi v terminálu stavový kód.
- Ukonči server a obnov stránku. Co se stane?
