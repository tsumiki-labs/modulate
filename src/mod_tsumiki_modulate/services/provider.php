<?php
/**
 * Tsumiki. Extensions for Joomla!
 *
 * @copyright  Copyright (C) 2026 Tsumiki. labs
 * @license    GNU General Public License version 2 or later
 **/

\defined('_JEXEC') or die;

use Joomla\CMS\Extension\Service\Provider\Module;
use Joomla\CMS\Extension\Service\Provider\ModuleDispatcherFactory;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->registerServiceProvider(new ModuleDispatcherFactory('\\Tsumiki\\Module\\Modulate'));

        $container->registerServiceProvider(new Module());
    }
};
