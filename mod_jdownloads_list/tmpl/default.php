<?php
/**
* @package mod_jdownloads_list
* @copyright (C) 2018 - 2026 Arno Betz (original jDownloads modules)
* @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
*
* Default layout (divs). Used for all modes of the module.
*/

\defined('_JEXEC') || die;

use JDownloads\Component\JDownloads\Site\Helper\JDHelper;

use Joomla\CMS\Language\Text;

// Path to the mime type image folder (for the file symbols)
$file_pic_folder = JDHelper::getFileTypeIconPath($jdparams->get('selected_file_type_icon_set'));

$num  = 0;
$html = '<div style="width:100%;" class="moduletable' . $moduleclass_sfx . '">';

if ($title_text !== '') {
    $html .= '<div class="jd_module_title" style="clear:both;text-align:' . $alignment . '">' . $title_text . '</div>';
}

if ($text_before !== '') {
    $html .= '<div class="jd_module_before" style="clear:both;text-align:' . $alignment . '">' . $text_before . '</div>';
}

if ($files) {
    foreach ($files as $i => $item) {
        include __DIR__ . '/_item.php';

        $html .= '<div style="clear:both;"></div>';

        // Parts that are shown on the same line as the title
        $inline = '';

        if ($r['rating'] !== '' && $view_stars_votes_same_line) {
            $inline .= '&nbsp;' . $r['rating'];
        }

        if ($r['hits'] !== '' && $view_hits_same_line) {
            $inline .= '<span style="text-align:' . $hits_alignment . ';">&nbsp;' . $r['hits'] . '</span>';
        }

        if ($r['date'] !== '' && $view_date_same_line) {
            $inline .= '<span class="jd_module_date_sameline" style="text-align:' . $date_alignment . ';">&nbsp;' . $r['date'] . '</span>';
        }

        $html .= '<div class="jd_module_link" style="text-align:' . $alignment . '">' . $r['main'] . $inline . '</div>';

        // Parts on their own line
        if ($r['rating'] !== '' && !$view_stars_votes_same_line) {
            $html .= '<div style="text-align:' . $alignment . ';">' . $r['rating'] . '</div>';
        }

        if ($r['hits'] !== '' && !$view_hits_same_line) {
            $html .= '<div style="text-align:' . $hits_alignment . ';">' . $r['hits'] . '</div>';
        }

        if ($r['date'] !== '' && !$view_date_same_line) {
            $html .= '<div class="jd_module_date_newline" style="text-align:' . $date_alignment . ';">' . $r['date'] . '</div>';
        }

        if ($r['user'] !== '') {
            $html .= '<div style="text-align:' . $date_alignment . ';">' . $r['user'] . '</div>';
        }

        if ($r['thumbnail'] !== '') {
            $html .= '<div style="text-align:' . $alignment . ';">' . $r['thumbnail'] . '</div>';
        }

        if ($r['category'] !== '') {
            $html .= '<div style="text-align:' . $alignment . ';font-size:' . $cat_show_text_size . '; color:' . $cat_show_text_color . ';">' . $r['category'] . '</div>';
        }
    }

    $html .= '<div style="clear:both;"></div>';

    if ($text_after !== '') {
        $html .= '<div style="margin-bottom:10px; display:block; text-align:' . $alignment . ';">' . $text_after . '</div>';
    }
}
elseif ($view_not_found) {
    $html .= '<div style="text-align:' . $alignment . ';">' . Text::_('MOD_JDOWNLOADS_LIST_NO_ITEMS_FOUND') . '</div>';
}

$html .= '<hr style="clear:both;width:100%;height:2px;border-width:0;color:#ccc;background-color:#ccc">';

echo $html . '</div>';
