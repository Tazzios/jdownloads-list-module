<?php
/**
* @package mod_jdownloads_list
* @copyright (C) 2018 - 2026 Arno Betz (original jDownloads modules)
* @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
* @author Arno Betz http://www.jDownloads.com
*
* One module for the jDownloads lists: related, latest, last updated, featured, top,
* most recently downloaded and rated. The list type is set with the parameter 'modus'.
* It is only for jDownloads 4.0 and later (Support: www.jDownloads.com)
*/

\defined('_JEXEC') || die;

use JDownloads\Module\JDownloadsList\Site\Helper\JDownloadsListHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Helper\ModuleHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

use Joomla\Database\DatabaseInterface;

$classname = 'JDownloads\Module\JDownloadsList\Site\Helper\JDownloadsListHelper';

if (!class_exists($classname)) {
    $path = JPATH_SITE . '/modules/mod_jdownloads_list/src/Helper/JDownloadsListHelper.php';

    if (is_file($path)) {
        require_once $path;
    }
    else {
        return false;
    }
}

$app   = Factory::getApplication();
$db    = Factory::getContainer()->get(DatabaseInterface::class);
$input = $app->getInput();

JDownloadsListHelper::applyPreset($params);
$modus  = JDownloadsListHelper::getModus($params);
$option = 'com_jdownloads';

// The Related mode works only on the details page of a download
$id = 0;

if ($modus === 'related') {
    if ($input->get('option') != 'com_jdownloads') {
        return;
    }

    $id    = (int) $input->get('id');
    $catid = (int) $input->get('catid');

    if (!$catid && $id) {
        $db->setQuery($db->getQuery(true)
            ->select($db->quoteName('catid'))
            ->from($db->quoteName('#__jdownloads_files'))
            ->where($db->quoteName('id') . ' = ' . $id));
        $catid = (int) $db->loadResult();
    }

    if (!$catid || !$id) {
        return;
    }

    $catids = [$catid];
}
else {
    // The categories that are selected in the Filter tab (none = all categories)
    $catids = array_filter(array_map('intval', (array) $params->get('catid', [])));
}

// Bootstrap tooltip only. The CSS of the jDownloads modules comes from the component.
HTMLHelper::_('bootstrap.tooltip', '.has-tooltip');
Factory::getApplication()->getDocument()->addStyleSheet(Uri::base() . 'components/com_jdownloads/assets/css/jdownloads_modules.css');

// Menu item for the root of the downloads (fallback for links)
$Itemid = (int) $input->get('Itemid');
$db->setQuery("SELECT id from #__menu WHERE link = 'index.php?option=com_jdownloads&view=categories' and published = 1 AND client_id = 0");
$root_itemid = $db->loadResult();

if ($root_itemid) {
    $Itemid = $root_itemid;
}

// jDownloads configuration: do the links run the download without a summary/details page?
$jdparams               = $app->getParams('com_jdownloads');
$direct_download_config = $jdparams->get('direct_download');
$detail_view_config     = $jdparams->get('view_detailsite');

// Texts with optional language tags: {en-GB}text{/en-GB}
$lang_text = static function ($name, $before = '', $after = '') use ($params) {
    $value = trim((string) $params->get($name, ''));

    if ($value === '') {
        return '';
    }

    return $before . JDownloadsListHelper::getOnlyLanguageSubstring($value) . $after;
};

$text_before   = $lang_text('text_before');
$text_after    = $lang_text('text_after');
$title_text    = $lang_text('title');
$hits_label    = $lang_text('hits_label');
$view_date_text = $lang_text('view_date_text', '', ' ');
$cat_show_text = $lang_text('cat_show_text', ' ', ' ');
$view_user_by  = $lang_text('view_user_by');
$view_user_name = $lang_text('view_user_name');

$view_not_found        = \intval($params->get('view_not_found', 1));
$sum_view              = \intval($params->get('sum_view', 5));
$sum_char              = \intval($params->get('sum_char', 0));
$short_char            = $params->get('short_char', '');
$short_version         = $params->get('short_version', '');
$detail_view           = $params->get('detail_view', 1);
$view_hits             = $params->get('view_hits', 1);
$view_hits_same_line   = $params->get('view_hits_same_line', 1);
$hits_alignment        = $params->get('hits_alignment', 'left');
$view_date             = $params->get('view_date', 0);
$view_date_same_line   = $params->get('view_date_same_line', 0);
$date_format           = $params->get('date_format', Text::_('DATE_FORMAT_LC4'));
$date_alignment        = $params->get('date_alignment', 'left');
$view_user             = $params->get('view_user', 1);
$view_stars            = \intval($params->get('view_stars', 1));
$view_votes            = \intval($params->get('view_votes', 1));
$view_stars_votes_same_line = \intval($params->get('view_stars_votes_same_line', 1));
$view_pics             = $params->get('view_pics', 1);
$view_pics_size        = $params->get('view_pics_size', 18);
$view_pics_link        = $params->get('view_pics_link', 1);
$view_numerical_list   = $params->get('view_numerical_list', 0);
$view_thumbnails       = $params->get('view_thumbnails', 0);
$view_thumbnails_size  = $params->get('view_thumbnails_size', 40);
$view_thumbnails_dummy = $params->get('view_thumbnails_dummy', 1);
$view_thumbnails_link  = $params->get('view_thumbnails_link', 1);
$cat_show              = $params->get('cat_show', 1);
$cat_show_type         = $params->get('cat_show_type', 'all');
$cat_show_text_color   = $params->get('cat_show_text_color', '#808080');
$cat_show_text_size    = $params->get('cat_show_text_size', '8pt');
$cat_show_as_link      = $params->get('cat_show_as_link', 1);
$view_tooltip          = $params->get('view_tooltip', 1);
$view_tooltip_length   = \intval($params->get('view_tooltip_length', 250));
$alignment             = $params->get('alignment', 'left');

$moduleclass_sfx = $params->get('moduleclass_sfx', '');

if ($moduleclass_sfx != '') {
    $moduleclass_sfx = htmlspecialchars($moduleclass_sfx);
}

$thumbfolder = Uri::base() . 'images/jdownloads/screenshots/thumbnails/';
$image_dir   = Uri::root(true) . '/modules/mod_jdownloads_list/mod_jdownloads_images/';
$border      = '0';

// Layout. The old 'alternate' layouts of jD 3.2 are replaced by the default layout.
$layout = $params->get('layout', 'default');

if (strpos($layout, 'alternate') !== false) {
    $layout = '_:default';
}

$files = JDownloadsListHelper::getList($params, $catids, $id);

if (!$files && !$view_not_found) {
    return;
}

require ModuleHelper::getLayoutPath('mod_jdownloads_list', $layout);
