<?php
/**
 * Tsumiki. Extensions for Joomla!
 *
 * @copyright  Copyright (C) 2026 Tsumiki. labs
 * @license    GNU General Public License version 2 or later
 **/

namespace Tsumiki\Module\Modulate\Site\Dispatcher;

\defined('_JEXEC') or die;

use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\PluginHelper;
use Tsumiki\Component\Modulate\Administrator\Model\LayoutModel;

class Dispatcher extends AbstractModuleDispatcher
{
    /**
     * @inheritDoc
     */
    protected function getLayoutData()
    {
        $data = parent::getLayoutData();
        $params = $data['params'];

        $app = $this->getApplication();
        $input = $app->getInput();
        $app = Factory::getApplication();
        $doc = $app->getDocument();
        $wa = $doc->getWebAssetManager();
        $wa->getRegistry()->addExtensionRegistryFile('mod_tsumiki_modulate');
        $wa->useStyle('mod_tsumiki_modulate');
        $layoutingId = $app->getInput()->get('tsumiki_modulate_layout');
        $showType = $params->get('show_type');
        $classes = [];
        $layout = $params->get('layout');
        if ($layout != LayoutModel::LAYOUT_NONE) {
            $absolute = $params->get('absolute', 1);
            if ($absolute == 1) {
                $classes[] = 'absolute-style';
            }
            if ($absolute == 2) {
                $classes[] = 'absolute-style fixed';
            }
            if ($params->get('has_modules')) {
                $classes[] = 'has-modules';
            }
            if ($showType == LayoutModel::SHOW_ALL || $showType == LayoutModel::SHOW_ONLY_ALL) {
                $classes[] = 'all-edit';
            }
        }
        if ($params->get('moduleclass_sfx', '')) {
            $classes[] = htmlspecialchars($params->get('moduleclass_sfx', ''));
        }
        $data['classSfx'] = implode(' ', $classes);

        switch ($layout) {
            case LayoutModel::LAYOUT_SAVE:
                $wa->usePreset('mod_tsumiki_modulate.layout');
                break;
            case LayoutModel::LAYOUT_EDIT:
            case LayoutModel::LAYOUT_ADD:
                break;
            case LayoutModel::LAYOUT_NONE:
                break;
        }

        return $data;
    }

    /**
     * @inheritDoc
     */
    public function dispatch()
    {
        if ($this->getApplication()->getIdentity()->guest) {
            return;
        }

        if (!PluginHelper::isEnabled('system', 'tsumiki_modulate')) {
            $this->loadLanguage();
            echo Text::_('MOD_TSUMIKI_MODULATE_ENABLE_PLUGIN');
            return;
        }

        return parent::dispatch();
    }
}
