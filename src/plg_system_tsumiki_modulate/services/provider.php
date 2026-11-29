<?php
/**
 * Tsumiki. Extensions for Joomla!
 *
 * @copyright  Copyright (C) 2026 Tsumiki. labs
 * @license    GNU General Public License version 2 or later
 **/

defined('_JEXEC') or die;

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Tsumiki\Plugin\System\Modulate\Extension\Modulate;

return new class () implements ServiceProviderInterface {
    public function register(Container $container)
    {
        $container->set(
            PluginInterface::class,
            $container->lazy(Modulate::class, function (Container $container) {
                $plugin = new Modulate(
                    (array)PluginHelper::getPlugin('system', 'tsumiki_modulate'),
                );
                $plugin->setApplication(Factory::getApplication());

                return $plugin;
            })
        );
    }
};
