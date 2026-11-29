<?php
/**
 * Tsumiki. Extensions for Joomla!
 *
 * @copyright  Copyright (C) 2026 Tsumiki. labs
 * @license    GNU General Public License version 2 or later
 **/

\defined('_JEXEC') or die;

use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;

$classes[] = ($allowOrdering) ? 'allow-ordering' : 'disallow-ordering';
$classes[] = ' state-' . ($state ? 'visible' : 'disable');

// Render module in editing mode
?>
<div class="<?php echo implode(' ', $classes) ?>" data-tsumiki-modulate="<?php echo $module->id ?>">
    <?php echo $module->content; ?>
    <?php if ($allowOrdering) { ?>
        <div class="tsumiki-modulate-handle move-prepend"><i class="handler icon-arrows-alt"></i></div>
    <?php } ?>
    <?php if ($allowState) { ?>
        <div class="tsumiki-modulate-state move-prepend">
            <div class="controls"><?php
                echo LayoutHelper::render('joomla.form.field.radio.switcher', [
                    'id' => $module->id,
                    'name' => $module->id,
                    'value' => $state,
                    'class' => '',
                    'onchange' => '',
                    'readonly' => '',
                    'dataAttribute' => '',
                    'disabled' => '',
                    'options' => [
                        HTMLHelper::_('select.option', '0', ''),
                        HTMLHelper::_('select.option', '1', ''),
                    ]
                ]);
                ?></div>
        </div>
    <?php } ?>
</div>
