<?php
/**
* @package mod_jdownloads_list
* @copyright (C) 2018 - 2026 Arno Betz (original jDownloads modules)
* @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
*
* Table layout (from jDownloads 3.2). Used for all modes of the module.
*/

\defined('_JEXEC') || die;

use JDownloads\Component\JDownloads\Site\Helper\JDHelper;

use Joomla\CMS\Language\Text;

// Path to the mime type image folder (for the file symbols)
$file_pic_folder = JDHelper::getFileTypeIconPath($jdparams->get('selected_file_type_icon_set'));

$num  = 0;
$html = '<table style="width:100%;" class="moduletable' . $moduleclass_sfx . '">';

if ($title_text !== '') {
    $html .= '<tr><td colspan="4"><b>' . $title_text . '</b></td></tr>';
}

if ($text_before !== '') {
    $html .= '<tr class="jd_module_before" style="text-align:' . $alignment . ';"><td colspan="4">' . $text_before . '</td></tr>';
}

if ($files) {
    foreach ($files as $i => $item) {
        include __DIR__ . '/_item.php';

        // First row: title and the parts that are shown on the same line
        $html .= '<tr style="vertical-align:top;"><td style="text-align:' . $alignment . '">' . $r['main'] . '</td>';

        $second = [];

        if ($r['rating'] !== '') {
            if ($view_stars_votes_same_line) {
                $html .= '<td>' . $r['rating'] . '</td>';
            }
            else {
                $second[] = '<td style="text-align:' . $alignment . ';">' . $r['rating'] . '</td>';
            }
        }

        if ($r['hits'] !== '') {
            if ($view_hits_same_line) {
                $html .= '<td style="text-align:' . $hits_alignment . ';">&nbsp;' . $r['hits'] . '</td>';
            }
            else {
                $second[] = '<td style="text-align:' . $hits_alignment . ';">' . $r['hits'] . '</td>';
            }
        }

        if ($r['date'] !== '') {
            if ($view_date_same_line) {
                $html .= '<td style="text-align:' . $date_alignment . ';"><small>&nbsp;' . $r['date'] . '&nbsp;</small></td>';
            }
            else {
                $second[] = '<td style="text-align:' . $date_alignment . ';"><small>' . $r['date'] . '</small></td>';
            }
        }

        $html .= '</tr>';

        // Parts on their own row
        foreach ($second as $cell) {
            $html .= '<tr style="vertical-align:top;">' . $cell . '</tr>';
        }

        if ($r['user'] !== '') {
            $html .= '<tr style="vertical-align:top;"><td style="text-align:' . $date_alignment . ';"><small>' . $r['user'] . '</small></td></tr>';
        }

        if ($r['thumbnail'] !== '') {
            $html .= '<tr style="vertical-align:top;"><td style="text-align:' . $alignment . ';">' . $r['thumbnail'] . '</td></tr>';
        }

        if ($r['category'] !== '') {
            $html .= '<tr style="vertical-align:top;"><td style="text-align:' . $alignment . ';font-size:' . $cat_show_text_size . '; color:' . $cat_show_text_color . ';">' . $r['category'] . '</td></tr>';
        }
    }

    if ($text_after !== '') {
        $html .= '<tr class="jd_module_after" style="text-align:' . $alignment . ';"><td colspan="4">' . $text_after . '</td></tr>';
    }
}
elseif ($view_not_found) {
    $html .= '<tr><td>' . Text::_('MOD_JDOWNLOADS_LIST_NO_ITEMS_FOUND') . '</td></tr>';
}

echo $html . '</table>';
