## Nevím, kde otevřít terminál

Na Windows stiskni klávesu Windows a napiš „Terminál“. Na macOS otevři Spotlight (Cmd+mezerník) a napiš
„Terminál“. Na Linuxu hledej v nabídce aplikací „Terminál“ nebo „Konzole“.

## Příkaz nic nevypsal

U hledání programu je prázdný výsledek odpověď: program v PATH není. Zapiš to tak.

## Ve výpisu portů se nevyznám

Hledej jen číslo portu u místní adresy: na Linuxu za poslední dvojtečkou, na macOS za poslední tečkou, na
Windows ve sloupci `LocalPort`. Adresa `127.0.0.1` znamená, že program přijímá
spojení jen z tvého počítače; `0.0.0.0` nebo `*`, že i z okolní sítě.
