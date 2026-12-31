<?php
/**
 * Syllabus, a style of TZ Portfolio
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

if (!class_exists('TpSyllabus', false)) {
    /**
     * What the pages of the style need. An article is a programme of a university or a subject of a school, told by the one
     * extra field that only this kind has. Every other article keeps the layout of TZ Portfolio.
     *
     * A site template can use the cards on its own pages: require this file and echo TpSyllabus::cards([1, 2, 3]).
     */
    class TpSyllabus
    {
        public const STYLE = 'syllabus';

        public const PATH = 'components/com_tz_portfolio/styles/syllabus/';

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
            foreach (['sign' => '£', 'currency' => 'GBP', 'shortlist' => 1, 'ask' => '', 'fees' => '', 'send' => '', 'colors' => '', 'hours' => self::HOURS, 'week' => self::WEEK, 'fields' => ''] as $name => $value) {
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
                $lang->load('tpl_syllabus', JPATH_SITE . '/' . self::PATH, 'en-GB', false, false);
                $lang->load('tpl_syllabus', JPATH_SITE . '/' . self::PATH, null, true, false);
                self::script('syllabus');
            }
            if ($css && empty($done['css'])) {
                $done['css'] = true;
                if ($file = TZ_PortfolioTemplate::getCssStyleName(self::STYLE, ComponentHelper::getParams('com_tz_portfolio'), [])) {
                    Factory::getApplication()->getDocument()->getWebAssetManager()->registerAndUseStyle('com_tz_portfolio.style.syllabus', COM_TZ_PORTFOLIO_MEDIA_BASE . '/css/' . $file, ['version' => 'auto']);
                }
            }
        }

        /** Loads a script of the style: script('week') is js/week.js. syllabus.js always comes first. */
        public static function script(string $name): void
        {
            $wa = Factory::getApplication()->getDocument()->getWebAssetManager();
            foreach (array_unique(['syllabus', $name]) as $file) {
                $id = 'com_tz_portfolio.style.syllabus.' . $file;
                if (!$wa->assetExists('script', $id)) {
                    $path = self::PATH . 'js/' . $file . '.js';
                    $wa->registerScript($id, $path, ['version' => (string) @filemtime(JPATH_ROOT . '/' . $path)], ['defer' => true], $file === 'syllabus' ? [] : ['com_tz_portfolio.style.syllabus.syllabus']);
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
         * The cards of these articles, in this order. $columns = 1 gives an index: lines under the ribbon of their faculty.
         * Returns an empty text when one of the articles is not known to the style, so that the page can show its own cards.
         */
        public static function cards(array $ids, int $columns = 3, string $heading = 'h3'): string
        {
            $rows = array_filter(array_column(self::articles(['ids' => $ids ?: [0]]), null, 'id'), static fn ($row) => $row->kind !== '');
            if (!$rows || count($rows) !== count(array_unique($ids))) {
                return '';
            }
            self::load(true);
            $list = array_map(static fn ($id) => $rows[$id], $ids);
            $kind = reset($rows)->kind;
            if ($columns === 1 && $kind === 'programme') {
                return self::part('index', ['rows' => $list, 'heading' => $heading]);
            }
            $html = implode('', array_map(static fn ($row) => self::part('card', ['row' => $row, 'heading' => $heading]), $list));

            return '<div class="sy-cards is-' . $kind . '" style="--cols:' . max(1, $columns) . '">' . $html . '</div>';
        }

        /** An address typed into an option: one of this site gets its friendly form, one that runs a script is dropped */
        public static function link(string $link): string
        {
            $link = trim($link);

            // Browsers skip spaces and control characters in front of and inside the scheme
            if (preg_match('/^(javascript|vbscript|data):/i', preg_replace('/[\x00-\x20]+/', '', html_entity_decode($link, ENT_QUOTES | ENT_HTML5, 'UTF-8')))) {
                return '';
            }

            return str_starts_with($link, 'index.php?') ? Route::_($link, false) : $link;
        }

        /** The links of an article: apply or ask, and what it costs. [[address, text, note for a form], ...] */
        public static function links(object $row): array
        {
            $options = self::options();
            $links   = [];
            foreach (['ask' => 'WANT_', 'fees' => 'FEES_'] as $name => $text) {
                $link = trim((string) $options->get($name, ''));
                if ($link !== '' && !($name === 'fees' && $row->kind !== 'programme')) {
                    foreach (['title' => $row->title, 'id' => $row->id, 'faculty' => $row->faculty ?? ''] as $key => $value) {
                        $link = str_replace('{' . $key . '}', rawurlencode((string) $value), $link);
                    }
                    if (($link = self::link($link)) !== '') {
                        $links[] = [$link, Text::_('TPL_SYLLABUS_' . $text . strtoupper($row->kind)), $name === 'ask' ? $row->title . ($row->kind === 'programme' ? ', ' . $row->degree : '') : ''];
                    }
                }
            }
            self::note();

            return $links;
        }

        /** The Form Builder of Astroid can take over what somebody has chosen here. Without Astroid nothing happens. */
        public static function note(): void
        {
            try {
                if (class_exists('Astroid\\Framework') && method_exists($document = \Astroid\Framework::getDocument(), 'loadFormNote')) {
                    $document->loadFormNote();
                }
            } catch (\Throwable $e) {
                // The buttons are links and work without it
            }
        }

        /** The colours of the faculties. The option "Colours" adds to them or changes them, one per line: Law | #5a1f86 */
        public static function colors(): array
        {
            static $colors = null;
            if ($colors === null) {
                $colors = self::COLORS;
                foreach (preg_split('/\R/', (string) self::options()->get('colors', '')) as $line) {
                    if (preg_match('/^\s*(.+?)\s*[|=]\s*(#[0-9a-f]{6}|#[0-9a-f]{3})\s*$/iu', $line, $m)) {
                        $colors[mb_strtolower($m[1])] = $m[2];
                    }
                }
            }

            return $colors;
        }

        /** The colour of a faculty or of a group of subjects. One that nobody has named gets one of the others, always the same. */
        public static function color(string $name): string
        {
            $colors = self::colors();
            $name   = mb_strtolower(trim($name));

            return $colors[$name] ?? array_values(self::COLORS)[crc32($name) % count(self::COLORS)];
        }

        private static function rgb(string $hex): array
        {
            $hex = ltrim($hex, '#');
            $hex = strlen($hex) === 3 ? $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2] : $hex;

            return array_map('hexdec', str_split($hex, 2));
        }

        private static function light(array $rgb): float
        {
            [$r, $g, $b] = array_map(static fn ($v) => ($v /= 255) <= .03928 ? $v / 12.92 : (($v + .055) / 1.055) ** 2.4, $rgb);

            return .2126 * $r + .7152 * $g + .0722 * $b;
        }

        /** A colour, what can be read on it, and the same colour dark enough for words on white, as CSS */
        public static function dress(string $color): string
        {
            $rgb = self::rgb($color);
            $ink = self::light($rgb) > .3 ? '#1f1523' : '#fff';
            while (self::light($rgb) > .165) {
                $rgb = array_map(static fn ($v) => $v * .94, $rgb);
            }

            $text = '#' . implode('', array_map(static fn ($v) => str_pad(dechex((int) round($v)), 2, '0', STR_PAD_LEFT), $rgb));

            return '--sy-c:' . $color . ';--sy-k:' . $ink . ';--sy-t:' . $text . ';--sy-o:' . ($ink === '#fff' ? $text : $color);
        }

        /** The week of the school as a table: [[day, [block or word, ...]], ...] and the hours */
        public static function week(): array
        {
            $rows  = [];
            $hours = array_values(array_filter(array_map('trim', explode('|', (string) self::options()->get('hours', self::HOURS))), 'strlen'));
            foreach (preg_split('/\R/', (string) self::options()->get('week', self::WEEK)) as $line) {
                $cells = array_map('trim', explode('|', $line));
                if (count($cells) > 1) {
                    $rows[] = [array_shift($cells), $cells];
                }
            }

            return [$hours, $rows];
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
        public const KINDS = ['programme' => 'sy_degree', 'subject' => 'sy_block'];

        /** The fields of each kind */
        public const FIELDS = [
            'programme' => ['degree', 'faculty', 'level', 'years', 'credits', 'lang', 'start', 'places', 'fee', 'entry', 'until', 'plan', 'after'],
            'subject'   => ['block', 'quarter', 'hours', 'teacher', 'leads', 'bring'],
        ];

        /** Academic silk: what the faculties of a university and the subjects of a school wear if nobody says otherwise */
        public const COLORS = ['arts and letters' => '#ece5d8', 'science' => '#d9a021', 'engineering' => '#c24e12', 'music' => '#e08aa4', 'law' => '#5a1f86', 'architecture' => '#5b55b8', 'economics' => '#1d3f7a', 'medicine' => '#0c6b45',
            'letters' => '#7a1f2b', 'sciences' => '#1f4a6e', 'arts' => '#b8791a', 'sport' => '#1b6249'];

        public const HOURS = '8.45 | 9.40 | 10.55 | 11.50 | 14.00';

        public const WEEK = "Monday | Tutor group | A | B | C | D\nTuesday | B | C | A | D | Games\nWednesday | A | D | C | B | Choir or studio\nThursday | C | A | D | Assembly | B\nFriday | D | B | A | C | Clubs";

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

        /** One programme or subject */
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
                $titles = ['degree' => 'sy_degree', 'faculty' => 'sy_faculty', 'level' => 'sy_level', 'length' => 'sy_years', 'credits' => 'sy_credits', 'language' => 'sy_lang', 'begins' => 'sy_start', 'places' => 'sy_places', 'fee' => 'sy_fee', 'entry' => 'sy_entry', 'apply by' => 'sy_until', 'curriculum' => 'sy_plan', 'afterwards' => 'sy_after',
                    'block' => 'sy_block', 'group of subjects' => 'sy_quarter', 'hours a week' => 'sy_hours', 'teacher' => 'sy_teacher', 'leads to' => 'sy_leads', 'you bring' => 'sy_bring'];
                $names  = [];
                try {
                    $list = self::db()->setQuery('SELECT id, name, title FROM #__tz_portfolio_fields WHERE published = 1 ORDER BY id')->loadObjectList() ?: [];
                } catch (\Throwable $e) {
                    $list = [];
                }
                foreach ($list as $field) {
                    $name = trim((string) $field->name);
                    if (strpos($name, 'sy_') !== 0) {
                        $name = $titles[mb_strtolower(trim((string) $field->title))] ?? ($name ?: 'field-' . $field->id);
                    }
                    $names[(int) $field->id] = $name;
                }
                $known = array_unique(array_values($titles));
                foreach (preg_split('/\R/', (string) self::options()->get('fields', '')) as $line) {
                    if (preg_match('/^\s*(\w+)\s*[=:]\s*(\d+)\s*$/', $line, $m) && in_array($name = 'sy_' . strtolower($m[1]), $known, true) && isset($names[(int) $m[2]])) {
                        $names[(int) $m[2]] = $name;
                    }
                }
            }

            return $names;
        }

        /** Ids of the extra fields the style knows and shows in its own way */
        public static function ownFields(): array
        {
            return array_keys(array_filter(self::fieldNames(), static fn ($name) => strpos($name, 'sy_') === 0));
        }

        /** What an article is, told by the field only this kind has: programme, subject or an empty text */
        public static function kind(array $fields): string
        {
            foreach (self::KINDS as $kind => $name) {
                if (trim((string) ($fields[$name] ?? '')) !== '') {
                    return $kind;
                }
            }

            return '';
        }

        protected static function prepare(object $row): void
        {
            foreach (self::FIELDS[$row->kind] ?? [] as $name) {
                $row->$name = trim((string) ($row->fields['sy_' . $name] ?? ''));
            }
            if ($row->kind === 'programme') {
                $row->fee      = (float) preg_replace('/[^0-9.]/', '', str_replace(',', '', $row->fee));
                $row->graduate = in_array(mb_strtolower($row->level), ['graduate', 'postgraduate', 'master'], true);
                $row->color    = self::color($row->faculty);
            } elseif ($row->kind === 'subject') {
                $row->block = mb_strtoupper($row->block);
                $row->color = self::color($row->quarter);
            }
        }

        /** The line below the name of a programme or a subject */
        public static function line(object $row): string
        {
            return match ($row->kind) {
                'programme' => implode(', ', array_filter([$row->degree, $row->years], 'strlen')),
                'subject'   => Text::sprintf('TPL_SYLLABUS_LINE_SUBJECT', $row->block, (int) $row->hours),
                default     => '',
            };
        }

        /** The curriculum as [[name of the year, [module, ...]], ...]. One year per line: Year 1 | Module; Module; Module */
        public static function plan(object $row): array
        {
            $years = [];
            foreach (preg_split('/\R/', (string) ($row->plan ?? '')) as $line) {
                $cells = array_map('trim', explode('|', $line, 2));
                if (($cells[1] ?? '') !== '') {
                    $years[] = [$cells[0], array_values(array_filter(array_map('trim', explode(';', $cells[1])), 'strlen'))];
                }
            }

            return $years;
        }

        /** A price with the currency sign of the options */
        public static function money(float $value): string
        {
            return ($value > 0 ? self::options()->get('sign', '€') . number_format($value, fmod($value, 1) > 0 ? 2 : 0, '.', ',') : Text::_('TPL_SYLLABUS_FREE'));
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

        /** schema.org data of a programme or a subject */
        public static function schema(object $row): array
        {
            $base   = rtrim(Uri::root(), '/');
            $path   = Uri::root(true);
            $abs    = static fn ($u) => preg_match('#^https?://#', $u) ? $u : substr($base, 0, strlen($base) - strlen($path)) . $u;
            $school = ['@type' => 'EducationalOrganization', 'name' => Factory::getApplication()->get('sitename')];
            $data   = ['@context' => 'https://schema.org', '@type' => $row->kind === 'programme' ? 'EducationalOccupationalProgram' : 'Course', 'name' => $row->title, 'description' => $row->intro, 'url' => $abs($row->link), 'provider' => $school];
            if ($row->image) {
                $data['image'] = $abs(self::url($row->image));
            }
            if ($row->kind === 'programme') {
                $data['educationalCredentialAwarded'] = $row->degree;
                $data['programPrerequisites']         = $row->entry;
                if ($row->fee) {
                    $data['offers'] = ['@type' => 'Offer', 'category' => 'Tuition', 'price' => $row->fee, 'priceCurrency' => (string) self::options()->get('currency', 'GBP')];
                }
                if ($row->until !== '' && ($t = strtotime($row->until))) {
                    $data['applicationDeadline'] = gmdate('Y-m-d', $t);
                }
            }

            return array_filter($data);
        }
    }
}
