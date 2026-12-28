## Terminál

**Terminál** je okno, do kterého píšeš příkazy textem. Příkazy čte program zvaný **shell** (na Windows
PowerShell, na Linuxu a macOS nejčastěji bash nebo zsh). Před kurzorem je **výzva**, obvykle s názvem
složky, ve které právě jsi.

Příkaz se skládá z názvu programu a **argumentů** oddělených mezerou:

```sh
cd Dokumenty
```

`cd` je příkaz „změň složku“, `Dokumenty` říká kam. Text s mezerou patří do uvozovek.

## Cesty

**Cesta** říká, kde soubor leží.

- **Absolutní** začíná od kořene: `/home/jana/web` nebo `C:\Users\Jana\web`.
- **Relativní** se počítá od složky, kde jsi: `web/index.html`.
- `..` znamená o složku výš, `.` tuto složku. Proto `./pda` je „program pda, který leží tady“.

Na Linuxu záleží na velikosti písmen. `Web` a `web` jsou dvě různé složky.

## PATH

Když napíšeš `php`, shell neprohledá celý disk. Projde jen složky ze seznamu jménem **PATH**. Hláška
„příkaz nenalezen“ tedy znamená, že program v těch složkách není: buď nainstalovaný není, nebo leží jinde.

## Správce balíčků a repozitáře

**Balíček** je program zabalený k instalaci. **Repozitář** je sklad balíčků, kterému tvůj systém věří.
**Správce balíčků** z něj instaluje, aktualizuje a odinstalovává. Programy z něj dostávají i opravy,
proto je to lepší než stahovat instalátor z náhodného webu.

## Služby

**Služba** je program, který běží na pozadí bez okna, často od startu počítače. Webový server nebo
databáze se obvykle provozují jako služby: dají se spustit, zastavit a zjistit jejich stav.

## Uživatel a správce

Běžný účet smí měnit jen své věci. Změny systému (instalace, služby) vyžadují **správce**: na Linuxu a
macOS příkaz `sudo`, na Windows terminál spuštěný jako správce.

Pravidla, která ti ušetří potíže:

1. Než příkaz spustíš, rozlož si ho na části a řekni si, co udělá.
2. `sudo` přidávej jen tam, kde víš proč. „Zkusím to se sudo“ je cesta k rozbitému systému.
3. Nekopíruj příkazy, které stahují skript z internetu a rovnou ho spouštějí.

Akademie žádný příkaz z lekce sama nespustí. Zkopíruješ ho a zadáš ve svém terminálu.
