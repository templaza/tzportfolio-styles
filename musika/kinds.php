<?php
/**
 * Musika, a style of TZ Portfolio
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

if (!class_exists('TplMusikaKinds', false)) {
    /**
     * The articles of the template Musika: which kind an article is, its fields, its card and its page. The kind is told by the one extra
     * field that only this kind has. The template reads its articles from here as well, so they are drawn and mended in one place.
     */
    class TplMusikaKinds
    {
        /** The site template these pages are made for */
        public const TPL = 'tz_musika';

        public const PATH = 'components/com_tz_portfolio/styles/musika/';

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
            foreach ($ids as $id) {
                if (($row = self::item($id)) && $row->kind) {
                    $rows[$id] = $row;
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
            if (!is_object($style) || $style->template !== 'musika') {
                if ($file = TZ_PortfolioTemplate::getCssStyleName('musika', ComponentHelper::getParams('com_tz_portfolio'), [])) {
                    $app->getDocument()->getWebAssetManager()->registerAndUseStyle('com_tz_portfolio.style.musika', COM_TZ_PORTFOLIO_MEDIA_BASE . '/css/' . $file, ['version' => 'auto']);
                }
            }
        }

        /** The words of the style. The own language of the site wins over English. */
        public static function words(): void
        {
            $lang = Factory::getApplication()->getLanguage();
            $lang->load('tpl_musika', JPATH_SITE . '/' . self::PATH, 'en-GB', false, false);
            $lang->load('tpl_musika', JPATH_SITE . '/' . self::PATH, null, false, false);
        }

        /** A part of a page: kinds/card.php with $displayData */
        public static function part(string $name, array $data = []): string
        {
            self::load();
            ob_start();
            (static function (string $__file, array $displayData) { include $__file; })(JPATH_SITE . '/' . self::PATH . 'kinds/' . $name . '.php', $data);

            return (string) ob_get_clean();
        }

        /** A widget of the template on a page of the style, or an empty text when the template does not have it */
        public static function widget(string $name, array $data = []): string
        {
            $path = JPATH_ROOT . '/templates/' . self::TPL . '/html/layouts';

            return is_file($path . '/musika/' . $name . '.php') ? LayoutHelper::render('musika.' . $name, $data, $path) : '';
        }

        /** A script of the template. Its widgets use the same ones, so they stay there. */
        public static function script(string $name): void
        {
            if (class_exists('MusikaHelper', false)) {
                MusikaHelper::script($name);
            }
        }

        /** An extra class for the body of this page */
        public static function page(string $class): void
        {
            if (class_exists('MusikaHelper', false)) {
                MusikaHelper::page($class);
            }
        }

        /** Concerts are articles of Joomla, the template reads them */
        public static function events(array $opt = []): array
        {
            return class_exists('MusikaHelper', false) ? MusikaHelper::events($opt) : [];
        }

        /** @var array  Releases whose songs the player of this page may need: id => data */
        protected static array $queue = [];

        protected static array $palettes = [];

        public static function esc($value): string
        {
            return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }

        public static function db(): DatabaseInterface
        {
            return Factory::getContainer()->get(DatabaseInterface::class);
        }

        public static function musicHelper(): ?string
        {
            static $class = null;
            if ($class === null) {
                $class = '';
                $name  = 'TemPlaza\\Component\\TZ_Portfolio\\AddOn\\Content\\Music\\Site\\Helper\\MusicHelper';
                $file  = JPATH_SITE . '/components/com_tz_portfolio/add-ons/content/music/src/Helper/MusicHelper.php';
                if (is_file($file) && self::portfolio()) {
                    if (!class_exists($name)) {
                        require_once $file;
                    }
                    $class = class_exists($name) ? $name : '';
                }
            }

            return $class ?: null;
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

        /**
         * The fields of TZ Portfolio, id => name. Its form for fields has no name, so a field made by hand
         * is recognised by its title.
         */
        public static function fieldNames(): array
        {
            static $names = null;
            if ($names === null) {
                $titles = ['artist' => 'tb_artist', 'catalogue number' => 'tb_catno', 'format' => 'tb_format', 'recorded' => 'tb_recorded',
                    'credits' => 'tb_credits', 'plays' => 'tb_role', 'based in' => 'tb_base', 'with us since' => 'tb_since'];
                $names  = [];
                foreach (self::db()->setQuery('SELECT id, name, title FROM #__tz_portfolio_fields WHERE published = 1')->loadObjectList() ?: [] as $f) {
                    $names[(int) $f->id] = trim((string) $f->name) ?: ($titles[strtolower(trim((string) $f->title))] ?? 'field-' . $f->id);
                }
            }

            return $names;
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

        /**
         * Articles of TZ Portfolio with their picture, extra fields and tags.
         *
         * @param   array  $opt  catid, limit, order (released|title|ordering|hits|random), ids, tags, exclude, featured
         */
        public static function articles(array $opt = []): array
        {
            if (!self::portfolio()) {
                return [];
            }
            $db    = self::db();
            $user  = Factory::getApplication()->getIdentity();
            $now   = $db->quote(Factory::getDate()->toSql());
            $query = $db->getQuery(true)
                ->select('c.id, c.title, c.alias, c.introtext, c.' . $db->quoteName('fulltext') . ', c.created, c.publish_up, c.media, c.attribs, c.featured, c.language')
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
            if (!empty($opt['ids'])) {
                $query->where('c.id IN (' . implode(',', ArrayHelper::toInteger((array) $opt['ids'])) . ')');
            }
            if (!empty($opt['exclude'])) {
                $query->where('c.id NOT IN (' . implode(',', ArrayHelper::toInteger((array) $opt['exclude'])) . ')');
            }
            if (!empty($opt['tags'])) {
                $query->join('INNER', '#__tz_portfolio_tag_content_map AS tm ON tm.contentid = c.id AND tm.tagsid IN (' . implode(',', ArrayHelper::toInteger((array) $opt['tags'])) . ')')->group('c.id');
            }
            if (!empty($opt['featured'])) {
                $query->where('c.featured = 1');
            }
            // Without a category: only what the named field marks as a record (tb_catno) or an artist (tb_role)
            if (!empty($opt['has']) && empty($opt['catid']) && empty($opt['ids'])) {
                $fids = array_keys(self::fieldNames(), $opt['has'], true);
                if ($fids) {
                    $query->where('c.id IN (SELECT hv.contentid FROM #__tz_portfolio_field_content_map AS hv WHERE hv.fieldsid IN (' . implode(',', $fids) . ') AND hv.value <> ' . $db->quote('') . ')');
                }
            }
            if (!empty($opt['title'])) {
                $query->where('c.title = ' . $db->quote($opt['title']));
            }
            if (!empty($opt['artist'])) {
                $query->where('c.id IN (SELECT av.contentid FROM #__tz_portfolio_field_content_map AS av WHERE av.fieldsid IN (' . implode(',', array_keys(self::fieldNames(), 'tb_artist', true) ?: [0]) . ') AND av.value = ' . $db->quote($opt['artist']) . ')');
            }
            $order = ['released' => 'c.created DESC', 'title' => 'c.title ASC', 'ordering' => 'c.ordering ASC', 'hits' => 'c.hits DESC', 'random' => 'RAND()'];
            $query->order($order[$opt['order'] ?? 'released'] ?? 'c.created DESC');
            try {
                $rows = $db->setQuery($query, 0, (int) ($opt['limit'] ?? 0))->loadObjectList('id') ?: [];
            } catch (\Throwable $e) {
                return [];
            }
            if (!$rows) {
                return [];
            }
            $in     = implode(',', array_keys($rows));
            $fields = $db->setQuery('SELECT v.contentid, v.fieldsid, v.value FROM #__tz_portfolio_field_content_map AS v INNER JOIN #__tz_portfolio_fields AS f ON f.id = v.fieldsid AND f.published = 1 WHERE v.contentid IN (' . $in . ') ORDER BY f.ordering')->loadObjectList() ?: [];
            foreach ($fields as $f) {
                $rows[$f->contentid]->fields[self::fieldNames()[$f->fieldsid] ?? $f->fieldsid] = $f->value;
            }
            $tags = $db->setQuery('SELECT m.contentid, t.id, t.title, t.alias FROM #__tz_portfolio_tag_content_map AS m INNER JOIN #__tz_portfolio_tags AS t ON t.id = m.tagsid AND t.published = 1 WHERE m.contentid IN (' . $in . ')')->loadObjectList() ?: [];
            foreach ($tags as $t) {
                $rows[$t->contentid]->tags[(int) $t->id] = $t->title;
            }
            foreach ($rows as $row) {
                self::prepare($row);
            }

            return array_values($rows);
        }

        /** Completes a TZ Portfolio row: link, picture, palette and named fields */
        public static function prepare(object $row): object
        {
            $row->fields  = (array) ($row->fields ?? []);
            $row->tags    = (array) ($row->tags ?? []);
            $row->artist  = $row->fields['tb_artist'] ?? '';
            $row->catno   = $row->fields['tb_catno'] ?? '';
            $row->format  = $row->fields['tb_format'] ?? '';
            $row->year    = substr((string) $row->created, 0, 4);
            $row->image   = self::image($row->media);
            $row->thumb   = self::image($row->media, 'l');
            $row->palette = self::palette($row->image);
            $row->link    = Route::_(\TemPlaza\Component\TZ_Portfolio\Site\Helper\RouteHelper::getArticleRoute($row->id . ':' . $row->alias, $row->catid, $row->language ?? 0));

            return $row;
        }

        /** One article of TZ Portfolio. ->kind is release, artist or an empty string: the fields decide, not the category. */
        public static function item(int $id): ?object
        {
            static $items = [];
            if (!array_key_exists($id, $items)) {
                $row = self::articles(['ids' => [$id], 'limit' => 1])[0] ?? null;
                if ($row) {
                    $row->kind = $row->catno !== '' ? 'release' : (isset($row->fields['tb_role']) ? 'artist' : '');
                    if ($row->kind === 'release') {
                        self::release($row);
                    }
                }
                $items[$id] = $row;
            }

            return $items[$id];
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

        /** A release: an article with its songs. The songs are handed to the player of the page. */
        public static function release(object $row): object
        {
            $row->tracks = self::tracks((int) $row->id, $row->attribs ?? null);
            $row->length = array_sum(array_column($row->tracks, 'd'));
            if ($row->tracks) {
                self::$queue[(int) $row->id] = [
                    'id' => (int) $row->id, 'title' => $row->title, 'artist' => $row->artist, 'link' => $row->link, 'cover' => self::url($row->thumb),
                    'palette' => $row->palette, 'tracks' => $row->tracks,
                ];
            }

            return $row;
        }

        public static function releases(array $opt = []): array
        {
            return array_map([self::class, 'release'], self::articles($opt + ['has' => 'tb_catno']));
        }

        /** The songs of an album from the Music add-on: title, address, length and drawn waveform when known */
        public static function tracks(int $id, $attribs = null): array
        {
            $music = self::musicHelper();
            if (!$music) {
                return [];
            }
            $order = (string) $music::options(is_string($attribs) ? $attribs : null)->get('music_order', 'order');
            $list  = [];
            foreach ($music::tracks($music::songs($id, $order)) as $track) {
                $source = null;
                foreach ($track['sources'] as $s) {
                    if (strpos($s['type'], 'audio/') === 0) {
                        $source = $s;
                        break;
                    }
                }
                if (!$source) {
                    continue;
                }
                $item = ['t' => $track['title'], 'u' => $source['src'], 'd' => 0, 'p' => ''];
                // Optional drawing data next to the file: <song>.peaks.json = {"d": seconds, "p": "hex pairs"}
                $file = JPATH_ROOT . '/' . ltrim(preg_replace('#^' . preg_quote(Uri::root(true), '#') . '/#', '', rawurldecode(explode('?', $source['src'])[0])), '/');
                $side = preg_replace('/\.[a-z0-9]+$/i', '.peaks.json', $file);
                if (is_file($side) && ($data = json_decode((string) file_get_contents($side), true))) {
                    $item['d'] = (float) ($data['d'] ?? 0);
                    $item['p'] = preg_replace('/[^0-9a-f]/', '', (string) ($data['p'] ?? ''));
                }
                $list[] = $item;
            }

            return $list;
        }

        /** Everything the player of this page may be asked to play */
        public static function queue(): array
        {
            return self::$queue;
        }

        public static function time($seconds): string
        {
            $s = (int) round((float) $seconds);

            return $s > 0 ? sprintf('%d:%02d', intdiv($s, 60), $s % 60) : '';
        }

        /** Style attribute value with the colours of a sleeve */
        public static function vars(array $palette): string
        {
            return '--sl-bg:' . $palette[0] . ';--sl-ink:' . $palette[1] . ';--sl-acc:' . $palette[2];
        }

        /**
         * The three inks of a sleeve, read from the picture itself: ground, ink with a contrast of at least 4.5
         * and an accent. The result is kept in the Joomla cache folder.
         *
         * @return  string[]  Three hex colours
         */
        public static function palette(string $image): array
        {
            $default = ['#121214', '#f4f5f6', '#e4002b'];
            $file    = JPATH_ROOT . '/' . $image;
            if ($image === '' || !is_file($file) || !function_exists('imagecreatefromstring')) {
                return $default;
            }
            $store = JPATH_CACHE . '/tz_musika/palettes.json';
            if (!self::$palettes && is_file($store)) {
                self::$palettes = (array) json_decode((string) file_get_contents($store), true);
            }
            $key = $image . '@' . filemtime($file);
            if (isset(self::$palettes[$key])) {
                return self::$palettes[$key];
            }
            $src = @imagecreatefromstring((string) file_get_contents($file));
            if (!$src) {
                return $default;
            }
            $n     = 64;
            $small = imagecreatetruecolor($n, $n);
            imagecopyresized($small, $src, 0, 0, 0, 0, $n, $n, imagesx($src), imagesy($src));
            $bins = [];
            for ($y = 0; $y < $n; $y++) {
                for ($x = 0; $x < $n; $x++) {
                    $c = imagecolorat($small, $x, $y);
                    $r = ($c >> 16) & 255;
                    $g = ($c >> 8) & 255;
                    $b = $c & 255;
                    $k = ($r >> 5) . '-' . ($g >> 5) . '-' . ($b >> 5);
                    $w = ($x < 3 || $y < 3 || $x > $n - 4 || $y > $n - 4) ? 3 : 1;
                    $bins[$k] = $bins[$k] ?? [0, 0, 0, 0];
                    $bins[$k][0] += $w;
                    $bins[$k][1] += $r * $w;
                    $bins[$k][2] += $g * $w;
                    $bins[$k][3] += $b * $w;
                }
            }
            usort($bins, static fn ($a, $b) => $b[0] <=> $a[0]);
            $colors = [];
            foreach (array_slice($bins, 0, 24) as $bin) {
                if ($bin[0] > 14) {
                    $colors[] = [$bin[1] / $bin[0], $bin[2] / $bin[0], $bin[3] / $bin[0], $bin[0]];
                }
            }
            $bg       = $colors[0] ?? [18, 18, 20, 1];
            $lum      = static function ($c) {
                $v = array_map(static fn ($x) => ($x / 255) <= .03928 ? $x / 255 / 12.92 : (($x / 255 + .055) / 1.055) ** 2.4, array_slice($c, 0, 3));

                return .2126 * $v[0] + .7152 * $v[1] + .0722 * $v[2];
            };
            $contrast = static function ($a, $b) use ($lum) {
                $x = $lum($a);
                $y = $lum($b);

                return (max($x, $y) + .05) / (min($x, $y) + .05);
            };
            $ink = null;
            foreach ($colors as $c) {
                if ($contrast($bg, $c) >= 4.5 && (!$ink || $contrast($bg, $c) > $contrast($bg, $ink))) {
                    $ink = $c;
                }
            }
            $ink = $ink ?: ($contrast($bg, [255, 255, 255]) > $contrast($bg, [14, 14, 16]) ? [255, 255, 255] : [14, 14, 16]);
            $acc  = $ink;
            $best = 0;
            foreach ($colors as $c) {
                $sat  = max($c[0], $c[1], $c[2]) - min($c[0], $c[1], $c[2]);
                $dist = min(abs($c[0] - $ink[0]) + abs($c[1] - $ink[1]) + abs($c[2] - $ink[2]), 200) + $sat;
                if ($contrast($bg, $c) >= 1.7 && $dist > 90 && $dist * sqrt($c[3]) > $best) {
                    $best = $dist * sqrt($c[3]);
                    $acc  = $c;
                }
            }
            $hex    = static fn ($c) => sprintf('#%02x%02x%02x', (int) round($c[0]), (int) round($c[1]), (int) round($c[2]));
            $result = [$hex($bg), $hex($ink), $hex($acc)];
            self::$palettes[$key] = $result;
            if (!is_dir(dirname($store))) {
                @mkdir(dirname($store), 0755, true);
            }
            @file_put_contents($store, json_encode(self::$palettes), LOCK_EX);

            return $result;
        }

        public static function playButton(int $id, int $index, string $label, string $class = ''): string
        {
            return '<button type="button" class="tb-play ' . self::esc($class) . '" data-tb-play="' . $id . '" data-tb-index="' . $index . '" aria-label="' . self::esc(Text::sprintf('TPL_MUSIKA_PLAY_X', $label)) . '">'
                . '<svg class="tb-play__on" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4.5v15l12.5-7.5z"/></svg><svg class="tb-play__off" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 4.5h4.2v15H6zm7.8 0H18v15h-4.2z"/></svg></button>';
        }
    }

    TplMusikaKinds::words();
}
