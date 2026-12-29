<?php

/**
 * @package    Cwmreadingplans.Module
 * @copyright  (C) 2026 CWM Team All rights reserved
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CWM\Module\Cwmreadingplans\Site\Dispatcher;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;

// phpcs:enable PSR1.Files.SideEffects

use CWM\Module\Cwmreadingplans\Site\Helper\CwmreadingplansHelper;
use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Helper\HelperFactoryAwareInterface;
use Joomla\CMS\Helper\HelperFactoryAwareTrait;

/**
 * Dispatcher for mod_cwmreadingplans
 *
 * @since  5.0.0
 */
class Dispatcher extends AbstractModuleDispatcher implements HelperFactoryAwareInterface
{
    use HelperFactoryAwareTrait;

    /**
     * @return  array
     *
     * @since   5.0.0
     */
    #[\Override]
    protected function getLayoutData(): array
    {
        $data = parent::getLayoutData();

        /** @var CwmreadingplansHelper $helper */
        $helper = $this->getHelperFactory()->getHelper('CwmreadingplansHelper');

        $data['reading'] = $helper->getTodayReading($data['params']);

        return $data;
    }

    /**
     * The layout renders the component's day-counter and empty-state strings, and the
     * module's own .ini does not carry them. On a page that is not a com_cwmreadingplans
     * page nothing else loads them, so the reader sees the raw COM_CWMREADINGPLANS_* keys.
     *
     * @return  void
     *
     * @since   5.7.0
     */
    #[\Override]
    protected function loadLanguage(): void
    {
        parent::loadLanguage();

        $this->app->getLanguage()->load('com_cwmreadingplans', JPATH_SITE);
    }
}
