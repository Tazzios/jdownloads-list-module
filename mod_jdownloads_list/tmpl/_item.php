<?php
/**
* @package mod_jdownloads_list
* @copyright (C) 2018 - 2026 Arno Betz (original jDownloads modules)
* @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
*
* Shared by the layouts default.php and table-v32.php (a file name with a leading underscore is not
* offered as layout in the module settings). Builds the HTML parts of one download in $r.
*
* In:  $item (download), $i (index), $num (counter for the numerical list) and the variables of the module file
* Out: $r (array of html parts)
*/

\defined('_JEXEC') || die;

use JDownloads\Module\JDownloadsList\Site\Helper\JDownloadsListHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

use Joomla\String\StringHelper;

$r = [
    'link'      => '',
    'main'      => '',   // number, icon and title (with link)
    'hits'      => '',
    'date'      => '',
    'rating'    => '',
    'user'      => '',
    'thumbnail' => '',
    'category'  => '',
];

$item_title   = $item->title;
$item_release = $item->release;

// Shorten the title when required
if ($sum_char > 0) {
    $total = \strlen($item_title) + \strlen($item_release) + \strlen($short_version) + 1;

    if ($total > $sum_char) {
        $item_title   = StringHelper::substr($item_title, 0, $sum_char) . $short_char;
        $item_release = '';
    }
}

$link      = JDownloadsListHelper::buildLink($item, $detail_view, $detail_view_config, $direct_download_config, $Itemid);
$r['link'] = $link;

// Icon
$files_pic = '';

if ($view_pics && $item->file_pic != '') {
    $pic_size  = (int) $view_pics_size;
    $pic_start = $view_pics_link ? '<a href="' . $link . '">' : '';
    $pic_end   = $view_pics_link ? '</a>' : '';
    $files_pic = $pic_start . '<img src="' . $file_pic_folder . $item->file_pic . '" style="text-align:top;border:0px;" width="' . $pic_size
               . '" height="' . $pic_size . '" alt="' . substr($item->file_pic, 0, -4) . '-' . $i . '"/>' . $pic_end;
}

// Numerical list
$number = '';

if ($view_numerical_list) {
    $num++;
    $number = $num . '. ';
}

// Title, version and tooltip with the description
$version_msg = '';

if ($item_release) {
    $version_msg = '&nbsp;' . $short_version . $item_release;
}

$description = HTMLHelper::_('string.truncate', $item->description, $view_tooltip_length, true, false);

if ($view_tooltip && $description != '') {
    $tip_id    = 'tip-' . (int) $item->id . '-' . (int) $item->catid . '-' . $module->id;
    $title_esc = htmlspecialchars($item_title, ENT_QUOTES, 'UTF-8');
    $tooltip   = '<strong><small>' . htmlspecialchars(Text::_('MOD_JDOWNLOADS_LIST_DESCRIPTION_TITLE'), ENT_QUOTES, 'UTF-8')
               . '</small></strong><br><small>' . $description . '</small>';

    $link_text = '<a href="' . $link . '" aria-describedby="' . $tip_id . '">' . $title_esc . '</a>' . $version_msg
               . '<div role="tooltip" id="' . $tip_id . '">' . $tooltip . '</div>';
}
else {
    $link_text = '<a href="' . $link . '">' . $item_title . '</a>' . $version_msg;
}

$r['main'] = $number . $files_pic . $link_text;

// Hits
if ($view_hits && $item->downloads) {
    $r['hits'] = $hits_label . JDownloadsListHelper::strToNumber($item->downloads);
}

// Date (created, modified or download date, depending on the mode)
if ($view_date && $item->display_date) {
    $r['date'] = $view_date_text . substr(HTMLHelper::Date($item->display_date, $date_format), 0, 10);
}

// Rating: stars and votes (mode 'rated')
if ($modus === 'rated' && ($view_stars || $view_votes)) {
    $rating = '';

    if ($view_stars) {
        $num_stars = max(1, min(5, (int) ($item->ratenum / 20)));
        $rating   .= '<span><img src="' . $image_dir . 'star' . $num_stars . '.png" width="70" height="14" style="vertical-align:top;border:0;" alt="star'
                   . $num_stars . '-' . $i . '"/></span>';
    }

    if ($view_votes) {
        $votes_text = ((int) $item->rating_count === 1) ? Text::_('MOD_JDOWNLOADS_LIST_JDVOTE_VOTE') : Text::_('MOD_JDOWNLOADS_LIST_JDVOTE_VOTES');
        $rating    .= '<span style="font-size:95%;">&nbsp;' . (int) $item->rating_count . ' ' . $votes_text . '</span>';
    }

    $r['rating'] = $rating;
}

// User name (mode 'most_recently_downloaded')
if ($modus === 'most_recently_downloaded' && $view_user) {
    $user_name = $item->username ?: $view_user_name;

    if ($user_name) {
        $r['user'] = ($view_user_by ? $view_user_by . '&nbsp;' : '') . htmlspecialchars($user_name, ENT_QUOTES, 'UTF-8');
    }
}

// First screenshot as thumbnail
if ($view_thumbnails) {
    $first_image = '';

    if ($item->images) {
        $images      = explode('|', $item->images);
        $first_image = $images[0];
    }

    $pic_start = $view_thumbnails_link ? '<a href="' . $link . '">' : '';
    $pic_end   = $view_thumbnails_link ? '</a>' : '';
    $size      = (int) $view_thumbnails_size;

    if ($first_image) {
        $r['thumbnail'] = $pic_start . '<img class="img jd_module_thumbnail" src="' . $thumbfolder . $first_image . '" style="text-align:top;padding:5px;border:'
                        . $border . ';" width="' . $size . '" height="' . $size . '" alt="' . htmlspecialchars($item->title, ENT_QUOTES, 'UTF-8') . '-' . $i . '"/>' . $pic_end;
    }
    elseif ($view_thumbnails_dummy) {
        $r['thumbnail'] = $pic_start . '<img class="img jd_module_thumbnail" src="' . $thumbfolder . 'no_pic.png" style="text-align:top;padding:5px;border:'
                        . $border . ';" width="' . $size . '" height="' . $size . '" alt="no_pic-' . $i . '"/>' . $pic_end;
    }
}

// Category
if ($cat_show && $item->catid > 1) {
    $cat_name = $item->category_title;

    if ($cat_show_type !== 'containing' && $item->category_cat_dir_parent) {
        $cat_name = $item->category_cat_dir_parent . '/' . $cat_name;
    }

    if ($cat_name !== '') {
        if ($cat_show_as_link) {
            $cat_name = '<a href="' . JDownloadsListHelper::buildCategoryLink($item, $Itemid) . '">' . $cat_name . '</a>';
        }
        $r['category'] = $cat_show_text . $cat_name;
    }
}
