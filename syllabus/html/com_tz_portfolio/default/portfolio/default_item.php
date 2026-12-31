<?php
/**
 * Syllabus, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\Utilities\ArrayHelper;

require_once JPATH_SITE . '/components/com_tz_portfolio/styles/syllabus/helper.php';
TpSyllabus::load();

$cards = [];
foreach (TpSyllabus::articles(['ids' => array_map(static fn ($i) => (int) $i->id, (array) $this->items) ?: [0]]) as $row) {
    if ($row->kind !== '') {
        $cards[$row->id] = $row;
    }
}
// Anything that is not a programme or a subject keeps the cards of TZ Portfolio
if (!$cards) {
    include JPATH_SITE . '/components/com_tz_portfolio/tmpl/portfolio/default_item.php';

    return;
}
$p     = $this->params;
$items = (array) $this->items;
$first = reset($cards);
$wide  = max(array_map(static fn ($s) => (int) $p->get('column_' . $s, 0), ['xs', 's', 'm', 'l', 'xl']));
$ajax  = Factory::getApplication()->getInput()->getCmd('format', 'html') !== 'html' || strtolower((string) Factory::getApplication()->getInput()->server->getString('HTTP_X_REQUESTED_WITH', '')) === 'xmlhttprequest';
// One column: programmes become an index, sorted by faculty
if ($first->kind === 'programme' && $wide <= 1 && count($cards) === count($items)) {
    echo TpSyllabus::part('index', ['rows' => array_map(static fn ($item) => $cards[(int) $item->id], $items), 'heading' => 'h2', 'search' => !$ajax && count($items) > 7]);

    return;
}
$grid = ['js-tp-portfolio', 'tp-grid', 'tp-portfolio__grid', 'sy-list', 'is-' . $first->kind];
foreach (['xs' => 1, 's' => 2, 'm' => 3, 'l' => 'inherit', 'xl' => 'inherit'] as $size => $default) {
    $columns = (int) $p->get('column_' . $size, $default);
    if ($columns >= 1 && $columns <= 6) {
        $grid[] = 'tp-cols-' . $columns . ($size !== 'xs' ? '@' . $size : '');
    }
}
if (in_array($p->get('column_gap', 'default'), ['small', 'medium', 'large', 'collapse'], true)) {
    $grid[] = 'tp-gap-' . $p->get('column_gap');
}
if ($first->kind === 'subject' && !$ajax) {
    echo TpSyllabus::part('week', ['rows' => $cards]);
}
?>
<div class="<?php echo implode(' ', $grid); ?>">
    <?php foreach ($items as $item) :
        $this->item = $item;
        $row        = $cards[(int) $item->id] ?? null;
        $cats       = trim($item->catid . ' ' . implode(' ', !empty($item->second_categories) ? ArrayHelper::getColumn($item->second_categories, 'id') : []));
        $tags       = !empty($item->tags) ? implode(' ', ArrayHelper::getColumn($item->tags, 'id')) : '';
        ?>
    <div class="sy-list__item" data-filter-category="<?php echo $cats; ?>" data-name="<?php echo $this->escape($item->title); ?>" data-date="<?php echo strtotime($item->created); ?>" data-hits="<?php echo (int) $item->hits; ?>"<?php echo $tags !== '' ? ' data-filter-tag="' . $tags . '"' : ''; ?> data-tp-id="<?php echo (int) $item->id; ?>">
        <?php if ($row) : ?>
            <?php echo TpSyllabus::part('card', ['row' => $row, 'heading' => 'h2']); ?>
        <?php else : ?>
            <h2><a href="<?php echo $item->link; ?>"><?php echo $this->escape($item->title); ?></a></h2>
        <?php endif; ?>
        <?php if ($item->params->get('access-edit')) : ?><div class="tp-card__edit"><?php echo HTMLHelper::_('tpicon.edit', $item, $item->params); ?></div><?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>
