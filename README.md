# jDownloads list module

Eén jDownloads-module (Joomla 5/6, jDownloads 4.x) in plaats van meerdere losse modules.
De module zit in [`mod_jdownloads_list`](mod_jdownloads_list/README.md). Gebaseerd op `mod_jdownloads_related`.

## Welke modules vervangt deze?
Elke losse module is nu een preset bij **List presets**:

| Losse module | Preset |
|---|---|
| Latest | `latest` |
| Last Updated | `last_updated` |
| Featured | `featured` |
| Top | `top` |
| Most Recently Downloaded | `most_recently_downloaded` |
| Rated | `rated` |
| Related | `related` |

**Nieuw** (bestond niet als losse module):
- Preset `random`: willekeurige volgorde.
- Random pool: kies uit de eerste N downloads er een aantal willekeurig.

**Niet opgenomen:** Stats, Tree, View Limits.

## Voordelen
- Eén module om in te stellen: tekst, layout, aantal en weergave op één plek, in plaats van zeven formulieren.
- Subcategorieën meenemen (incl. diepte) bij alle presets; voorheen alleen in Related.
- Zelf sorteerveld en richting kiezen per preset.
- Filter "alleen uitgelichte" bij alle presets behalve Featured.
- Minimale beoordeling bij Rated.
- Dezelfde weergaveopties (thumbnail, categorie, tooltip, genummerde lijst, datum) bij alle presets.
- Twee layouts (div en tabel) met één gedeelde itemweergave.
- Talen: en-GB, nl-NL, de-DE.

Zie [mod_jdownloads_list/README.md](mod_jdownloads_list/README.md) voor alle parameters.
