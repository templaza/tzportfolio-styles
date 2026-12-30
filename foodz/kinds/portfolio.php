<?php
/**
 * Foodz, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\Utilities\ArrayHelper;

/** @var object[] $cards  The articles of this list that the template knows, id => article */
TplFoodzKinds::script('foodz');
$p    = $this->params;
$kind = reset($cards)->kind;
$food = in_array($kind, ['dish', 'street'], true);
$grid = ['js-tp-portfolio', 'tp-grid', 'tp-portfolio__grid', 'fz-list', 'is-' . $kind];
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
if ($food && !defined('FOODZ_CANNOT')) {
    define('FOODZ_CANNOT', 1);
    echo TplFoodzKinds::widget('allergens', ['used' => array_unique(array_merge(...array_values(array_map(static fn ($c) => $c->allergens, $cards))))]);
}
// A menu is read course by course: every group gets its heading
$groups = [];
foreach ($items as $item) {
    $row = $cards[(int) $item->id] ?? null;
    $groups[$food && $row ? $row->category : ''][] = $item;
}
foreach ($groups as $title => $list) : ?>
<?php $named = $title !== '' && count($groups) > 1; if ($named) : ?><section class="fz-group"><h2 class="fz-course"><?php echo $this->escape($title); ?></h2><?php endif; ?>
<div class="<?php echo implode(' ', $grid); ?>">
    <?php foreach ($list as $item) :
        $this->item = $item;
        $row        = $cards[(int) $item->id] ?? null;
        $cats       = trim($item->catid . ' ' . implode(' ', !empty($item->second_categories) ? ArrayHelper::getColumn($item->second_categories, 'id') : []));
        $tags       = !empty($item->tags) ? implode(' ', ArrayHelper::getColumn($item->tags, 'id')) : '';
        ?>
    <div class="fz-list__item" data-filter-category="<?php echo $cats; ?>" data-name="<?php echo $this->escape($item->title); ?>" data-date="<?php echo $row->from ?? strtotime($item->created); ?>" data-hits="<?php echo (int) $item->hits; ?>"<?php echo $tags !== '' ? ' data-filter-tag="' . $tags . '"' : ''; ?> data-tp-id="<?php echo (int) $item->id; ?>">
        <?php if ($row) : ?>
            <?php echo TplFoodzKinds::part('card', ['item' => $row, 'heading' => count($groups) > 1 ? 'h3' : 'h2']); ?>
        <?php else : ?>
            <h2><a href="<?php echo $item->link; ?>"><?php echo $this->escape($item->title); ?></a></h2>
        <?php endif; ?>
        <?php if ($item->params->get('access-edit')) : ?><div class="tp-card__edit"><?php echo HTMLHelper::_('tpicon.edit', $item, $item->params); ?></div><?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>
<?php echo $named ? '</section>' : ''; endforeach; ?>
