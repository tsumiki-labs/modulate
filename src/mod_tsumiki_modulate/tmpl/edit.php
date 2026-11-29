<?php
/**
 * Tsumiki. Extensions for Joomla!
 *
 * @copyright  Copyright (C) 2026 Tsumiki. labs
 * @license    GNU General Public License version 2 or later
 **/

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

$uri = clone Uri::getInstance();
$uri->delVar('tsumiki_modulate_layout');
$uri->setVar('tsumiki_modulate_layout', $module->id);
$editUrl = htmlspecialchars(Route::_($uri->toString()), ENT_QUOTES, 'UTF-8');
?>
<div class="tsumiki-modulate-buttons disallow-ordering <?php echo $classSfx; ?>">
    <div class="edit-button">
        <a href="<?php echo $editUrl; ?>" class="tsumiki-modulate-edit btn btn-primary" title="<?php echo Text::_('MOD_TSUMIKI_MODULATE_EDIT_TOOLTIP') ?>"><i class="icon-cog"></i></a>
    </div>
</div>
