<?php
/**
 * Tsumiki. Extensions for Joomla!
 *
 * @copyright  Copyright (C) 2026 Tsumiki. labs
 * @license    GNU General Public License version 2 or later
 **/

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

$uri = clone Uri::getInstance();
$uri->delVar('tsumiki_modulate_layout');
$redirectTo = htmlspecialchars(Route::_($uri->toString()), ENT_QUOTES, 'UTF-8');
$menuId = Factory::getApplication()->getMenu()?->getActive()?->id;
Text::script('MOD_TSUMIKI_MODULATE_RESET_CONFIRM');
?>
<div class="tsumiki-modulate-buttons disallow-ordering <?php echo $classSfx; ?>">
    <form action="<?php echo Route::_('index.php'); ?>" method="post" class="save-buttons">
        <?php echo HTMLHelper::_('form.token'); ?>
        <input type="hidden" name="option" value="com_tsumiki_modulate">
        <input type="hidden" name="task" value="layout.save">
        <input type="hidden" name="handler_id" value="<?php echo $module->id ?>">
        <input type="hidden" name="ordering" value="">
        <input type="hidden" name="visible" value="">
        <input type="hidden" name="disable" value="">
        <input type="hidden" name="menu_id" value="<?php echo $menuId; ?>">
        <input type="hidden" name="redirect" value="<?php echo $redirectTo ?>">
        <button type="button" id="tsumiki-modulate-reset" class="btn btn-warning" title="<?php echo Text::_('MOD_TSUMIKI_MODULATE_RESET'); ?>"><i class="icon-undo"></i></button>
        <button type="button" id="tsumiki-modulate-visiblity" class="btn btn-info" title="<?php echo Text::_('MOD_TSUMIKI_MODULATE_EYE_TOOLTIP'); ?>"><i class="icon-eye-slash"></i></button>
        <button type="button" id="tsumiki-modulate-save" class="btn btn-primary" title="<?php echo Text::_('MOD_TSUMIKI_MODULATE_SAVE_TOOLTIP'); ?>"><i class="icon-check"></i></button>
        <a class="btn btn-danger" href="<?php echo $redirectTo ?>" title="<?php echo Text::_('JCANCEL'); ?>"><i class="icon-times"></i></a>
    </form>
</div>


