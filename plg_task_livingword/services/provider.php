<?php

/**
 * Based on LivingWord by Mike Leeper (MLWebTechnologies), Copyright (C) 2008-2014.
 *
 * @package    Livingword.Plugin.Task
 * @copyright  (C) 2026 CWM Team All rights reserved
 * @license    GNU General Public License version 3 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use CWM\Plugin\Task\Livingword\Extension\Livingword;
use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Joomla\Event\DispatcherInterface;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        // CWM LivingWord needs PHP 8.3. Below it, register nothing: Joomla then boots a do-nothing plugin in this one's place,
        // so none of CWM LivingWord's code loads and the site keeps working. Keep 8.3-only
        // syntax out of this file, or the guard itself cannot run.
        if (PHP_VERSION_ID < 80300) {
            return;
        }

        $container->set(
            PluginInterface::class,
            function (Container $container) {
                $plugin = new Livingword(
                    $container->get(DispatcherInterface::class),
                    (array) PluginHelper::getPlugin('task', 'livingword')
                );

                $plugin->setApplication(Factory::getApplication());
                $plugin->setDatabase($container->get(DatabaseInterface::class));

                return $plugin;
            }
        );
    }
};
