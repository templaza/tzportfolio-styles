<?php
/**
 * Eventory, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioTemplate;

if (!class_exists('TplEventoryKinds', false)) {
    /**
     * The articles of the template Eventory: which kind an article is, its fields, its card and its page. The kind is told by the one extra
     * field that only this kind has. The template reads its articles from here as well, so they are drawn and mended in one place.
     */
    class TplEventoryKinds
    {
        /** The site template these pages are made for */
        public const TPL = 'tz_eventory';

        public const PATH = 'components/com_tz_portfolio/styles/eventory/';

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
            foreach (self::articles(['ids' => $ids ?: [0], 'has' => 'ev_date']) as $row) {
                $rows[$row->id] = $row;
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
            if (!is_object($style) || $style->template !== 'eventory') {
                if ($file = TZ_PortfolioTemplate::getCssStyleName('eventory', ComponentHelper::getParams('com_tz_portfolio'), [])) {
                    $app->getDocument()->getWebAssetManager()->registerAndUseStyle('com_tz_portfolio.style.eventory', COM_TZ_PORTFOLIO_MEDIA_BASE . '/css/' . $file, ['version' => 'auto']);
                }
            }
        }

        /** The words of the style. The own language of the site wins over English. */
        public static function words(): void
        {
            $lang = Factory::getApplication()->getLanguage();
            $lang->load('tpl_eventory', JPATH_SITE . '/' . self::PATH, 'en-GB', false, false);
            $lang->load('tpl_eventory', JPATH_SITE . '/' . self::PATH, null, false, false);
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

            return is_file($path . '/eventory/' . $name . '.php') ? LayoutHelper::render('eventory.' . $name, $data, $path) : '';
        }

        /** A script of the template. Its widgets use the same ones, so they stay there. */
        public static function script(string $name): void
        {
            if (class_exists('EventoryHelper', false)) {
                EventoryHelper::script($name);
            }
        }

        /** An extra class for the body of this page */
        public static function page(string $class): void
        {
            if (class_exists('EventoryHelper', false)) {
                EventoryHelper::page($class);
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

        /** A link typed into a field: an address of this site ("index.php?...") gets its friendly form, one that runs a script is dropped */
        public static function link(string $link): string
        {
            $link = trim($link);

            // Browsers skip spaces and control characters in front of and inside the scheme
            if ($link === '#' || preg_match('/^(javascript|vbscript|data):/i', preg_replace('/[\x00-\x20]+/', '', html_entity_decode($link, ENT_QUOTES | ENT_HTML5, 'UTF-8')))) {
                return '';
            }

            return str_starts_with($link, 'index.php?') ? Route::_($link, false) : $link;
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
            // Without a category: only what the named field marks as an event (ev_date) or as a session (ev_day)
            if (!empty($opt['has'])) {
                $query->where('c.id IN (SELECT hv.contentid FROM #__tz_portfolio_field_content_map AS hv INNER JOIN #__tz_portfolio_fields AS hf ON hf.id = hv.fieldsid AND hf.published = 1 WHERE ' . self::fieldIs('hf', [$opt['has']]) . ' AND hv.value <> ' . $db->quote('') . ')');
            }
            $order = ['ordering' => 'c.ordering ASC, c.id ASC', 'title' => 'c.title ASC', 'random' => 'RAND()'];
            $query->order($order[$opt['order'] ?? 'ordering'] ?? $order['ordering']);
            try {
                $rows = $db->setQuery($query, 0, (int) ($opt['limit'] ?? 0))->loadObjectList('id') ?: [];
                if (!$rows) {
                    return [];
                }
                $fields = $db->setQuery('SELECT v.contentid, f.name, f.title, v.value FROM #__tz_portfolio_field_content_map AS v INNER JOIN #__tz_portfolio_fields AS f ON f.id = v.fieldsid AND f.published = 1 WHERE v.contentid IN (' . implode(',', array_keys($rows)) . ')')->loadObjectList() ?: [];
            } catch (\Throwable $e) {
                return [];
            }
            foreach ($fields as $f) {
                $name = self::fieldName($f->name, $f->title);
                // A field with the name wins over one that is only known by its title
                if ($name !== '' && (trim((string) $f->name) !== '' || !isset($rows[$f->contentid]->fields[$name]))) {
                    $rows[$f->contentid]->fields[$name] = $f->value;
                }
            }
            foreach ($rows as $row) {
                $row->id     = (int) $row->id;
                $row->fields = (array) ($row->fields ?? []);
                $row->image  = self::image($row->media);
                $row->thumb  = self::image($row->media, 'l');
                $row->link   = Route::_(\TemPlaza\Component\TZ_Portfolio\Site\Helper\RouteHelper::getArticleRoute($row->id . ':' . $row->alias, $row->catid, $row->language ?? 0));
                $row->intro  = trim(strip_tags((string) $row->introtext));
                $row->kind   = !empty($row->fields['ev_date']) ? 'event' : (!empty($row->fields['ev_day']) ? 'session' : '');
                $row->kind === 'event' ? self::event($row) : ($row->kind === 'session' ? self::session($row) : null);
            }

            return array_values($rows);
        }

        /** The time zone of the site: times of events are typed in the time of the place where they happen */
        public static function zone(): \DateTimeZone
        {
            return new \DateTimeZone(Factory::getApplication()->get('offset') ?: 'UTC');
        }

        protected static function time(string $day, string $hour): int
        {
            try {
                return (new \DateTime(trim($day . ' ' . (preg_match('/^\d{1,2}:\d{2}$/', $hour) ? $hour : '')), self::zone()))->getTimestamp();
            } catch (\Throwable $e) {
                return 0;
            }
        }

        public static function event(object $row): void
        {
            $f            = $row->fields;
            $row->from    = self::time($f['ev_date'], (string) ($f['ev_time'] ?? ''));
            $row->last    = !empty($f['ev_until']) ? self::time($f['ev_until'], '') : self::time($f['ev_date'], '');
            $row->hour    = $f['ev_time'] ?? '';
            $place        = json_decode((string) ($f['ev_place'] ?? ''), true) ?: [];
            $row->address = (string) ($place['address'] ?? '');
            $row->geo     = !empty($place['lat']) ? [(float) $place['lat'], (float) $place['lng']] : null;
            $parts        = array_map('trim', explode(',', $row->address));
            $row->city    = (string) end($parts);
            $row->venue   = count($parts) > 1 ? $parts[0] : '';
            $row->price   = isset($f['ev_price']) && $f['ev_price'] !== '' ? (float) $f['ev_price'] : null;
            $row->status  = strtolower(trim((string) ($f['ev_status'] ?? '')));
            $row->hue     = preg_replace('/[^a-z]/', '', strtolower((string) ($f['ev_hue'] ?? '')));
            $row->lead    = trim((string) ($f['ev_lead'] ?? '')) ?: $row->intro;
            $row->plan    = trim((string) ($f['ev_sessions'] ?? ''));
            $url          = json_decode((string) ($f['ev_tickets'] ?? ''), true);
            $row->tickets = self::link((string) ($url['url'] ?? ''));
            $row->past    = $row->last + 86400 < time();
            $row->buyable = !$row->past && !in_array($row->status, ['sold out', 'cancelled'], true);
            if ($row->tickets === '' && $row->buyable && ($page = self::pageLink('tickets'))) {
                $row->tickets = $page . (str_contains($page, '?') ? '&' : '?') . 'event=' . rawurlencode($row->alias);
            }
        }

        public static function session(object $row): void
        {
            $f          = $row->fields;
            $row->day   = substr((string) $f['ev_day'], 0, 10);
            $row->start = (string) ($f['ev_start'] ?? '');
            $row->end   = (string) ($f['ev_end'] ?? '');
            $row->from  = self::time($row->day, $row->start);
            $row->to    = $row->end !== '' ? self::time($row->day, $row->end) : $row->from + 3600;
            $row->to   += $row->to < $row->from ? 86400 : 0;
            $row->room  = trim((string) ($f['ev_room'] ?? ''));
            $row->track = trim((string) ($f['ev_track'] ?? ''));
            $row->what  = trim((string) ($f['ev_kind'] ?? ''));
        }

        /** Events by date. $opt: catid, limit, past (0|1), exclude, featured */
        public static function events(array $opt = []): array
        {
            $limit = (int) ($opt['limit'] ?? 0);
            $list  = array_filter(self::articles(['limit' => 0, 'has' => 'ev_date'] + $opt), static fn ($e) => $e->from && (!empty($opt['past']) || !$e->past));
            usort($list, static fn ($a, $b) => $a->from <=> $b->from);

            return $limit ? array_slice($list, 0, $limit) : $list;
        }

        /** Sessions by time, each with ->people. $opt: catid, limit */
        public static function sessions(array $opt = []): array
        {
            $limit = (int) ($opt['limit'] ?? 0);
            $list  = array_filter(self::articles(['limit' => 0, 'has' => 'ev_day'] + $opt), static fn ($s) => (bool) $s->from);
            usort($list, static fn ($a, $b) => $a->from <=> $b->from ?: $a->id <=> $b->id);
            $list   = $limit ? array_slice($list, 0, $limit) : $list;
            $people = self::people(array_column($list, 'id'));
            foreach ($list as $s) {
                $s->people = $people[$s->id] ?? [];
            }

            return $list;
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

        /** One event or session, with people */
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

        /** The event a session belongs to: the one that names the category of the session as its programme */
        public static function eventOf(object $session): ?object
        {
            foreach (self::events(['past' => 1]) as $event) {
                if ($event->plan !== '' && in_array(mb_strtolower($event->plan), [mb_strtolower($session->category), (string) $session->catid], true)) {
                    return $event;
                }
            }

            return null;
        }

        /** The sessions of an event */
        public static function programme(object $event): array
        {
            if ($event->plan === '' || !self::portfolio()) {
                return [];
            }
            $db = self::db();
            $id = ctype_digit($event->plan) ? (int) $event->plan : (int) $db->setQuery('SELECT id FROM #__tz_portfolio_categories WHERE published = 1 AND title = ' . $db->quote($event->plan) . ' ORDER BY level DESC', 0, 1)->loadResult();

            return $id ? self::sessions(['catid' => [$id]]) : [];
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

        /** A moment in the time zone of the site, in the language of the page */
        public static function date(int $time, string $format): string
        {
            return HTMLHelper::_('date', gmdate('Y-m-d H:i:s', $time), $format);
        }

        /** "14 and 15 October 2027", "5 to 7 March 2027", "30 October to 2 November 2027" */
        public static function range(int $from, int $last, bool $year = true, string $month = 'F'): string
        {
            $d = static fn ($t, $f) => self::date($t, $f);
            $y = $year ? ' ' . $d($last ?: $from, 'Y') : '';
            if (!$last || $d($from, 'Y-m-d') === $d($last, 'Y-m-d')) {
                return $d($from, 'j ' . $month) . $y;
            }
            $days = (int) (new \DateTime($d($from, 'Y-m-d')))->diff(new \DateTime($d($last, 'Y-m-d')))->days;
            $key  = $days > 1 ? 'TPL_EVENTORY_RANGE_TO' : 'TPL_EVENTORY_RANGE_AND';

            return Text::sprintf($key, $d($from, $d($from, 'Y-m') === $d($last, 'Y-m') ? 'j' : 'j ' . $month), $d($last, 'j ' . $month)) . $y;
        }

        public static function money(?float $value, string $sign = '€'): string
        {
            return $value === null ? '' : ($value > 0 ? $sign . rtrim(rtrim(number_format($value, 2, '.', ' '), '0'), '.') : Text::_('TPL_EVENTORY_FREE'));
        }

        /** What a session button hands to the plan of the visitor */
        public static function pick(object $s, string $event, string $place): string
        {
            return self::esc(json_encode(['id' => $s->id, 't' => $s->title, 'u' => $s->link, 'a' => $s->from, 'b' => $s->to, 'r' => $s->room, 'e' => $event, 'p' => $place], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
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

        /** Style attribute for a colour of the template (green, blue, brown, orange, yellow, red) or any hex colour */
        public static function hue(string $hue): string
        {
            return $hue === '' ? '' : ' style="--hue:' . ($hue[0] === '#' ? $hue : 'var(--h-' . $hue . ')') . ';--hue-ink:' . (self::bright($hue) ? '#14110a' : '#fff') . '"';
        }

        /**
         * TZ Portfolio has no input for the name of a field: a field that was made by hand has a title only.
         * Those are known by their English title, in small letters. The fields of the quickstart and the ones
         * the installer makes carry the name.
         */
        public const TITLES = [
            'date' => 'ev_date', 'last day' => 'ev_until', 'doors' => 'ev_time', 'place' => 'ev_place', 'price from' => 'ev_price',
            'tickets' => 'ev_tickets', 'status' => 'ev_status', 'colour' => 'ev_hue', 'color' => 'ev_hue', 'one line' => 'ev_lead',
            'category with the programme' => 'ev_sessions', 'day' => 'ev_day', 'starts' => 'ev_start', 'ends' => 'ev_end',
            'room or stage' => 'ev_room', 'track' => 'ev_track', 'kind' => 'ev_kind',
        ];

        /** The name the template knows a field by, or an empty text */
        public static function fieldName(?string $name, ?string $title): string
        {
            $name = trim((string) $name);

            return $name !== '' ? $name : (self::TITLES[mb_strtolower(trim((string) $title))] ?? '');
        }

        /** SQL condition: the field with this alias is one of these names, by its name or else by its title */
        public static function fieldIs(string $alias, array $names): string
        {
            $db     = self::db();
            $titles = array_keys(array_intersect(self::TITLES, $names));
            $in     = static fn (array $list) => implode(',', array_map([$db, 'quote'], $list));

            return '(' . $alias . '.name IN (' . $in($names) . ')' . ($titles ? ' OR ((' . $alias . '.name IS NULL OR ' . $alias . '.name = ' . $db->quote('') . ') AND LOWER(' . $alias . '.title) IN (' . $in($titles) . '))' : '') . ')';
        }

        /** Ids of the extra fields the template knows and shows in its own way */
        public static function ownFields(): array
        {
            $db = self::db();

            return array_map('intval', $db->setQuery('SELECT id FROM #__tz_portfolio_fields AS f WHERE ' . self::fieldIs('f', array_values(array_unique(self::TITLES))))->loadColumn() ?: []);
        }

        /** Whether dark letters read better on this colour */
        protected static function bright(string $hue): bool
        {
            if ($hue[0] !== '#') {
                return in_array($hue, ['yellow', 'orange'], true);
            }
            $hex = strlen($hue) < 7 ? preg_replace('/([0-9a-f])/i', '$1$1', substr($hue, 1, 3)) : substr($hue, 1, 6);
            [$r, $g, $b] = array_map('hexdec', str_split($hex, 2));

            return $r * 299 + $g * 587 + $b * 114 > 140000;
        }

        /** schema.org data of an event */
        public static function schema(object $e): array
        {
            $iso  = static fn ($t, $f) => (new \DateTime('@' . $t))->setTimezone(self::zone())->format($f);
            $base = rtrim(Uri::root(), '/');
            $path = Uri::root(true);
            $abs  = static fn ($u) => preg_match('#^https?://#', $u) ? $u : substr($base, 0, strlen($base) - strlen($path)) . $u;
            $data = ['@context' => 'https://schema.org', '@type' => 'Event', 'name' => $e->title, 'description' => $e->intro, 'url' => $abs($e->link),
                'startDate' => $iso($e->from, 'c'), 'endDate' => $iso($e->last, 'Y-m-d'),
                'eventStatus' => 'https://schema.org/' . ($e->status === 'cancelled' ? 'EventCancelled' : 'EventScheduled'), 'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
                'location' => ['@type' => 'Place', 'name' => $e->venue ?: $e->city, 'address' => $e->address] + ($e->geo ? ['geo' => ['@type' => 'GeoCoordinates', 'latitude' => $e->geo[0], 'longitude' => $e->geo[1]]] : []),
                'organizer' => ['@type' => 'Organization', 'name' => Factory::getApplication()->get('sitename'), 'url' => $base]];
            if ($e->image) {
                $data['image'] = $abs(self::url($e->image));
            }
            if ($e->price !== null) {
                $data['offers'] = ['@type' => 'Offer', 'price' => $e->price, 'priceCurrency' => 'EUR', 'availability' => 'https://schema.org/' . ($e->status === 'sold out' ? 'SoldOut' : ($e->status === 'few left' ? 'LimitedAvailability' : 'InStock')), 'url' => $abs($e->tickets ?: $e->link)];
            }
            foreach ($e->people ?? [] as $p) {
                $data['performer'][] = ['@type' => 'Person', 'name' => $p->name];
            }

            return $data;
        }
    }

    TplEventoryKinds::words();
}
