<?php
/**
 * New Age, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioTemplate;

if (!class_exists('TplNewageKinds', false)) {
    /**
     * The articles of the template New Age: which kind an article is, its fields, its card and its page. The kind is told by the one extra
     * field that only this kind has. The template reads its articles from here as well, so they are drawn and mended in one place.
     */
    class TplNewageKinds
    {
        /** The site template these pages are made for */
        public const TPL = 'tz_new_age';

        public const PATH = 'components/com_tz_portfolio/styles/newage/';

        /**
         * Whether this site shows its articles the way the template does. That takes the template, or a child of it, and the option
         * "Pages of the template" of the layout. On every other site the articles get the displays of the style.
         */
        public static function on(): bool
        {
            static $on = null;
            if ($on === null) {
                $template = Factory::getApplication()->getTemplate(true);
                $style    = TZ_PortfolioTemplate::getTemplate(true);
                $on       = in_array(self::TPL, [$template->template ?? '', $template->parent ?? ''], true) && is_file(JPATH_ROOT . '/templates/' . self::TPL . '/helper.php')
                    && is_object($style) && $style->params instanceof Registry && (int) $style->params->get('template_pages', 1) === 1;
                if ($on) {
                    require_once JPATH_ROOT . '/templates/' . self::TPL . '/helper.php';
                }
            }

            return $on;
        }

        /** The article of a page, when it is one of the kinds the template knows. Otherwise null. */
        public static function known($item): ?object
        {
            $row = self::on() && !empty($item->id) ? self::item((int) $item->id) : null;

            return $row && $row->kind ? $row : null;
        }

        /** The articles of a list that the template knows, id => article */
        public static function rows($items): array
        {
            $ids  = array_map(static fn ($item) => (int) $item->id, array_values((array) $items));
            $rows = [];
            foreach (self::articles(['ids' => $ids ?: [0]]) as $row) {
                if ($row->kind !== '') {
                    $rows[$row->id] = $row;
                }
            }

            return $rows;
        }

        /** Language and stylesheet of the style, on pages where TZ Portfolio does not load them itself */
        public static function load(): void
        {
            static $done = false;
            if ($done) {
                return;
            }
            $done  = true;
            $app   = Factory::getApplication();
            $style = $app->input->get('option') === 'com_tz_portfolio' && in_array($app->input->get('view'), ['portfolio', 'article'], true) ? TZ_PortfolioTemplate::getTemplate(true) : null;
            if (!is_object($style) || $style->template !== 'newage') {
                if ($file = TZ_PortfolioTemplate::getCssStyleName('newage', ComponentHelper::getParams('com_tz_portfolio'), [])) {
                    $app->getDocument()->getWebAssetManager()->registerAndUseStyle('com_tz_portfolio.style.newage', COM_TZ_PORTFOLIO_MEDIA_BASE . '/css/' . $file, ['version' => 'auto']);
                }
            }
        }

        /** The words of the style. The own language of the site wins over English. */
        public static function words(): void
        {
            $lang = Factory::getApplication()->getLanguage();
            $lang->load('tpl_newage', JPATH_SITE . '/' . self::PATH, 'en-GB', false, false);
            $lang->load('tpl_newage', JPATH_SITE . '/' . self::PATH, null, false, false);
        }

        /** A part of a page: kinds/card.php with $displayData */
        public static function part(string $name, array $data = []): string
        {
            self::load();
            ob_start();
            (static function (string $__file, array $displayData) { include $__file; })(JPATH_SITE . '/' . self::PATH . 'kinds/' . $name . '.php', $data);

            return (string) ob_get_clean();
        }

        /**
         * The cards of the Projects widget of "TZ Portfolio for page builders". An empty text when one of the projects is of no known kind,
         * so that the widget can show its own cards.
         */
        public static function projects(array $projects, object $options): string
        {
            self::load();
            ob_start();
            (static function (array $projects, object $options) { include JPATH_SITE . '/' . self::PATH . 'kinds/projects.php'; })($projects, $options);

            return trim((string) ob_get_clean());
        }

        /** A widget of the template on a page of the style, or an empty text when the template does not have it */
        public static function widget(string $name, array $data = []): string
        {
            $path = JPATH_ROOT . '/templates/' . self::TPL . '/html/layouts';

            return is_file($path . '/newage/' . $name . '.php') ? LayoutHelper::render('newage.' . $name, $data, $path) : '';
        }

        /** A script of the template. Its widgets use the same ones, so they stay there. */
        public static function script(string $name): void
        {
            if (class_exists('NewAgeHelper', false)) {
                NewAgeHelper::script($name);
            }
        }

        /** An extra class for the body of this page */
        public static function page(string $class): void
        {
            if (class_exists('NewAgeHelper', false)) {
                NewAgeHelper::page($class);
            }
        }

        public static function esc($value): string
        {
            return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }

        public static function db(): DatabaseInterface
        {
            return Factory::getContainer()->get(DatabaseInterface::class);
        }

        /** Whether TZ Portfolio is installed and ready */
        public static function portfolio(): bool
        {
            static $ready = null;
            if ($ready === null) {
                $ready = is_dir(JPATH_SITE . '/components/com_tz_portfolio/src') && \Joomla\CMS\Component\ComponentHelper::isEnabled('com_tz_portfolio');
                if ($ready) {
                    try {
                        Factory::getApplication()->bootComponent('com_tz_portfolio');
                    } catch (\Throwable $e) {
                        $ready = false;
                    }
                }
            }

            return $ready;
        }

        /** Ids of a TZ Portfolio category and of everything below it */
        public static function categoryIds($ids): array
        {
            $ids = array_filter(ArrayHelper::toInteger((array) $ids));
            if (!$ids || !self::portfolio()) {
                return [];
            }
            $db    = self::db();
            $query = $db->getQuery(true)->select('DISTINCT c.id')->from('#__tz_portfolio_categories AS c')
                ->join('INNER', '#__tz_portfolio_categories AS p ON c.lft >= p.lft AND c.rgt <= p.rgt')
                ->where('p.id IN (' . implode(',', $ids) . ')')->where('c.published = 1');

            return ArrayHelper::toInteger($db->setQuery($query)->loadColumn());
        }

        /** Path of the picture of an article, relative to the site. Falls back to the original size. */
        public static function image($media, string $size = 'o'): string
        {
            $media = is_string($media) ? json_decode($media) : $media;
            $url   = is_object($media) && isset($media->image->url) ? (string) $media->image->url : '';
            if ($url === '') {
                return '';
            }
            $url = ltrim(preg_replace('#^' . preg_quote(Uri::root(true), '#') . '/#', '', $url), '/');
            $ext = pathinfo($url, PATHINFO_EXTENSION);
            foreach ([$size, 'o'] as $s) {
                $file = preg_replace('/\.' . preg_quote($ext, '/') . '$/', '_' . $s . '.' . $ext, $url);
                if (is_file(JPATH_ROOT . '/' . $file)) {
                    return $file;
                }
            }

            return is_file(JPATH_ROOT . '/' . $url) ? $url : '';
        }

        public static function url(string $path): string
        {
            return $path === '' || preg_match('#^(https?:)?//#', $path) ? $path : Uri::root(true) . '/' . implode('/', array_map('rawurlencode', explode('/', ltrim($path, '/'))));
        }

        /** Articles of TZ Portfolio with picture and fields. $opt: catid, ids, exclude, featured, limit, order (ordering|title|random) */
        public static function articles(array $opt = []): array
        {
            if (!self::portfolio()) {
                return [];
            }
            $db    = self::db();
            $user  = Factory::getApplication()->getIdentity();
            $now   = $db->quote(Factory::getDate()->toSql());
            $query = $db->getQuery(true)
                ->select('c.id, c.title, c.alias, c.introtext, c.' . $db->quoteName('fulltext') . ', c.created, c.media, c.featured, c.language')
                ->select('m.catid, cat.title AS category, cat.alias AS category_alias')
                ->from('#__tz_portfolio_content AS c')
                ->join('INNER', '#__tz_portfolio_content_category_map AS m ON m.contentid = c.id AND m.main = 1')
                ->join('INNER', '#__tz_portfolio_categories AS cat ON cat.id = m.catid AND cat.published = 1')
                ->where('c.state = 1')
                ->whereIn('c.access', $user ? $user->getAuthorisedViewLevels() : [1])
                ->where('(c.publish_up IS NULL OR c.publish_up < ' . $db->quote('1980-01-01') . ' OR c.publish_up <= ' . $now . ')')
                ->where('(c.publish_down IS NULL OR c.publish_down < ' . $db->quote('1980-01-01') . ' OR c.publish_down >= ' . $now . ')');
            if (!empty($opt['catid'])) {
                $cats = self::categoryIds($opt['catid']);
                if (!$cats) {
                    return [];
                }
                $query->where('m.catid IN (' . implode(',', $cats) . ')');
            }
            foreach (['ids' => 'IN', 'exclude' => 'NOT IN'] as $key => $in) {
                if (!empty($opt[$key])) {
                    $query->where('c.id ' . $in . ' (' . implode(',', ArrayHelper::toInteger((array) $opt[$key])) . ')');
                }
            }
            if (!empty($opt['featured'])) {
                $query->where('c.featured = 1');
            }
            // Only articles in which the named field is filled in
            if (!empty($opt['has'])) {
                $has = array_keys(self::fieldNames(), $opt['has'], true);
                if (!$has) {
                    return [];
                }
                $query->where('c.id IN (SELECT hv.contentid FROM #__tz_portfolio_field_content_map AS hv WHERE hv.fieldsid IN (' . implode(',', $has) . ') AND hv.value <> ' . $db->quote('') . ')');
            }
            $order = ['ordering' => 'c.ordering ASC, c.id ASC', 'title' => 'c.title ASC', 'random' => 'RAND()'];
            $query->order($order[$opt['order'] ?? 'ordering'] ?? $order['ordering']);
            try {
                $rows = $db->setQuery($query, 0, (int) ($opt['limit'] ?? 0))->loadObjectList('id') ?: [];
                if (!$rows) {
                    return [];
                }
                $fields = $db->setQuery('SELECT v.contentid, v.fieldsid, v.value FROM #__tz_portfolio_field_content_map AS v INNER JOIN #__tz_portfolio_fields AS f ON f.id = v.fieldsid AND f.published = 1 WHERE v.contentid IN (' . implode(',', array_keys($rows)) . ')')->loadObjectList() ?: [];
            } catch (\Throwable $e) {
                return [];
            }
            $names = self::fieldNames();
            foreach ($fields as $f) {
                $name = $names[(int) $f->fieldsid] ?? '';
                // Checkboxes keep one line for each box that is ticked
                $rows[$f->contentid]->fields[$name] = isset($rows[$f->contentid]->fields[$name]) ? $rows[$f->contentid]->fields[$name] . '|' . $f->value : $f->value;
            }
            foreach ($rows as $row) {
                $row->id     = (int) $row->id;
                $row->fields = (array) ($row->fields ?? []);
                $row->image  = self::image($row->media);
                $row->thumb  = self::image($row->media, 'l');
                $row->link   = Route::_(\TemPlaza\Component\TZ_Portfolio\Site\Helper\RouteHelper::getArticleRoute($row->id . ':' . $row->alias, $row->catid, $row->language ?? 0));
                $row->intro  = trim(strip_tags((string) $row->introtext));
                $row->kind   = self::kind($row->fields);
                self::prepare($row);
            }

            return array_values($rows);
        }

        /**
         * The extra fields of TZ Portfolio, id => name. The form of TZ Portfolio for a field has no name,
         * so a field that was made by hand is recognised by its title.
         */
        public static function fieldNames(): array
        {
            static $names = null;
            if ($names === null) {
                $titles = ['shape' => 'na_shape', 'glaze' => 'na_glaze', 'pattern' => 'na_motif', 'height in cm' => 'na_height', 'fired at' => 'na_fire',
                    'block' => 'na_block', 'wish' => 'na_wish', 'sheet' => 'na_size', 'number of blocks' => 'na_blocks',
                    'on the bicycle' => 'na_load', 'craft' => 'na_craft', 'province' => 'na_province', 'kilometre' => 'na_km', 'since' => 'na_since',
                    'market days' => 'na_days', 'where to stay' => 'na_stay', 'position' => 'na_place', 'price' => 'na_price'];
                $names  = [];
                try {
                    $list = self::db()->setQuery('SELECT id, name, title FROM #__tz_portfolio_fields WHERE published = 1 ORDER BY id')->loadObjectList() ?: [];
                } catch (\Throwable $e) {
                    $list = [];
                }
                foreach ($list as $field) {
                    $name = trim((string) $field->name);
                    if (strpos($name, 'na_') !== 0) {
                        $name = $titles[mb_strtolower(trim((string) $field->title))] ?? ($name ?: 'field-' . $field->id);
                    }
                    $names[(int) $field->id] = $name;
                }
            }

            return $names;
        }

        /** The field that only one kind of article has */
        public const KINDS = ['pot' => 'na_shape', 'print' => 'na_block', 'village' => 'na_load'];

        /** What the clay engine knows by name */
        public const SHAPES = ['lump', 'bowl', 'cup', 'jar', 'vase', 'pear', 'gourd', 'plum', 'burner', 'sleeve', 'plate', 'lime'];

        public const GLAZES = ['none', 'clear', 'ivory', 'celadon', 'crackle', 'iron', 'moss', 'cobalt'];

        public const MOTIFS = ['none', 'lines', 'lotus', 'fish', 'bamboo', 'cloud'];

        /** What an article is, told by the field only this kind has: pot, print, village or an empty text */
        public static function kind(array $fields): string
        {
            foreach (self::KINDS as $kind => $name) {
                if (trim((string) ($fields[$name] ?? '')) !== '') {
                    return $kind;
                }
            }

            return '';
        }

        public static function prepare(object $row): void
        {
            $f          = static fn (string $name) => trim((string) ($row->fields['na_' . $name] ?? ''));
            $row->price = is_numeric($f('price')) ? (float) $f('price') : null;
            $texts      = ['pot' => ['shape', 'glaze', 'motif', 'height', 'fire'], 'print' => ['block', 'wish', 'size', 'blocks'],
                'village' => ['load', 'craft', 'province', 'km', 'since', 'days', 'stay', 'place']];
            foreach ($texts[$row->kind] ?? [] as $name) {
                $row->$name = $f($name);
            }
            if ($row->kind === 'pot') {
                $glaze      = strtolower($row->glaze);
                $motif      = strtolower($row->motif);
                $row->glaze = in_array($glaze, self::GLAZES, true) ? $glaze : 'clear';
                $row->motif = in_array($motif, self::MOTIFS, true) ? $motif : 'none';
                $row->shape = in_array(strtolower($row->shape), self::SHAPES, true) || str_contains($row->shape, '|') ? $row->shape : 'vase';
            } elseif ($row->kind === 'print') {
                $row->src = self::drawing('prints', $row->block);
            } elseif ($row->kind === 'village') {
                $row->src = self::drawing('loads', $row->load);
                $row->km  = (int) preg_replace('/\D/', '', $row->km);
            }
        }

        /** Address of a drawing: the name of one that comes with the template (prints: pig, hen ... loads: hats, drum ...) or the path of an SVG of your own */
        public static function drawing(string $folder, string $name): string
        {
            $name = trim($name);
            if ($name === '') {
                return '';
            }
            $own  = 'media/templates/site/' . self::TPL . '/images/' . $folder . '/' . preg_replace('/[^a-z0-9-]/', '', strtolower($name)) . '.svg';
            $path = is_file(JPATH_ROOT . '/' . $own) ? $own : ltrim(explode('#', $name)[0], '/');

            return preg_match('/\.svg$/i', $path) && !str_contains($path, '..') && is_file(JPATH_ROOT . '/' . $path) ? self::url($path) : '';
        }

        /** Articles of one kind. $opt as in articles() */
        public static function of(string $kind, array $opt = []): array
        {
            return isset(self::KINDS[$kind]) ? self::articles(['has' => self::KINDS[$kind]] + $opt) : [];
        }

        /** The villages from north to south */
        public static function villages($catid = [], int $limit = 0): array
        {
            $list = array_filter(self::of('village', ['catid' => $catid]), static fn ($v) => $v->src !== '');
            usort($list, static fn ($a, $b) => $a->km <=> $b->km);

            return $limit ? array_slice($list, 0, $limit) : $list;
        }

        /** Pots as the scripts need them: title, link, price and shape */
        public static function shelf($catid = []): array
        {
            return array_map(static fn ($p) => ['title' => $p->title, 'link' => $p->link, 'price' => $p->price, 'shape' => $p->shape], self::of('pot', ['catid' => $catid]));
        }

        /** The article of another kind that a text field names by its title */
        public static function named(string $kind, string $title): ?object
        {
            static $lists = [];
            $lists[$kind] ??= array_column(self::of($kind), null, 'title');

            return $lists[$kind][$title] ?? null;
        }

        /** The helper of the Team & Credits add-on, or null */
        public static function team(): ?string
        {
            static $class = null;
            if ($class === null) {
                $class = '';
                $name  = 'TemPlaza\\Component\\TZ_Portfolio\\AddOn\\Content\\Team_credits\\Site\\Helper\\TeamHelper';
                try {
                    if (self::portfolio() && is_dir(JPATH_SITE . '/components/com_tz_portfolio/add-ons/content/team_credits')) {
                        \TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper::getInstance('content', 'team_credits');
                        $class = class_exists($name) && $name::addon() ? $name : '';
                    }
                } catch (\Throwable $e) {
                    $class = '';
                }
            }

            return $class ?: null;
        }

        /** The people of articles: article id => list of name, job, photo, link, role */
        public static function people(array $articles): array
        {
            $team = self::team();
            $list = [];
            foreach ($team ? $articles : [] as $id) {
                foreach ($team::credits((int) $id) as $credit) {
                    foreach ($credit->people as $p) {
                        $p->role           = $credit->role;
                        $p->photo          = $p->photo ? explode('#', $p->photo)[0] : '';
                        $list[(int) $id][] = $p;
                    }
                }
            }

            return $list;
        }

        /** One pot, print or village, with people */
        public static function item(int $id): ?object
        {
            static $items = [];
            if (!array_key_exists($id, $items)) {
                $row = self::articles(['ids' => [$id]])[0] ?? null;
                if ($row) {
                    $row->people = self::people([$id])[$id] ?? [];
                }
                $items[$id] = $row;
            }

            return $items[$id];
        }

        /** Address of the menu item that shows one of the page layouts of this template, or an empty text */
        public static function pageLink(string $layout): string
        {
            static $links = [];
            if (!isset($links[$layout])) {
                $links[$layout] = '';
                foreach (Factory::getApplication()->getMenu('site')->getItems([], []) ?: [] as $item) {
                    if ($item->getParams()->get('astroidlayout') === $layout) {
                        $links[$layout] = Route::_('index.php?Itemid=' . $item->id);
                        break;
                    }
                }
            }

            return $links[$layout];
        }

        public static function money(?float $value, string $sign = '€'): string
        {
            return $value === null ? '' : ($value > 0 ? $sign . number_format($value, fmod($value, 1) > 0 ? 2 : 0, '.', ',') : Text::_('TPL_NEWAGE_FREE'));
        }

        /** The heart of the Shortlist add-on, or nothing */
        public static function heart(object $row): string
        {
            $class = 'TemPlaza\\Component\\TZ_Portfolio\\AddOn\\Content\\Shortlist\\Site\\Helper\\ShortlistHelper';
            try {
                if (!is_dir(JPATH_SITE . '/components/com_tz_portfolio/add-ons/content/shortlist')) {
                    return '';
                }
                \TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper::getInstance('content', 'shortlist');
                if (!class_exists($class) || !$class::addon()) {
                    return '';
                }
                $class::loadAssets();

                return $class::button($row->id, $row->title, 'image');
            } catch (\Throwable $e) {
                return '';
            }
        }

        /** Ids of the extra fields the template knows and shows in its own way */
        public static function ownFields(): array
        {
            return array_keys(array_filter(self::fieldNames(), static fn ($name) => strpos($name, 'na_') === 0));
        }

        /** An address of this site with something the contact form starts with */
        public static function ask(string $text): string
        {
            foreach (Factory::getApplication()->getMenu('site')->getItems('component', 'com_contact') ?: [] as $item) {
                if (($item->query['view'] ?? '') === 'contact') {
                    $page = Route::_('index.php?Itemid=' . $item->id, false);

                    return $page . (str_contains($page, '?') ? '&' : '?') . 'order=' . rawurlencode($text);
                }
            }

            return '';
        }

        /** schema.org data of a pot, a print or a village */
        public static function schema(object $row): array
        {
            $base = rtrim(Uri::root(), '/');
            $path = Uri::root(true);
            $abs  = static fn ($u) => preg_match('#^https?://#', $u) ? $u : substr($base, 0, strlen($base) - strlen($path)) . $u;
            $data = ['@context' => 'https://schema.org', '@type' => $row->kind === 'village' ? 'TouristDestination' : 'Product', 'name' => $row->title, 'description' => $row->intro, 'url' => $abs($row->link)];
            if ($row->image) {
                $data['image'] = $abs(self::url($row->image));
            }
            if ($row->price !== null && $row->kind !== 'village') {
                $data['offers'] = ['@type' => 'Offer', 'price' => $row->price, 'priceCurrency' => 'EUR'];
            }
            if ($row->kind === 'pot') {
                $data['material'] = 'Stoneware';
                $data['height']   = ['@type' => 'QuantitativeValue', 'value' => (float) $row->height, 'unitCode' => 'CMT'];
            } elseif ($row->kind === 'print') {
                $data['material'] = 'Paper coated with shell powder';
            }

            return $data;
        }
    }

    TplNewageKinds::words();
}
