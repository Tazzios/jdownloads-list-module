# mod_jdownloads_list

Eén jDownloads-module (Joomla 5/6, jDownloads 4.x) in plaats van de losse modules
Related, Latest, Last Updated, Featured, Top, Most Recently Downloaded en Rated.
Niet opgenomen: Stats, Tree, View Limits. Gebaseerd op `mod_jdownloads_related`.

Het lijsttype (in de interface "List presets") staat in de param `modus`. De Helper heeft één `getList()` die op `modus` vertakt.

## Tabbladen
- **Basic**: lijsttype, sortering (per lijsttype), aantal, categorie(ën) en selectie, teksten
- **Display**: weergave (item, hits, datum, icoon, thumbnail, categorie, uitlijning), per lijsttype extra velden
- **Advanced**: layout, class suffix, cache

## Params
| Param | Tab | Modus | Betekenis |
|---|---|---|---|
| `modus` | Basic | alle | lijstpreset: `latest`, `last_updated`, `featured`, `top`, `random` (latest in willekeurige volgorde), `most_recently_downloaded`, `rated`, `related` |
| `text_before`, `text_after`, `title` | Basic | alle | teksten (taaltags `{nl-NL}..{/nl-NL}` mogelijk) |
| `sum_view` | Basic | alle | aantal downloads |
| `sum_char`, `short_char`, `short_version` | Display | alle | aantal, titel inkorten, versie-prefix |
| `detail_view`, `view_tooltip`, `view_tooltip_length`, `view_not_found` | Display | alle | link, tooltip, melding "niets gevonden" |
| `view_hits`, `hits_label`, `view_hits_same_line`, `hits_alignment` | Display | alle | hits |
| `view_date`, `view_date_same_line`, `view_date_text`, `date_format`, `date_alignment` | Display | alle | datum (created; last_updated: modified; most_recently_downloaded: log_datetime) |
| `view_user`, `view_user_by`, `view_user_name` | Display | most_recently_downloaded | gebruikersnaam van de downloader |
| `view_stars`, `view_votes`, `view_stars_votes_same_line` | Display | rated | sterren (`mod_jdownloads_images/star1-5.png`) en aantal stemmen |
| `view_pics`, `view_pics_size`, `view_pics_link`, `view_numerical_list` | Display | alle | icoon, genummerd |
| `view_thumbnails`, `view_thumbnails_size`, `view_thumbnails_dummy`, `view_thumbnails_link` | Display | alle | thumbnail |
| `cat_show`, `cat_show_type`, `cat_show_text`, `cat_show_text_color`, `cat_show_text_size`, `cat_show_as_link` | Display | alle | categorieregel |
| `alignment` | Display | alle | uitlijning |
| `catid` | Basic | alle behalve related | categorie(ën); leeg = alle |
| `category_filter` | Basic | related | alleen de categorie van de getoonde download |
| `show_child_category_downloads`, `levels` | Basic | alle | subcategorieën meenemen en diepte |
| `rating_min` | Basic | rated | minimale gemiddelde beoordeling in sterren (0 = geen) |
| `featured_only` | Basic | alle behalve featured | alleen uitgelichte downloads (featured doet dit altijd) |
| `daterange_filter`, `daterange_filter_field` | Basic | related | zelfde datum als de getoonde download (`created`, `modified`, `publish_up`, `publish_down`) |
| `download_ordering`, `download_ordering_updated`, `download_ordering_top`, `download_ordering_related` | Basic | latest+featured, last_updated, top, related | `a.ordering`, `a.downloads`, `a.title`, `a.id`, `a.alias`, `a.created`, `a.modified`, `rand()`; standaard `a.created`, `a.modified`, `a.downloads`, `a.title` |
| `download_ordering_rated` | Basic | rated | `ratenum` (standaard), `rating_count`, `downloads` |
| `download_ordering_log` | Basic | most_recently_downloaded | `log_datetime` |
| `download_ordering_direction`, `download_ordering_direction_related` | Basic | alle; related | `ASC`/`DESC`; standaard `DESC`; related `ASC` |
| `random_pool` | Basic | alle | 0 = uit; N = neem de eerste N van de lijst (in de gekozen volgorde) en toon er `sum_view` van in willekeurige volgorde |
| `layout`, `moduleclass_sfx`, `cache`, `cache_time` | Advanced | alle | |

De sorteervelden staan per lijsttype bij Basic. `random` wordt bij het tonen omgezet naar `latest` met willekeurige sortering.

## Related
Werkt alleen op de details-pagina van een download (zoals `mod_jdownloads_related`): module publiceren zonder
modulepositie en `{loadmodule mod_jdownloads_list}` in de jDownloads details-layout zetten. De getoonde download zelf staat niet in de lijst.

## Layouts
`tmpl/default.php` (div) en `tmpl/table-v32.php` (tabel) gebruiken beide `tmpl/_item.php` voor het opbouwen van een regel.

## Talen
`en-GB`, `nl-NL` en `de-DE`. De Duitse teksten zijn deels overgenomen uit de de-DE-bestanden van de losse modules.

## Installatie
`mod_jdownloads_list` zippen (de map-inhoud in de root van de zip) en via Extensies > Installeren uploaden.
De naam verschilt van de bestaande modules, dus de losse modules blijven staan.
Bestaande instanties van Latest/Featured/enz. worden niet automatisch omgezet; maak per lijst een instantie van deze module aan.
