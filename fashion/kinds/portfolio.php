<?php
/**
 * Fashion, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\Utilities\ArrayHelper;

/** @var object[] $cards  The articles of this list that the template knows, id => article */
TplFashionKinds::script('fashion');
$p    = $this->params;
$grid = ['js-tp-portfolio', 'tp-grid', 'tp-portfolio__grid', 'fa-list', 'is-' . reset($cards)->kind];
foreach (['xs' => 1, 's' => 2, 'm' => 3, 'l' => 'inherit', 'xl' => 'inherit'] as $size => $default) {
    $columns = (int) $p->get('column_' . $size, $default);
    if ($columns >= 1 && $columns <= 6) {
        $grid[] = 'tp-cols-' . $columns . ($size !== 'xs' ? '@' . $size : '');
    }
}
if (in_array($p->get('column_gap', 'default'), ['small', 'medium', 'large', 'collapse'], true)) {
    $grid[] = 'tp-gap-' . $p->get('column_gap');
}
$items = (array) $this->items;
?>
<div class="<?php echo implode(' ', $grid); ?>">
    <?php foreach ($items as $item) :
        $this->item = $item;
        $row        = $cards[(int) $item->id] ?? null;
        $cats       = trim($item->catid . ' ' . implode(' ', !empty($item->second_categories) ? ArrayHelper::getColumn($item->second_categories, 'id') : []));
        $tags       = !empty($item->tags) ? implode(' ', ArrayHelper::getColumn($item->tags, 'id')) : '';
        ?>
    <div class="fa-list__item" data-filter-category="<?php echo $cats; ?>" data-name="<?php echo $this->escape($item->title); ?>" data-date="<?php echo strtotime($item->created); ?>" data-hits="<?php echo (int) $item->hits; ?>"<?php echo $tags !== '' ? ' data-filter-tag="' . $tags . '"' : ''; ?> data-tp-id="<?php echo (int) $item->id; ?>">
        <?php if ($row) : ?>
            <?php echo TplFashionKinds::part('card', ['item' => $row, 'heading' => 'h2']); ?>
        <?php else : ?>
            <h2><a href="<?php echo $item->link; ?>"><?php echo $this->escape($item->title); ?></a></h2>
        <?php endif; ?>
        <?php if ($item->params->get('access-edit')) : ?><div class="tp-card__edit"><?php echo HTMLHelper::_('tpicon.edit', $item, $item->params); ?></div><?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>
