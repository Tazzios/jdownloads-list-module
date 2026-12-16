# jDownloads list module

One jDownloads module (Joomla 5/6, jDownloads 4.x) instead of several separate modules.
The module lives in [`mod_jdownloads_list`](mod_jdownloads_list/README.md). Based on `mod_jdownloads_related`.

## Which modules does it replace?
Each separate module is now a preset under **List presets**:

| Separate module | Preset |
|---|---|
| Latest | `latest` |
| Last Updated | `last_updated` |
| Featured | `featured` |
| Top | `top` |
| Most Recently Downloaded | `most_recently_downloaded` |
| Rated | `rated` |
| Related | `related` |

**New** (not available as a separate module):
- Preset `random`: random order.
- Random pool: take the first N downloads and show a number of them at random.

**Not included:** Stats, Tree, View Limits.

## Benefits
- One module to configure: text, layout, count and display in one place instead of seven forms.
- Include subcategories (with depth) for every preset; previously only in Related.
- Choose the sort field and direction per preset.
- "Featured only" filter for every preset except Featured.
- Minimum rating for Rated.
- Same display options (thumbnail, category, tooltip, numbered list, date) for every preset.
- Two layouts (div and table) sharing one item template.
- Languages: en-GB, nl-NL, de-DE.

See [mod_jdownloads_list/README.md](mod_jdownloads_list/README.md) for all parameters.
