# mod_jdownloads_list

One jDownloads module (Joomla 5/6, jDownloads 4.x) instead of the separate modules
Related, Latest, Last Updated, Featured, Top, Most Recently Downloaded and Rated.
Not included: Stats, Tree, View Limits. Based on `mod_jdownloads_related`.

The list preset (shown as "List presets") is stored in the param `modus`. The helper has a single `getList()` that branches on `modus`.

## Tabs
- **Basic**: list preset, sorting (per preset), count, category(ies) and selection, texts
- **Display**: item display (hits, date, icon, thumbnail, category, alignment), extra fields per preset
- **Advanced**: layout, class suffix, cache

## Params
| Param | Tab | Preset | Meaning |
|---|---|---|---|
| `modus` | Basic | all | list preset: `latest`, `last_updated`, `featured`, `top`, `random` (latest in random order), `most_recently_downloaded`, `rated`, `related` |
| `text_before`, `text_after`, `title` | Basic | all | texts (language tags `{nl-NL}..{/nl-NL}` allowed) |
| `sum_view` | Basic | all | number of downloads |
| `sum_char`, `short_char`, `short_version` | Display | all | title length, truncation characters, version prefix |
| `detail_view`, `view_tooltip`, `view_tooltip_length`, `view_not_found` | Display | all | link, tooltip, "nothing found" message |
| `view_hits`, `hits_label`, `view_hits_same_line`, `hits_alignment` | Display | all | hits |
| `view_date`, `view_date_same_line`, `view_date_text`, `date_format`, `date_alignment` | Display | all | date (created; last_updated: modified; most_recently_downloaded: log_datetime) |
| `view_user`, `view_user_by`, `view_user_name` | Display | most_recently_downloaded | name of the user who downloaded |
| `view_stars`, `view_votes`, `view_stars_votes_same_line` | Display | rated | stars (`mod_jdownloads_images/star1-5.png`) and number of votes |
| `view_pics`, `view_pics_size`, `view_pics_link`, `view_numerical_list` | Display | all | icon, numbered list |
| `view_thumbnails`, `view_thumbnails_size`, `view_thumbnails_dummy`, `view_thumbnails_link` | Display | all | thumbnail |
| `cat_show`, `cat_show_type`, `cat_show_text`, `cat_show_text_color`, `cat_show_text_size`, `cat_show_as_link` | Display | all | category line |
| `alignment` | Display | all | alignment |
| `catid` | Basic | all except related | category(ies); empty = all |
| `category_filter` | Basic | related | only the category of the displayed download |
| `show_child_category_downloads`, `levels` | Basic | all | include subcategories and depth |
| `rating_min` | Basic | rated | minimum average rating in stars (0 = none) |
| `featured_only` | Basic | all except featured | featured downloads only (featured always does this) |
| `daterange_filter`, `daterange_filter_field` | Basic | related | same date as the displayed download (`created`, `modified`, `publish_up`, `publish_down`) |
| `download_ordering`, `download_ordering_updated`, `download_ordering_top`, `download_ordering_related` | Basic | latest+featured, last_updated, top, related | `a.ordering`, `a.downloads`, `a.title`, `a.id`, `a.alias`, `a.created`, `a.modified`, `rand()`; defaults `a.created`, `a.modified`, `a.downloads`, `a.title` |
| `download_ordering_rated` | Basic | rated | `ratenum` (default), `rating_count`, `downloads` |
| `download_ordering_log` | Basic | most_recently_downloaded | `log_datetime` |
| `download_ordering_direction`, `download_ordering_direction_related` | Basic | all; related | `ASC`/`DESC`; default `DESC`; related `ASC` |
| `random_pool` | Basic | all | 0 = off; N = take the first N of the list (in the chosen order) and show `sum_view` of them in random order |
| `layout`, `moduleclass_sfx`, `cache`, `cache_time` | Advanced | all | |

The sort fields are set per preset on the Basic tab. `random` is converted to `latest` with random ordering at display time.

## Related
Only works on the details page of a download (like `mod_jdownloads_related`): publish the module without a module position
and put `{loadmodule mod_jdownloads_list}` in the jDownloads details layout. The displayed download itself is not in the list.

## Layouts
`tmpl/default.php` (div) and `tmpl/table-v32.php` (table) both use `tmpl/_item.php` to build a row.

## Languages
`en-GB`, `nl-NL` and `de-DE`. The German texts are partly taken from the de-DE files of the separate modules.

## Installation
Zip `mod_jdownloads_list` (folder contents in the root of the zip) and upload via Extensions > Install.
The name differs from the existing modules, so the separate modules stay in place.
Existing instances of Latest/Featured/etc. are not converted automatically; create one instance of this module per list.
