<?php

/**
 * @package    Cwmreadingplans.Site
 * @copyright  (C) 2026 CWM Team All rights reserved
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 * @link       https://www.christianwebministries.org
 */

namespace CWM\Component\Cwmreadingplans\Site\Helper;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;

// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/**
 * Frontend menu and UI helper.
 *
 * @since  5.0.0
 */
class CwmmenuHelper
{
    /**
     * Build the frontend navigation menu HTML.
     *
     * @param   ?int  $activeItemId  Active menu item ID
     *
     * @return  string  HTML markup for the menu
     *
     * @throws \Exception
     * @since   5.0.0
     */
    public static function buildMenu(?int $activeItemId = null): string
    {
        $params   = ComponentHelper::getParams('com_cwmreadingplans');
        $showMenu = (int) $params->get('config_show_menu', 1);

        if (!$showMenu) {
            return '';
        }

        $user   = Factory::getApplication()->getIdentity();
        $itemId = $activeItemId ?: self::getItemId();

        $links = [];

        if ($user->authorise('cwmreadingplans.home', 'com_cwmreadingplans')) {
            $links[] = [
                'url'  => Route::_('index.php?option=com_cwmreadingplans&view=cwmhome&Itemid=' . $itemId),
                'text' => Text::_('COM_CWMREADINGPLANS_HOME'),
                'view' => 'cwmhome',
            ];
        }

        if ($user->authorise('cwmreadingplans.links', 'com_cwmreadingplans')) {
            $links[] = [
                'url'  => Route::_('index.php?option=com_cwmreadingplans&view=cwmresources&Itemid=' . $itemId),
                'text' => Text::_('COM_CWMREADINGPLANS_RESOURCES'),
                'view' => 'cwmresources',
            ];
        }

        if ($user->authorise('cwmreadingplans.settings', 'com_cwmreadingplans')) {
            $links[] = [
                'url'  => Route::_('index.php?option=com_cwmreadingplans&view=cwmsettings&Itemid=' . $itemId),
                'text' => Text::_('COM_CWMREADINGPLANS_SETTINGS'),
                'view' => 'cwmsettings',
            ];
        }

        if ($user->authorise('cwmreadingplans.tools', 'com_cwmreadingplans')) {
            $links[] = [
                'url'  => Route::_('index.php?option=com_cwmreadingplans&view=cwmtools&Itemid=' . $itemId),
                'text' => Text::_('COM_CWMREADINGPLANS_TOOLS'),
                'view' => 'cwmtools',
            ];
        }

        if ($user->id) {
            $links[] = [
                'url'  => Route::_('index.php?option=com_cwmreadingplans&view=cwmgroups&Itemid=' . $itemId),
                'text' => Text::_('COM_CWMREADINGPLANS_GROUPS'),
                'view' => 'cwmgroups',
            ];
        }

        if (empty($links)) {
            return '';
        }

        $currentView = Factory::getApplication()->getInput()->getCmd('view', 'cwmhome');

        $html = '<nav class="cwmreadingplans-menu"><ul class="nav nav-pills">';

        foreach ($links as $link) {
            $isActive = ($link['view'] === $currentView)
                || ($link['view'] === 'cwmgroups' && $currentView === 'cwmgroupdetail');
            $active = $isActive ? ' active' : '';
            $html .= '<li class="nav-item">';
            $html .= '<a class="nav-link' . $active . '" href="' . $link['url'] . '">' . $link['text'] . '</a>';
            $html .= '</li>';
        }

        $html .= '</ul></nav>';

        return $html;
    }

    /**
     * Get the active menu Itemid for this component.
     *
     * @return  int
     *
     * @throws \Exception
     * @since   5.0.0
     */
    public static function getItemId(): int
    {
        $app  = Factory::getApplication();
        $menu = $app->getMenu();
        $item = $menu->getActive();

        if ($item && $item->component === 'com_cwmreadingplans') {
            return (int) $item->id;
        }

        // Find any menu item for com_cwmreadingplans
        $items = $menu->getItems('component', 'com_cwmreadingplans');

        if (!empty($items)) {
            return (int) $items[0]->id;
        }

        return (int) ($app->getInput()->getInt('Itemid', 0));
    }
}
