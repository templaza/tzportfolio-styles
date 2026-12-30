<?php
/**
 * Musika, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined("_JEXEC") or die;

use Joomla\CMS\Language\Text;

/** @var object $row  The article */
$e = static fn ($v) => TplMusikaKinds::esc($v);
?>
<?php if (!empty($this->listTags)) : ?>
<ul class="tb-tags" aria-label="<?php echo $e(Text::_('TPL_MUSIKA_TAGS')); ?>"><?php foreach ($this->listTags as $tag) : ?><li><a href="<?php echo $tag->link; ?>"><?php echo $e($tag->title); ?></a></li><?php endforeach; ?></ul>
<?php endif; ?>
