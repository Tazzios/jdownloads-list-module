<?php
/**
* @package mod_jdownloads_list
* @copyright (C) 2018 - 2026 Arno Betz (original jDownloads modules)
* @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
* @author Arno Betz http://www.jDownloads.com
*
* Combined list module for jDownloads 4.x. It replaces the modules Related, Latest,
* Last Updated, Featured, Top, Most Recently Downloaded and Rated. The list type
* is selected with the parameter 'modus'.
*/

namespace JDownloads\Module\JDownloadsList\Site\Helper;

\defined('_JEXEC') || die;

use JDownloads\Component\JDownloads\Site\Helper\RouteHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

use Joomla\Database\DatabaseInterface;

abstract class JDownloadsListHelper
{
    public const MODES = [
        'related',
        'latest',
        'last_updated',
        'featured',
        'top',
        'most_recently_downloaded',
        'rated',
    ];

    /** Default ordering (column, direction) per mode when no valid ordering is set (fallback). */
    private const DEFAULT_ORDER = [
        'related'      => ['a.title', 'ASC'],
        'latest'       => ['a.created', 'DESC'],
        'last_updated' => ['a.modified', 'DESC'],
        'featured'     => ['a.created', 'DESC'],
        'top'          => ['a.downloads', 'DESC'],
    ];

    /** Columns that may be chosen as ordering for the modes served by the Downloads model. */
    private const MODEL_ORDER_COLUMNS = [
        'a.ordering', 'a.downloads', 'a.title', 'a.id', 'a.alias', 'a.created', 'a.modified', 'rand()',
    ];

    /** Columns that may be chosen for the date-range filter of the related mode. */
    private const DATE_COLUMNS = ['created', 'modified', 'publish_up', 'publish_down'];

    /**
     * The list preset 'random' is the latest list in random order: map it to the latest mode with random ordering.
     */
    public static function applyPreset($params): void
    {
        $modus = (string) $params->get('modus', 'latest');

        if ($modus === 'random') {
            $params->set('modus', 'latest');
            $params->set('download_ordering', 'rand()');
            $params->set('random_pool', 0);
        }
    }

    /**
     * Return the validated mode of the module.
     */
    public static function getModus($params): string
    {
        $modus = (string) $params->get('modus', 'latest');

        return \in_array($modus, self::MODES, true) ? $modus : 'latest';
    }

    /**
     * Get the list of downloads for the mode that is set in the module params.
     *
     * @param   \Joomla\Registry\Registry  $params   Module params
     * @param   array                      $catids   Category IDs (related: the current category; other modes: the selected categories)
     * @param   int                        $id       ID of the download that is shown at the moment (related mode only)
     *
     * @return  array
     */
    public static function getList(&$params, $catids = [], $id = 0)
    {
        $modus  = self::getModus($params);
        $catids = array_values(array_filter(array_map('intval', (array) $catids)));
        $id     = (int) $id;

        switch ($modus) {
            case 'rated':
                $items = self::getRated($params, $catids);
                break;

            case 'most_recently_downloaded':
                $items = self::getMostRecentlyDownloaded($params, $catids);
                break;

            default:
                $items = self::getFromModel($params, $modus, $catids, $id);
                break;
        }

        $items = $items ?: [];

        // Random: the pool (the best 'random_pool' downloads of the list) is shuffled, then 'sum_view' of them are shown
        if ((int) $params->get('random_pool', 0) > 0) {
            shuffle($items);
        }

        return self::prepareItems($items, $modus, max(1, (int) $params->get('sum_view', 5)));
    }

    /**
     * Number of downloads to fetch: 'sum_view', or the size of the random pool when that is larger.
     */
    protected static function getLimit($params): int
    {
        return max(1, (int) $params->get('sum_view', 5), (int) $params->get('random_pool', 0));
    }

    /**
     * Modes that are served by the jDownloads Downloads model:
     * related, latest, last_updated, featured, top.
     */
    protected static function getFromModel($params, string $modus, array $catids, int $id): array
    {
        $db        = Factory::getContainer()->get(DatabaseInterface::class);
        $app       = Factory::getApplication();
        $appParams = $app->getParams('com_jdownloads');
        $limit     = self::getLimit($params);

        $model = self::getDownloadsModel();
        $model->setState('params', $appParams);
        $model->setState('list.start', 0);
        // Related: the download that is shown at the moment is removed again from the list
        $model->setState('list.limit', $modus === 'related' ? $limit + 1 : $limit);
        $model->setState('filter.published', 1);
        $model->setState('filter.access', true);
        $model->setState('filter.user_access', true);
        $model->setState('filter.language', $app->getLanguageFilter());

        // Featured
        if ($modus === 'featured' || $params->get('featured_only', 0)) {
            $model->setState('filter.featured', 'only');
        }

        // Last updated: only downloads that are marked as updated (period is set in the jDownloads configuration)
        if ($modus === 'last_updated') {
            $days  = (int) $appParams->get('days_is_file_updated', 15);
            $until = date('Y-m-d H:i:s', mktime(0, 0, 0, (int) date('m'), (int) date('d') - $days, (int) date('Y')));

            $model->setState('filter.updated', 1);
            $model->setState('filter.date_filtering', 'range');
            $model->setState('filter.date_field', 'a.modified');
            $model->setState('filter.start_date_range', $until);
            $model->setState('filter.end_date_range', date('Y-m-d H:i:s'));
        }

        // Category filter
        $use_cat_filter = ($modus !== 'related') || (int) $params->get('category_filter', 1) === 1;

        if ($use_cat_filter && $catids) {
            if ($params->get('show_child_category_downloads', 0) && (int) $params->get('levels', 0) > 0) {
                $catids = self::addChildCategories($catids, (int) $params->get('levels', 1), $appParams);
            }
            $model->setState('filter.category_id', $catids);
        }
        else {
            $model->setState('filter.category_id', '');
        }

        // Related: only downloads with the same date as the download that is shown
        if ($modus === 'related' && $id && (int) $params->get('daterange_filter', 0) === 1) {
            $column = (string) $params->get('daterange_filter_field', 'created');
            $column = preg_replace('/^a\./', '', $column);

            if (!\in_array($column, self::DATE_COLUMNS, true)) {
                $column = 'created';
            }

            $query = $db->getQuery(true)
                ->select('DATE(' . $db->quoteName($column) . ')')
                ->from($db->quoteName('#__jdownloads_files'))
                ->where($db->quoteName('id') . ' = ' . (int) $id);
            $db->setQuery($query);
            $date = $db->loadResult();

            if ($date) {
                $model->setState('filter.date_filtering', 'range');
                $model->setState('filter.date_field', 'a.' . $column);
                $model->setState('filter.start_date_range', $date . ' 00:00:00');
                $model->setState('filter.end_date_range', $date . ' 23:59:59');
            }
        }

        // Ordering
        [$ordering, $direction] = self::DEFAULT_ORDER[$modus];

        $orderParam = ['related' => 'download_ordering_related', 'last_updated' => 'download_ordering_updated', 'top' => 'download_ordering_top'][$modus] ?? 'download_ordering';
        $chosen = (string) $params->get($orderParam, '');

        if ($chosen !== '' && \in_array($chosen, self::MODEL_ORDER_COLUMNS, true)) {
            $ordering  = $chosen;
            $direction = 'ASC';

            if (\in_array($chosen, ['a.downloads', 'a.created', 'a.modified'], true)) {
                $direction = 'DESC';
            }
        }
        $dir = strtoupper((string) $params->get($modus === 'related' ? 'download_ordering_direction_related' : 'download_ordering_direction', ''));

        if (\in_array($dir, ['ASC', 'DESC'], true)) {
            $direction = $dir;
        }

        $model->setState('list.ordering', $ordering);
        $model->setState('list.direction', $direction);

        $items = $model->getItems();

        if (!$items) {
            return [];
        }

        // Related: remove the download that is shown at the moment
        if ($modus === 'related' && $id) {
            $items = array_values(array_filter($items, static function ($item) use ($id) {
                return (int) $item->id !== $id;
            }));
        }

        return $items;
    }

    /**
     * Most recently downloaded: take the newest download log records (type 1) and add the download data.
     */
    protected static function getMostRecentlyDownloaded($params, array $catids): array
    {
        $app       = Factory::getApplication();
        $appParams = $app->getParams('com_jdownloads');
        $limit     = self::getLimit($params);
        $total     = $limit + 50;     // some reserve: logs of deleted/unauthorised downloads are dropped

        // Include the downloads of the child categories
        if ($catids && $params->get('show_child_category_downloads', 0) && (int) $params->get('levels', 0) > 0) {
            $catids = self::addChildCategories($catids, (int) $params->get('levels', 1), $appParams);
        }

        $mvc = $app->bootComponent('com_jdownloads')->getMVCFactory();

        $logs_model = $mvc->createModel('Logs', 'Administrator', ['ignore_request' => true]);
        $logs_model->setState('params', $appParams);
        $logs_model->setState('list.start', 0);
        $logs_model->setState('list.limit', $total);
        $logs_model->setState('filter.type', 1);          // 1 = download, 2 = upload
        $logs_model->setState('list.ordering', 'a.log_datetime');
        $dir = strtoupper((string) $params->get('download_ordering_direction', ''));
        $logs_model->setState('list.direction', \in_array($dir, ['ASC', 'DESC'], true) ? $dir : 'DESC');

        $logs = $logs_model->getItems();

        if (!$logs) {
            return [];
        }

        $log_ids = [];

        foreach ($logs as $log) {
            $log_ids[] = (int) $log->log_file_id;
        }

        $model = self::getDownloadsModel();
        $model->setState('params', $appParams);
        $model->setState('list.start', 0);
        $model->setState('list.limit', $total);
        $model->setState('filter.published', 1);
        $model->setState('filter.access', true);
        $model->setState('filter.user_access', true);
        $model->setState('filter.language', $app->getLanguageFilter());
        $model->setState('filter.category_id', $catids ?: '');
        $model->setState('filter.log_id', implode(',', array_unique($log_ids)));

        if ($params->get('featured_only', 0)) {
            $model->setState('filter.featured', 'only');
        }
        $model->setState('list.ordering', 'a.id');
        $model->setState('list.direction', 'ASC');

        $downloads = $model->getItems();

        if (!$downloads) {
            return [];
        }

        $by_id = [];

        foreach ($downloads as $download) {
            $by_id[(int) $download->id] = $download;
        }

        // Merge in the order of the log (newest first)
        $items = [];

        foreach ($logs as $log) {
            $file_id = (int) $log->log_file_id;

            if (!isset($by_id[$file_id])) {
                continue;   // not found, or the user is not allowed to see it
            }

            $item                 = clone $by_id[$file_id];
            $item->log_id         = $log->id;
            $item->log_datetime   = $log->log_datetime;
            $item->username       = isset($log->username) ? $log->username : '';
            $items[]              = $item;

            if (\count($items) >= $limit) {
                break;
            }
        }

        return $items;
    }

    /**
     * Rated: only downloads with at least one rating. Ordered by star value, number of votes or hits.
     */
    protected static function getRated($params, array $catids): array
    {
        $db   = Factory::getContainer()->get(DatabaseInterface::class);
        $user = Factory::getApplication()->getIdentity();

        $authorised = array_map('intval', $user->getAuthorisedViewLevels());
        $groups     = implode(',', $authorised ?: [0]);
        $is_admin   = $user->authorise('core.admin');
        $now        = $db->quote(Factory::getDate()->toSql());

        $menu_file = 'SELECT MIN(mf.id) FROM ' . $db->quoteName('#__menu') . ' AS mf WHERE mf.link = CONCAT('
            . $db->quote('index.php?option=com_jdownloads&view=download&id=') . ', a.id) AND mf.published = 1 AND mf.client_id = 0';
        $menu_cat  = 'SELECT MIN(mc.id) FROM ' . $db->quoteName('#__menu') . ' AS mc WHERE mc.link = CONCAT('
            . $db->quote('index.php?option=com_jdownloads&view=category&catid=') . ', a.catid) AND mc.published = 1 AND mc.client_id = 0';

        $query = $db->getQuery(true)
            ->select([
                'a.id', 'a.title', 'a.alias', 'a.created', 'a.modified', 'a.description', 'a.downloads',
                'a.file_pic', 'a.url_download', 'a.other_file_id', 'a.extern_file', 'a.catid', 'a.release',
                'a.access', 'a.user_access', 'a.language', 'a.images',
                'c.title AS category_title', 'c.access AS category_access', 'c.alias AS category_alias',
                'c.cat_dir AS category_cat_dir', 'c.cat_dir_parent AS category_cat_dir_parent',
                '(' . $menu_file . ') AS menuf_itemid',
                '(' . $menu_cat . ') AS menuc_cat_itemid',
                'r.file_id', 'r.rating_count',
                'ROUND(r.rating_sum / r.rating_count) * 20 AS ratenum',
            ])
            ->from($db->quoteName('#__jdownloads_files', 'a'))
            ->join('LEFT', $db->quoteName('#__jdownloads_categories', 'c') . ' ON c.id = a.catid')
            ->join('INNER', $db->quoteName('#__jdownloads_ratings', 'r') . ' ON r.file_id = a.id')
            ->where('r.rating_count > 0')
            ->where('ROUND(r.rating_sum / r.rating_count) >= ' . max(0, min(5, (int) $params->get('rating_min', 0))))
            ->where('a.published = 1')
            ->where('c.access IN (' . $groups . ')')
            ->where('a.language IN (' . $db->quote(Factory::getApplication()->getLanguage()->getTag()) . ',' . $db->quote('*') . ')')
            ->where('(a.publish_up IS NULL OR a.publish_up <= ' . $now . ')')
            ->where('(a.publish_down IS NULL OR a.publish_down >= ' . $now . ')');

        // Access, including downloads with single user access
        if ($user->id > 0) {
            if ($is_admin) {
                $query->where('((a.access IN (' . $groups . ') AND a.user_access = 0) OR (a.access != 0 AND a.user_access != 0))');
            }
            else {
                $query->where('((a.access IN (' . $groups . ') AND a.user_access = 0) OR (a.access != 0 AND a.user_access = ' . (int) $user->id . '))');
            }
        }
        else {
            $query->where('a.access IN (' . $groups . ')');
        }

        if ($catids) {
            if ($params->get('show_child_category_downloads', 0) && (int) $params->get('levels', 0) > 0) {
                $catids = self::addChildCategories($catids, (int) $params->get('levels', 1), Factory::getApplication()->getParams('com_jdownloads'));
            }
            $query->where('a.catid IN (' . implode(',', array_map('intval', $catids)) . ')');
        }

        if ($params->get('featured_only', 0)) {
            $query->where('a.featured = 1');
        }

        // Ordering: star value, number of votes or hits (default: star value)
        $chosen = (string) $params->get('download_ordering_rated', '');

        if ($chosen === 'rating_count') {
            $first = 'rating_count';
        }
        elseif ($chosen === 'ratenum') {
            $first = 'ratenum';
        }
        elseif ($chosen === 'downloads') {
            $first = 'a.downloads';
        }
        else {
            $first = 'ratenum';
        }
        $second = ($first === 'ratenum') ? 'rating_count' : 'ratenum';

        $dir = strtoupper((string) $params->get('download_ordering_direction', ''));
        $dir = \in_array($dir, ['ASC', 'DESC'], true) ? $dir : 'DESC';

        $query->order($first . ' ' . $dir)->order($second . ' DESC');

        $db->setQuery($query, 0, self::getLimit($params));

        return $db->loadObjectList() ?: [];
    }

    /**
     * Add the child categories of the given categories.
     */
    protected static function addChildCategories(array $catids, int $levels, $appParams): array
    {
        $levels = $levels ?: 9999;
        $all    = $catids;

        foreach ($catids as $parent) {
            $categories = Factory::getApplication()->bootComponent('com_jdownloads')
                ->getMVCFactory()->createModel('Categories', 'Site', ['ignore_request' => true]);
            $categories->setState('params', $appParams);
            $categories->setState('filter.get_children', $levels);
            $categories->setState('filter.published', 1);
            $categories->setState('filter.access', true);
            $categories->setState('filter.parentId', $parent);

            $cats = $categories->getItems(true);

            if ($cats) {
                $parent_level = $categories->getParent() ? $categories->getParent()->level : 0;

                foreach ($cats as $category) {
                    if (($category->level - $parent_level) <= $levels) {
                        $all[] = (int) $category->id;
                    }
                }
            }
        }

        return array_values(array_unique($all));
    }

    /**
     * @return  \Joomla\CMS\MVC\Model\BaseDatabaseModel
     */
    protected static function getDownloadsModel()
    {
        return Factory::getApplication()->bootComponent('com_jdownloads')
            ->getMVCFactory()->createModel('Downloads', 'Site', ['ignore_request' => true]);
    }

    /**
     * Add the fields that the layouts need and that differ between the modes.
     */
    protected static function prepareItems(array $items, string $modus, int $limit): array
    {
        $result = [];

        foreach ($items as $item) {
            $item->slug    = $item->id . ':' . $item->alias;
            $item->catslug = $item->catid . ':' . (isset($item->category_alias) ? $item->category_alias : '');
            $item->link    = '-';    // The user has access (the access filter is part of the query)

            // Make sure all the properties exist that the layouts use
            foreach (['menuf_itemid', 'menuc_cat_itemid', 'language', 'images', 'release', 'description',
                'category_title', 'category_cat_dir_parent', 'category_cat_dir', 'file_pic',
                'url_download', 'other_file_id', 'extern_file', 'username'] as $property) {
                if (!isset($item->$property)) {
                    $item->$property = '';
                }
            }

            if (!isset($item->downloads)) {
                $item->downloads = 0;
            }

            // Date that is shown in the list
            switch ($modus) {
                case 'last_updated':
                    $item->display_date = isset($item->modified) ? $item->modified : '';
                    break;
                case 'most_recently_downloaded':
                    $item->display_date = isset($item->log_datetime) ? $item->log_datetime : '';
                    break;
                default:
                    $item->display_date = isset($item->created) ? $item->created : '';
                    break;
            }

            $result[] = $item;
        }

        return \array_slice($result, 0, max(1, $limit));
    }

    /**
     * Create the link of a download (details page, summary, direct download or category).
     *
     * @param   object  $item           Download item
     * @param   int     $detail_view    Module param 'detail_view' (link to the details page)
     * @param   mixed   $detail_config  jDownloads config 'view_detailsite'
     * @param   mixed   $direct_config  jDownloads config 'direct_download'
     * @param   int     $Itemid         Fallback menu item id
     */
    public static function buildLink($item, $detail_view, $detail_config, $direct_config, $Itemid): string
    {
        if ($item->link !== '-') {
            return $item->link;
        }

        $option      = 'com_jdownloads';
        $has_no_file = !$item->url_download && !$item->other_file_id && !$item->extern_file;
        $cat_item    = $item->menuc_cat_itemid ?: $Itemid;
        $cat_link    = Route::_('index.php?option=' . $option . '&view=category&catid=' . $item->catid . '&Itemid=' . $cat_item);

        if (!$detail_view) {
            return $cat_link;
        }

        if (!$detail_config) {
            // The details page is deactivated in the jD configuration
            if ($has_no_file) {
                return $cat_link;
            }

            return Route::_(RouteHelper::getOtherRoute($item->slug, $item->catid, $item->language, $direct_config ? 'download.send' : 'summary'));
        }

        $item_id = $item->menuf_itemid ?: $cat_item;

        return Route::_('index.php?option=' . $option . '&view=download&id=' . $item->slug . '&catid=' . $item->catid . '&Itemid=' . $item_id);
    }

    /**
     * Link of the category of a download.
     */
    public static function buildCategoryLink($item, $Itemid): string
    {
        return Route::_('index.php?option=com_jdownloads&view=category&catid=' . $item->catid . '&Itemid=' . ($item->menuc_cat_itemid ?: $Itemid));
    }

    /**
     * Remove the language tag from a given text and return only the text.
     * Example: '{en-GB}Hello{/en-GB}{nl-NL}Hallo{/nl-NL}'
     *
     * @param   string  $msg
     */
    public static function getOnlyLanguageSubstring($msg)
    {
        if ($msg == '') {
            return $msg;
        }

        $lang_key = Factory::getApplication()->getLanguage()->getTag();

        $start = strpos($msg, '{' . $lang_key . '}');
        $end   = strpos($msg, '{/' . $lang_key . '}');

        if ($start !== false && $end !== false) {
            $start += \strlen($lang_key) + 2;

            return substr($msg, $start, $end - $start);
        }

        return $msg;
    }

    /**
     * Converts a string into a formatted number, using the decimal and thousands separators
     * of the active language (defaults: en-GB format).
     */
    public static function strToNumber($str, $dec_point = null, $thousands_sep = null, $decimals = 0)
    {
        if ($dec_point === null) {
            $dec_point = Text::_('DECIMALS_SEPARATOR');
        }

        if ($thousands_sep === null) {
            $thousands_sep = Text::_('THOUSANDS_SEPARATOR');
        }

        if (!$dec_point) {
            $dec_point = '.';
        }

        if (!$thousands_sep) {
            $thousands_sep = ',';
        }

        return number_format((float) $str, $decimals, $dec_point, $thousands_sep);
    }
}
