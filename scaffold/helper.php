<?php
/**
 * Scaffold, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioTemplate;

if (!class_exists('TpScaffold', false)) {
    /**
     * What the pages of the style need. An article is a building, a room, a bridge or a job, told by the one extra field that
     * only this kind has. Every other article keeps the layout of TZ Portfolio.
     *
     * A site template can use the cards on its own pages: require this file and echo TpScaffold::cards([1, 2, 3]).
     */
    class TpScaffold
    {
        public const STYLE = 'scaffold';

        public const PATH = 'components/com_tz_portfolio/styles/scaffold/';

        /**
         * The options of the layout this page has. A page without a layout of the style takes them from the first one.
         * The defaults apply until a layout is saved in the administrator.
         */
        public static function options(): Registry
        {
            static $options = null;
            if ($options !== null) {
                return $options;
            }
            $style   = TZ_PortfolioTemplate::getTemplate(true);
            $options = is_object($style) && $style->template === self::STYLE && $style->params instanceof Registry ? clone $style->params : null;
            if (!$options) {
                try {
                    $options = new Registry((string) self::db()->setQuery('SELECT params FROM #__tz_portfolio_templates WHERE template = ' . self::db()->quote(self::STYLE) . ' ORDER BY id', 0, 1)->loadResult());
                } catch (\Throwable $e) {
                    $options = new Registry();
                }
            }
            foreach (['sign' => '€', 'currency' => 'EUR', 'shortlist' => 1, 'ask' => '', 'plan_building' => '', 'plan_room' => '', 'plan_bridge' => '', 'fields' => ''] as $name => $value) {
                $options->def($name, $value);
            }

            return $options;
        }

        /** Language, scripts and, outside the pages of TZ Portfolio, the stylesheet of the style */
        public static function load(bool $css = false): void
        {
            static $done = [];
            if (empty($done['lang'])) {
                $done['lang'] = true;
                $lang         = Factory::getApplication()->getLanguage();
                $lang->load('tpl_scaffold', JPATH_SITE . '/' . self::PATH, 'en-GB', false, false);
                $lang->load('tpl_scaffold', JPATH_SITE . '/' . self::PATH, null, true, false);
                self::script('scaffold');
            }
            if ($css && empty($done['css'])) {
                $done['css'] = true;
                if ($file = TZ_PortfolioTemplate::getCssStyleName(self::STYLE, ComponentHelper::getParams('com_tz_portfolio'), [])) {
                    Factory::getApplication()->getDocument()->getWebAssetManager()->registerAndUseStyle('com_tz_portfolio.style.scaffold', COM_TZ_PORTFOLIO_MEDIA_BASE . '/css/' . $file, ['version' => 'auto']);
                }
            }
        }

        /** Loads a script of the style: script('model') is js/model.js. scaffold.js always comes first. */
        public static function script(string $name): void
        {
            $wa = Factory::getApplication()->getDocument()->getWebAssetManager();
            foreach (array_unique(['scaffold', $name]) as $file) {
                $id = 'com_tz_portfolio.style.scaffold.' . $file;
                if (!$wa->assetExists('script', $id)) {
                    $path = self::PATH . 'js/' . $file . '.js';
                    $wa->registerScript($id, $path, ['version' => (string) @filemtime(JPATH_ROOT . '/' . $path)], ['defer' => true], $file === 'scaffold' ? [] : ['com_tz_portfolio.style.scaffold.scaffold']);
                }
                $wa->useScript($id);
            }
        }

        /** A part of a page: layouts/card.php with $data as its variables */
        public static function part(string $name, array $data = []): string
        {
            ob_start();
            (static function (string $__file, array $__data) { extract($__data); include $__file; })(JPATH_SITE . '/' . self::PATH . 'layouts/' . $name . '.php', $data);

            return (string) ob_get_clean();
        }

        /**
         * The cards of these articles, in this order. Bridges below each other are drawn at one scale.
         * Returns an empty text when one of the articles is not known to the style, so that the page can show its own cards.
         */
        public static function cards(array $ids, int $columns = 3, string $heading = 'h3'): string
        {
            $rows = array_filter(array_column(self::articles(['ids' => $ids ?: [0]]), null, 'id'), static fn ($row) => $row->kind !== '');
            if (!$rows || count($rows) !== count(array_unique($ids))) {
                return '';
            }
            self::load(true);
            $scale = $columns === 1 ? self::scale($rows) : 0;
            $html  = '';
            foreach ($ids as $id) {
                $html .= self::part('card', ['row' => $rows[$id], 'heading' => $heading, 'scale' => $scale]);
            }

            return '<div class="sf-cards is-' . reset($rows)->kind . ($scale ? ' is-scaled' : '') . '" style="--cols:' . max(1, $columns) . '">' . $html . '</div>';
        }

        /** How many metres the widest of these bridges takes, or 0 without bridges */
        public static function scale(array $rows): float
        {
            return max([0, ...array_map(static fn ($row) => $row->kind === 'bridge' ? self::width($row->type, $row->span) * 1.02 : 0, array_values($rows))]);
        }

        /** The links of an article: ask about it, and plan one like it. [[address, text], ...] */
        public static function links(object $row): array
        {
            $options = self::options();
            $values  = ['title' => $row->title, 'id' => $row->id] + match ($row->kind) {
                'building' => ['storeys' => $row->model['floors'], 'bays' => $row->model['bays'], 'frame' => $row->model['frame'], 'facade' => $row->model['skin'], 'roof' => $row->model['roof']],
                'room'     => ['room' => $row->key],
                'bridge'   => ['type' => $row->type, 'span' => (int) $row->span],
                default    => [],
            };
            $links = [];
            foreach (['ask' => 'WANT_', 'plan_' . $row->kind => 'PLAN_'] as $name => $text) {
                $link = trim((string) $options->get($name, ''));
                if ($link !== '' && !($name === 'ask' && $row->kind === 'job')) {
                    foreach ($values as $key => $value) {
                        $link = str_replace('{' . $key . '}', rawurlencode((string) $value), $link);
                    }
                    if (!preg_match('/^\s*(javascript|data|vbscript):/i', $link)) {
                        $links[] = [str_starts_with($link, 'index.php?') ? Route::_($link, false) : $link, Text::_('TPL_SCAFFOLD_' . $text . strtoupper($row->kind))];
                    }
                }
            }

            return $links;
        }

        /** Address of a file of the style, with the time it was changed */
        public static function asset(string $path): string
        {
            $file = self::PATH . $path;

            return self::url($file) . (is_file(JPATH_ROOT . '/' . $file) ? '?' . substr(md5((string) filemtime(JPATH_ROOT . '/' . $file)), 0, 6) : '');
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

        public static function url(string $path): string
        {
            return $path === '' || preg_match('#^(https?:)?//#', $path) ? $path : Uri::root(true) . '/' . implode('/', array_map('rawurlencode', explode('/', ltrim($path, '/'))));
        }

        /** Data for a script, safe inside an attribute with double quotes */
        public static function data(array $data): string
        {
            return self::esc(json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
        }

        /** The field that only one kind of article has */
        public const KINDS = ['building' => 'sf_storeys', 'room' => 'sf_room', 'bridge' => 'sf_kind', 'job' => 'sf_shift'];

        /** The other fields of each kind */
        public const FIELDS = [
            'building' => ['storeys', 'bays', 'frame', 'skin', 'roof', 'use', 'place', 'area', 'weeks', 'year', 'cost'],
            'room'     => ['room', 'from', 'weeks', 'dust', 'first'],
            'bridge'   => ['span', 'rise', 'over', 'place', 'carries', 'year', 'steel'],
            'job'      => ['shift', 'place', 'pay', 'until'],
        ];

        /** What the drawings know by name */
        public const FRAMES  = ['concrete', 'timber', 'steel'];
        public const SKINS   = ['brick', 'render', 'timber', 'tile'];
        public const ROOFS   = ['garden', 'solar', 'gable', 'plain'];
        public const ROOMS   = ['attic', 'bath', 'bed', 'kitchen', 'living', 'hall', 'heating', 'workshop'];
        public const BRIDGES = ['truss', 'arch', 'bow', 'stay', 'hang'];

        /** How large the picture of a room is */
        public const SIZES = ['attic' => [790, 230], 'bath' => [310, 170], 'bed' => [310, 170], 'kitchen' => [310, 170], 'living' => [310, 170], 'hall' => [130, 352], 'heating' => [380, 130], 'workshop' => [380, 130]];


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

        /** Articles of one kind. $opt as in articles() */
        public static function of(string $kind, array $opt = []): array
        {
            return isset(self::KINDS[$kind]) ? self::articles(['has' => self::KINDS[$kind]] + $opt) : [];
        }

        /** One building, room, bridge or job, with people */
        public static function item(int $id): ?object
        {
            static $items = [];
            if (!array_key_exists($id, $items)) {
                $items[$id] = self::articles(['ids' => [$id]])[0] ?? null;
            }

            return $items[$id];
        }

        /**
         * The extra fields of TZ Portfolio, id => name. The form of TZ Portfolio for a field has no name,
         * so a field that was made by hand is recognised by its title. The option "Fields" names those with other titles.
         */
        public static function fieldNames(): array
        {
            static $names = null;
            if ($names === null) {
                $titles = ['storeys' => 'sf_storeys', 'bays' => 'sf_bays', 'frame' => 'sf_frame', 'facade' => 'sf_skin', 'roof' => 'sf_roof', 'what is in it' => 'sf_use', 'floor area' => 'sf_area', 'cost' => 'sf_cost',
                    'place' => 'sf_place', 'year' => 'sf_year', 'weeks' => 'sf_weeks',
                    'room' => 'sf_room', 'from' => 'sf_from', 'dust' => 'sf_dust', 'what comes first' => 'sf_first',
                    'kind of bridge' => 'sf_kind', 'span' => 'sf_span', 'height above the road' => 'sf_rise', 'over' => 'sf_over', 'carries' => 'sf_carries', 'steel' => 'sf_steel',
                    'working hours' => 'sf_shift', 'pay' => 'sf_pay', 'apply by' => 'sf_until'];
                $names  = [];
                try {
                    $list = self::db()->setQuery('SELECT id, name, title FROM #__tz_portfolio_fields WHERE published = 1 ORDER BY id')->loadObjectList() ?: [];
                } catch (\Throwable $e) {
                    $list = [];
                }
                foreach ($list as $field) {
                    $name = trim((string) $field->name);
                    if (strpos($name, 'sf_') !== 0) {
                        $name = $titles[mb_strtolower(trim((string) $field->title))] ?? ($name ?: 'field-' . $field->id);
                    }
                    $names[(int) $field->id] = $name;
                }
                $known = array_unique(array_values($titles));
                foreach (preg_split('/\R/', (string) self::options()->get('fields', '')) as $line) {
                    if (preg_match('/^\s*(\w+)\s*[=:]\s*(\d+)\s*$/', $line, $m) && in_array($name = 'sf_' . (['facade' => 'skin'][strtolower($m[1])] ?? strtolower($m[1])), $known, true) && isset($names[(int) $m[2]])) {
                        $names[(int) $m[2]] = $name;
                    }
                }
            }

            return $names;
        }

        /** Ids of the extra fields the style knows and shows in its own way */
        public static function ownFields(): array
        {
            return array_keys(array_filter(self::fieldNames(), static fn ($name) => strpos($name, 'sf_') === 0));
        }

        /** What an article is, told by the field only this kind has: building, room, bridge, job or an empty text */
        public static function kind(array $fields): string
        {
            foreach (self::KINDS as $kind => $name) {
                if (trim((string) ($fields[$name] ?? '')) !== '') {
                    return $kind;
                }
            }

            return '';
        }

        /** The words of a drop-down list as the drawings know them: "Living room" is living, "Cable-stayed" is stay */
        public static function known(string $value, array $list): string
        {
            $value = strtolower(trim($value));
            $same  = ['living room' => 'living', 'bathroom' => 'bath', 'bedroom' => 'bed', 'hall and stairs' => 'hall', 'stairs' => 'hall', 'boiler room' => 'heating', 'cellar' => 'workshop', 'tied arch' => 'bow', 'cable-stayed' => 'stay', 'suspension' => 'hang', 'flat' => 'plain', 'plain' => 'plain', 'tiles' => 'tile'];
            $value = $same[$value] ?? $value;

            return in_array($value, $list, true) ? $value : '';
        }

        protected static function prepare(object $row): void
        {
            foreach (self::FIELDS[$row->kind] ?? [] as $name) {
                $row->$name = trim((string) ($row->fields['sf_' . $name] ?? ''));
            }
            $number = static fn (string $v) => (float) preg_replace('/[^0-9.]/', '', str_replace(',', '', $v));
            if ($row->kind === 'building') {
                $row->model = ['floors' => max(1, min(14, (int) $number($row->storeys))), 'bays' => max(3, min(12, (int) $number($row->bays) ?: 8)), 'frame' => self::known($row->frame, self::FRAMES) ?: 'concrete', 'skin' => self::known($row->skin, self::SKINS) ?: 'brick', 'roof' => self::known($row->roof, self::ROOFS) ?: 'plain'];
            } elseif ($row->kind === 'room') {
                $row->key   = self::known($row->room, self::ROOMS);
                $row->from  = $number($row->from);
                $row->weeks = $number($row->weeks);
            } elseif ($row->kind === 'bridge') {
                $row->type = self::known((string) ($row->fields['sf_kind'] ?? ''), self::BRIDGES) ?: 'truss';
                $row->span = $number($row->span);
                $row->rise = $number($row->rise);
            }
        }

        /** The line below the name of a building, a room, a bridge or a job */
        public static function line(object $row): string
        {
            $weeks = static fn (float $n) => Text::sprintf('TPL_SCAFFOLD_' . ($n == 1 ? 'N_WEEK' : 'N_WEEKS'), rtrim(rtrim(number_format($n, 1, '.', ''), '0'), '.'));

            return match ($row->kind) {
                'building' => Text::sprintf('TPL_SCAFFOLD_LINE_BUILDING', (int) $row->storeys, (int) $row->weeks ?: (int) round(self::programme($row->model)['total'])),
                'room'     => Text::sprintf('TPL_SCAFFOLD_LINE_ROOM', self::money($row->from), $weeks($row->weeks)),
                'bridge'   => Text::sprintf('TPL_SCAFFOLD_LINE_BRIDGE', Text::_('TPL_SCAFFOLD_KIND_' . strtoupper($row->type)), number_format($row->span, 0, '.', ',')),
                default    => '',
            };
        }

        /** A price with the currency sign of the options */
        public static function money(float $value): string
        {
            return ($value > 0 ? self::options()->get('sign', '€') . number_format($value, fmod($value, 1) > 0 ? 2 : 0, '.', ',') : Text::_('TPL_SCAFFOLD_FREE'));
        }

        /** When what happens on a site, in weeks. The same sums as in js/model.js. */
        public static function programme(array $o): array
        {
            $lerp  = static fn (float $a, float $b, float $t) => $a + ($b - $a) * $t;
            $big   = sqrt($o['bays'] * 4 / 32);
            $f0    = 3 + 2 * $big + 5;
            $d     = (['concrete' => 3.1, 'timber' => 1.5, 'steel' => 2][$o['frame']] ?? 3.1) * $lerp(.75, 1, $big);
            $top   = $f0 + $o['floors'] * $d;
            $lag   = $o['frame'] === 'concrete' ? 4 : 2;
            $close = $f0 + $o['floors'] * $d + $lag + 2.5 + (['brick' => 3.6, 'render' => 2.8, 'timber' => 2.4, 'tile' => 3.4][$o['skin']] ?? 3);
            $total = round($close + 12 + $o['floors'] * 1.45);

            return ['total' => $total, 'rows' => ['ground' => [0, $f0], 'frame' => [$f0, $top], 'skin' => [$f0 + $d + $lag, $close], 'inside' => [$f0 + 2 * $d + $lag + 3, $total - 2], 'garden' => [$total - 11, $total]]];
        }

        /** The programme as five small bars. Eighty weeks are the whole width, so two buildings can be compared. */
        public static function bars(array $model): string
        {
            $svg = '';
            $y   = 0;
            foreach (self::programme($model)['rows'] as $name => [$a, $b]) {
                $svg .= '<rect class="is-' . $name . '" x="' . round($a, 1) . '" y="' . 3 * $y++ . '" width="' . round(max(2, $b - $a), 1) . '" height="2"/>';
            }

            return '<svg class="sf-bars" viewBox="0 0 80 14" preserveAspectRatio="none" aria-hidden="true">' . $svg . '</svg>';
        }

        /**
         * A bridge from the side as an SVG, one unit is one metre. $scale: how many metres are as wide as the picture,
         * 0 for a picture that the bridge fills.
         */
        public static function elevation(string $type, float $span, float $rise = 0, float $scale = 0, string $class = ''): string
        {
            $span = max(10, $span);
            $side = ['truss' => 0, 'arch' => .16, 'bow' => .12, 'stay' => .46, 'hang' => .3][$type] ?? 0;
            $a    = -$side * $span;
            $b    = $span + $side * $span;
            $w    = $span / ($scale ?: $span); // lines get thinner when the bridge is small in its picture
            $thin = [];
            $fat  = [];
            $deck = $span * .012;
            $n    = static fn (float $v) => rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
            $up   = 0;
            $down = $span * .1;
            if ($type === 'truss') {
                $h = $rise ?: $span * .13;
                $k = max(6, (int) round($span / $h / 2) * 2);
                $k = min(14, $k);
                $s = $span / $k;
                $fat[] = 'M0 0L' . $n($s) . ' ' . $n(-$h) . 'H' . $n($span - $s) . 'L' . $n($span) . ' 0';
                for ($i = 1; $i < $k; $i++) {
                    $thin[] = 'M' . $n($i * $s) . ' 0V' . $n(-$h);
                    if ($i < $k - 1) {
                        $thin[] = $i < $k / 2 ? 'M' . $n($i * $s) . ' ' . $n(-$h) . 'L' . $n(($i + 1) * $s) . ' 0' : 'M' . $n($i * $s) . ' 0L' . $n(($i + 1) * $s) . ' ' . $n(-$h);
                    }
                }
                $up = $h;
            } elseif ($type === 'arch') {
                $h    = $rise ?: $span * .2;
                $foot = $h * .82; // the arch starts below the road
                $y    = static fn (float $x) => $foot - ($foot + $h * .18) * 4 * ($x / $span) * (1 - $x / $span);
                $fat[] = 'M0 ' . $n($foot) . 'Q' . $n($span / 2) . ' ' . $n($foot - 2 * ($foot + $h * .18)) . ' ' . $n($span) . ' ' . $n($foot);
                for ($i = 0; $i <= 14; $i++) {
                    $x = $a + ($b - $a) * $i / 14;
                    $thin[] = 'M' . $n($x) . ' 0V' . $n($x > 0 && $x < $span ? $y($x) : $foot * max(0, 1 - max(-$x, $x - $span) / ($side * $span + .01)));
                }
                $up   = $h * .18;
                $down = $foot;
            } elseif ($type === 'bow') {
                $h     = $rise ?: $span * .18;
                $fat[] = 'M0 0Q' . $n($span / 2) . ' ' . $n(-2 * $h) . ' ' . $n($span) . ' 0';
                for ($i = 1; $i < 13; $i++) {
                    $x      = $span * $i / 13;
                    $thin[] = 'M' . $n($x) . ' 0V' . $n(-4 * $h * ($x / $span) * (1 - $x / $span));
                }
                $up = $h;
            } elseif ($type === 'stay') {
                $h = $rise ?: $span * .24;
                foreach ([0, $span] as $j => $x) {
                    $fat[] = 'M' . $n($x) . ' ' . $n($span * .09) . 'V' . $n(-$h);
                    for ($i = 1; $i <= 7; $i++) {
                        $top    = -$h * (.42 + .56 * $i / 7);
                        $far    = $span * .5 * $i / 7.4;
                        $near   = $side * $span * $i / 7;
                        $thin[] = 'M' . $n($x + ($j ? $near : -$near)) . ' 0L' . $n($x) . ' ' . $n($top) . 'L' . $n($x + ($j ? -$far : $far)) . ' 0';
                    }
                }
                $up = $h;
            } else {
                $h   = $rise ?: $span * .12;
                $sag = $h * .9;
                foreach ([0, $span] as $x) {
                    $fat[] = 'M' . $n($x) . ' ' . $n($span * .07) . 'V' . $n(-$h);
                }
                $thin[] = 'M' . $n($a) . ' 0Q' . $n($a * .45) . ' ' . $n(-$h * .3) . ' 0 ' . $n(-$h) . 'Q' . $n($span / 2) . ' ' . $n(-$h + 2 * $sag) . ' ' . $n($span) . ' ' . $n(-$h) . 'Q' . $n($b - $a * -.45) . ' ' . $n(-$h * .3) . ' ' . $n($b) . ' 0';
                for ($i = 1; $i < 24; $i++) {
                    $x      = $span * $i / 24;
                    $thin[] = 'M' . $n($x) . ' 0V' . $n(-$h + $sag * 4 * ($x / $span) * (1 - $x / $span));
                }
                $up = $h;
            }
            $stroke = max($span * .009, ($scale ?: $span) * .0022);
            $left   = $scale ? ($span - $scale) / 2 : $a - $span * .02;
            $width  = $scale ?: $b - $a + $span * .04;
            $top    = -$up - $stroke * 2;
            $height = $up + $down + $stroke * 4;

            return '<svg class="sf-elev is-' . $type . ($class ? ' ' . $class : '') . '" viewBox="' . $n($left) . ' ' . $n($top) . ' ' . $n($width) . ' ' . $n($height) . '" aria-hidden="true">'
                . '<g fill="none" stroke="currentColor"><path d="' . implode('', $thin) . '" stroke-width="' . $n($stroke * .5) . '"/><path d="' . implode('', $fat) . '" stroke-width="' . $n($stroke * 1.35) . '" stroke-linejoin="round"/></g>'
                . '<rect x="' . $n($a) . '" y="' . $n(-$deck / 2) . '" width="' . $n($b - $a) . '" height="' . $n(max($deck, $stroke)) . '" fill="currentColor"/>'
                . (in_array($type, ['truss', 'bow'], true) ? '<path d="M' . $n(-$span * .012) . ' ' . $n($deck) . 'h' . $n($span * .024) . 'v' . $n($down) . 'h' . $n(-$span * .024) . 'zM' . $n($span * .988) . ' ' . $n($deck) . 'h' . $n($span * .024) . 'v' . $n($down) . 'h' . $n(-$span * .024) . 'z" fill="currentColor"/>' : '') . '</svg>';
        }

        /** How much ground a bridge takes with its two ends, in metres */
        public static function width(string $type, float $span): float
        {
            return $span * (1 + 2 * (['arch' => .16, 'bow' => .12, 'stay' => .46, 'hang' => .3][$type] ?? 0));
        }

        /** A room, half old and half new. With a label the line between them is a slider. */
        public static function halves(string $key, string $label = ''): string
        {
            [$w, $h] = self::SIZES[$key] ?? [310, 170];
            $img = static fn (string $n) => '<img class="is-' . $n . '" src="' . self::esc(self::asset('images/rooms/' . $key . '-' . $n . '.svg')) . '" alt="" width="' . $w . '" height="' . $h . '"' . ($label === '' ? ' loading="lazy"' : '') . '>';
            self::script('scaffold');

            return '<div class="sf-halves is-' . self::esc($key) . '" style="--w:' . $w . ';--h:' . $h . '">' . $img('old') . $img('new') . '<i></i>' . ($label !== '' ? '<input type="range" min="0" max="100" step="0.5" value="50" aria-label="' . self::esc($label) . '">' : '') . '</div>';
        }

        /** The heart of the Shortlist add-on, or nothing */
        public static function heart(object $row): string
        {
            $class = 'TemPlaza\\Component\\TZ_Portfolio\\AddOn\\Content\\Shortlist\\Site\\Helper\\ShortlistHelper';
            try {
                if (!self::options()->get('shortlist', 1) || !is_dir(JPATH_SITE . '/components/com_tz_portfolio/add-ons/content/shortlist')) {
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

        /** schema.org data of a building, a room, a bridge or a job */
        public static function schema(object $row): array
        {
            $base = rtrim(Uri::root(), '/');
            $path = Uri::root(true);
            $abs  = static fn ($u) => preg_match('#^https?://#', $u) ? $u : substr($base, 0, strlen($base) - strlen($path)) . $u;
            $data = ['@context' => 'https://schema.org', '@type' => ['room' => 'Service', 'job' => 'JobPosting'][$row->kind] ?? 'Place', 'name' => $row->title, 'description' => $row->intro, 'url' => $abs($row->link)];
            if ($row->image) {
                $data['image'] = $abs(self::url($row->image));
            }
            if ($row->kind === 'room' && $row->from) {
                $data['offers'] = ['@type' => 'Offer', 'priceSpecification' => ['@type' => 'PriceSpecification', 'minPrice' => $row->from, 'priceCurrency' => (string) self::options()->get('currency', 'EUR')]];
            } elseif ($row->kind === 'job') {
                unset($data['name']);
                $data += ['title' => $row->title, 'datePosted' => substr((string) $row->created, 0, 10), 'hiringOrganization' => ['@type' => 'Organization', 'name' => Factory::getApplication()->get('sitename')], 'jobLocation' => ['@type' => 'Place', 'address' => $row->place]];
                if ($row->until !== '' && ($t = strtotime($row->until))) {
                    $data['validThrough'] = gmdate('Y-m-d', $t);
                }
            } elseif ($row->kind === 'building' || $row->kind === 'bridge') {
                $data['address'] = $row->place;
            }

            return $data;
        }
    }
}
