<?php

/**
 * Based on LivingWord by Mike Leeper (MLWebTechnologies), Copyright (C) 2008-2014.
 *
 * @package    Livingword.Admin
 * @copyright  (C) 2026 CWM Team All rights reserved
 * @license    GNU General Public License version 3 or later; see LICENSE.txt
 * @link       https://www.christianwebministries.org
 */

namespace CWM\Component\Livingword\Administrator\Extension;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;

// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Categories\CategoryServiceInterface;
use Joomla\CMS\Categories\CategoryServiceTrait;
use Joomla\CMS\Component\Router\RouterServiceInterface;
use Joomla\CMS\Component\Router\RouterServiceTrait;
use Joomla\CMS\Extension\BootableExtensionInterface;
use Joomla\CMS\Extension\MVCComponent;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Tag\TagServiceInterface;
use Joomla\CMS\Tag\TagServiceTrait;
use Psr\Container\ContainerInterface;

/**
 * Component class for com_livingword
 *
 * @since  5.0.0
 */
class LivingwordComponent extends MVCComponent implements
    BootableExtensionInterface,
    CategoryServiceInterface,
    RouterServiceInterface,
    TagServiceInterface
{
    use RouterServiceTrait;
    use CategoryServiceTrait, TagServiceTrait {
        CategoryServiceTrait::getTableNameForSection insteadof TagServiceTrait;
        CategoryServiceTrait::getStateColumnForSection insteadof TagServiceTrait;
    }

    /**
     * Minimum PHP version ID required (8.3.0 = 80300).
     *
     * @since 5.0.0
     */
    public const int MIN_PHP_VERSION_ID = 80300;

    /**
     * Minimum PHP version as a display string for error messages.
     *
     * @since 5.0.0
     */
    public const string MIN_PHP_VERSION = '8.3.0';

    /**
     * Minimum Joomla version required.
     *
     * @since 5.0.0
     */
    public const string MIN_JOOMLA_VERSION = '5.0.0';

    /**
     * Returns the table name for the count items function of the category service.
     *
     * @param   string|null  $section  The section
     *
     * @return  string
     *
     * @since   5.4.0
     */
    protected function getTableNameForSection(?string $section = null): string
    {
        return match ($section) {
            'tool'  => 'livingword_tools',
            'link'  => 'livingword_links',
            'plan'  => 'livingword_plans',
            'group' => 'livingword_groups',
            default => '',
        };
    }

    /**
     * Returns the state column for the count items function of the category service.
     *
     * @param   string|null  $section  The section
     *
     * @return  string
     *
     * @since   5.4.0
     */
    protected function getStateColumnForSection(?string $section = null): string
    {
        return 'published';
    }

    /**
     * Booting the extension.
     *
     * @param   ContainerInterface  $container  The container
     *
     * @return  void
     *
     * @since   5.0.0
     */
    public function boot(ContainerInterface $container): void
    {
        if (PHP_VERSION_ID < self::MIN_PHP_VERSION_ID) {
            Factory::getApplication()->enqueueMessage(
                Text::sprintf(
                    'COM_LIVINGWORD_ERROR_PHP_VERSION',
                    self::MIN_PHP_VERSION,
                    PHP_VERSION
                ),
                'error'
            );
        }

        if (version_compare(JVERSION, self::MIN_JOOMLA_VERSION, '<')) {
            Factory::getApplication()->enqueueMessage(
                Text::sprintf(
                    'COM_LIVINGWORD_ERROR_JOOMLA_VERSION',
                    self::MIN_JOOMLA_VERSION,
                    JVERSION
                ),
                'error'
            );
        }

        if (
            class_exists('CWM\\Library\\Scripture\\LibraryVersion')
            && !\CWM\Library\Scripture\LibraryVersion::isInstalled()
        ) {
            Factory::getApplication()->enqueueMessage(
                Text::_('COM_LIVINGWORD_ERROR_SCRIPTURE_LIBRARY'),
                'warning'
            );
        }
    }
}
