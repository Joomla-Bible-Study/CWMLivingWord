<?php

/**
 * Based on LivingWord by Mike Leeper (MLWebTechnologies), Copyright (C) 2008-2014.
 *
 * @package    Livingword.Admin
 * @copyright  (C) 2026 CWM Team All rights reserved
 * @license    GNU General Public License version 3 or later; see LICENSE.txt
 * @link       https://www.christianwebministries.org
 */

namespace CWM\Component\Livingword\Administrator\View\Cwmutilities;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;

// phpcs:enable PSR1.Files.SideEffects

use CWM\Component\Livingword\Administrator\Import\LegacyImporter;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\Database\DatabaseInterface;

/**
 * Utilities view (database maintenance)
 *
 * @since  5.0.0
 */
class HtmlView extends BaseHtmlView
{
    /** @var array Available plans for CSV import @since 5.8.0 */
    protected array $plans = [];

    /**
     * The renamed LivingWord 3.x tables there are to import from, with the
     * site's table prefix. The import's card shows only when there are some.
     *
     * @var    list<string>
     * @since  __DEPLOY_VERSION__
     */
    protected array $legacyTables = [];

    /**
     * @param   string  $tpl  Template name.
     *
     * @return  void
     *
     * @throws  \Exception
     * @since   5.0.0
     */
    #[\Override]
    public function display($tpl = null): void
    {
        // Every task on this page needs LivingWord's Configure permission.
        if (!$this->getCurrentUser()->authorise('core.admin', 'com_livingword')) {
            throw new \RuntimeException(Text::_('JLIB_APPLICATION_ERROR_ACCESS_FORBIDDEN'), 403);
        }

        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select($db->quoteName(['id', 'title']))
            ->from($db->quoteName('#__livingword_plans'))
            ->where($db->quoteName('published') . ' = 1')
            ->order($db->quoteName('ordering') . ' ASC');
        $db->setQuery($query);
        $this->plans = $db->loadObjectList() ?: [];

        try {
            $this->legacyTables = array_map([$db, 'replacePrefix'], LegacyImporter::sourceTables($db));
        } catch (\Throwable) {
            // A schema that can't be read hides the import, not the page.
            $this->legacyTables = [];
        }

        $this->addToolbar();

        parent::display($tpl);
    }

    /**
     * @return void
     *
     * @since 5.0.0
     */
    protected function addToolbar(): void
    {
        Factory::getApplication()->getInput()->set('hidemainmenu', true);

        ToolbarHelper::title(Text::_('COM_LIVINGWORD_UTILITIES'), 'wrench');
        ToolbarHelper::back('JTOOLBAR_BACK', 'index.php?option=com_livingword');
    }
}
