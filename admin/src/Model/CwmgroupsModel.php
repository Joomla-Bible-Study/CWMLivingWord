<?php

/**
 * Based on LivingWord by Mike Leeper (MLWebTechnologies), Copyright (C) 2008-2014.
 *
 * @package    Livingword.Admin
 * @copyright  (C) 2026 CWM Team All rights reserved
 * @license    GNU General Public License version 3 or later; see LICENSE.txt
 * @link       https://www.christianwebministries.org
 */

namespace CWM\Component\Livingword\Administrator\Model;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;

// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\QueryInterface;

/**
 * Groups list model
 *
 * @since  5.7.0
 */
class CwmgroupsModel extends ListModel
{
    /**
     * @param   array  $config  An optional associative array of configuration settings.
     *
     * @throws \Exception
     * @since 5.7.0
     */
    public function __construct($config = [])
    {
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = [
                'id', 'a.id',
                'name', 'a.name',
                'plan_id', 'a.plan_id',
                'published', 'a.published',
                'ordering', 'a.ordering',
            ];
        }

        parent::__construct($config);
    }

    /**
     * @param   string  $ordering   An optional ordering field.
     * @param   string  $direction  An optional direction (asc|desc).
     *
     * @return  void
     *
     * @since   5.7.0
     */
    protected function populateState($ordering = 'a.ordering', $direction = 'ASC'): void
    {
        $search = $this->getUserStateFromRequest($this->context . '.filter.search', 'filter_search', '');
        $this->setState('filter.search', $search);

        $published = $this->getUserStateFromRequest($this->context . '.filter.published', 'filter_published', '');
        $this->setState('filter.published', $published);

        parent::populateState($ordering, $direction);
    }

    /**
     * @param   string  $id  A prefix for the store id
     *
     * @return  string
     *
     * @since   5.7.0
     */
    protected function getStoreId($id = ''): string
    {
        $id .= ':' . $this->getState('filter.search');
        $id .= ':' . $this->getState('filter.published');

        return parent::getStoreId($id);
    }

    /**
     * @return  QueryInterface
     *
     * @since   5.7.0
     */
    protected function getListQuery(): QueryInterface
    {
        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true);

        $query->select(
            $this->getState(
                'list.select',
                implode(', ', $db->quoteName([
                    'a.id', 'a.name', 'a.description', 'a.plan_id', 'a.start_date',
                    'a.published', 'a.checked_out', 'a.checked_out_time', 'a.ordering',
                ]))
            )
        );
        $query->from($db->quoteName('#__livingword_groups', 'a'));

        // Join plan title
        $query->select($db->quoteName('p.title', 'plan_title'))
            ->join('LEFT', $db->quoteName('#__livingword_plans', 'p') . ' ON ' . $db->quoteName('p.id') . ' = ' . $db->quoteName('a.plan_id'));

        // Subselect member count
        $memberCountQuery = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__livingword_group_members', 'gm'))
            ->where($db->quoteName('gm.group_id') . ' = ' . $db->quoteName('a.id'));
        $query->select('(' . $memberCountQuery . ') AS ' . $db->quoteName('member_count'));

        // Join editor
        $query->select($db->quoteName('uc.name', 'editor'))
            ->join('LEFT', $db->quoteName('#__users', 'uc') . ' ON ' . $db->quoteName('uc.id') . ' = ' . $db->quoteName('a.checked_out'));

        // Filter by search
        $search = $this->getState('filter.search');

        if (!empty($search)) {
            if (stripos($search, 'id:') === 0) {
                $query->where($db->quoteName('a.id') . ' = ' . (int) substr($search, 3));
            } else {
                $search = $db->quote('%' . $db->escape($search, true) . '%');
                $query->where('(' . $db->quoteName('a.name') . ' LIKE ' . $search
                    . ' OR ' . $db->quoteName('a.description') . ' LIKE ' . $search . ')');
            }
        }

        // Filter by published state
        $published = $this->getState('filter.published');

        if (is_numeric($published)) {
            $query->where($db->quoteName('a.published') . ' = ' . (int) $published);
        } elseif ($published === '') {
            $query->where($db->quoteName('a.published') . ' IN (0, 1)');
        }

        $orderCol  = $this->state->get('list.ordering', 'a.ordering');
        $orderDirn = $this->state->get('list.direction', 'asc');
        $query->order($db->escape($orderCol) . ' ' . $db->escape($orderDirn));

        return $query;
    }
}
