<?php
/**
 * Eventory, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\Utilities\ArrayHelper;

/** @var object[] $cards  The articles of this list that the template knows, id => article */
TplEventoryKinds::script('eventory');
$p    = $this->params;
$grid = ['js-tp-portfolio', 'tp-grid', 'tp-portfolio__grid', 'ev-events'];
foreach (['xs' => 1, 's' => 2, 'm' => 3, 'l' => 'inherit', 'xl' => 'inherit'] as $size => $default) {
    $columns = (int) $p->get('column_' . $size, $default);
    if ($columns >= 1 && $columns <= 6) {
        $grid[] = 'tp-cols-' . $columns . ($size !== 'xs' ? '@' . $size : '');
    }
}
if (in_array($p->get('column_gap', 'default'), ['small', 'medium', 'large', 'collapse'], true)) {
    $grid[] = 'tp-gap-' . $p->get('column_gap');
}
// The next event comes first, whatever the order of the articles is, unless the menu item asks for a title order
$items = (array) $this->items;
if (!in_array($p->get('orderby_sec'), ['alpha', 'ralpha', 'hits', 'rhits', 'random'], true)) {
    usort($items, static fn ($a, $b) => [$cards[$a->id]->past ?? true, $cards[$a->id]->from ?? 0] <=> [$cards[$b->id]->past ?? true, $cards[$b->id]->from ?? 0]);
}
?>
<div class="<?php echo implode(' ', $grid); ?>"<?php echo $p->get('enable_masonry', 1) ? ' data-tp-masonry="' . ($p->get('masonry_layout', 'pack') === 'next' ? 'next' : 'pack') . '"' : ''; ?>>
    <?php foreach ($items as $item) :
        $this->item = $item;
        $row        = $cards[(int) $item->id] ?? null;
        $cats       = trim($item->catid . ' ' . implode(' ', !empty($item->second_categories) ? ArrayHelper::getColumn($item->second_categories, 'id') : []));
        $tags       = !empty($item->tags) ? implode(' ', ArrayHelper::getColumn($item->tags, 'id')) : '';
        ?>
    <div data-filter-category="<?php echo $cats; ?>" data-name="<?php echo $this->escape($item->title); ?>" data-date="<?php echo $row->from ?? strtotime($item->created); ?>" data-hits="<?php echo (int) $item->hits; ?>"<?php echo $tags !== '' ? ' data-filter-tag="' . $tags . '"' : ''; ?> data-tp-id="<?php echo (int) $item->id; ?>">
        <?php if ($row) : ?>
            <?php echo TplEventoryKinds::part('event', ['item' => $row, 'heading' => 'h2']); ?>
        <?php else : ?>
            <h2><a href="<?php echo $item->link; ?>"><?php echo $this->escape($item->title); ?></a></h2>
        <?php endif; ?>
        <?php if ($item->params->get('access-edit')) : ?><div class="tp-card__edit"><?php echo HTMLHelper::_('tpicon.edit', $item, $item->params); ?></div><?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>
