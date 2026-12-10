<?php

/**
 * Based on LivingWord by Mike Leeper (MLWebTechnologies), Copyright (C) 2008-2014.
 *
 * @package    Livingword.Admin
 * @copyright  (C) 2026 CWM Team All rights reserved
 * @license    GNU General Public License version 3 or later; see LICENSE.txt
 * @link       https://www.christianwebministries.org
 */

namespace CWM\Component\Livingword\Administrator\Import;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Application\ApplicationHelper;
use Joomla\Component\Categories\Administrator\Table\CategoryTable;
use Joomla\Database\DatabaseInterface;

/**
 * Finds or creates the link category for a 3.x link category's title.
 *
 * 3.x kept a link's category as free text. A category with the same title in
 * any case, or the same alias, is reused, so importing again creates none.
 * New ones are published at the top level, as 5.5.0's link category
 * migration created them.
 *
 * @since  __DEPLOY_VERSION__
 */
final class LinkCategoryResolver
{
    /**
     * The category extension links use.
     *
     * @var    string
     * @since  __DEPLOY_VERSION__
     */
    private const string EXTENSION = 'com_livingword.link';

    /**
     * Ids already resolved, by lowercase title.
     *
     * @var    array<string, int>
     * @since  __DEPLOY_VERSION__
     */
    private array $ids = [];

    /**
     * Constructor.
     *
     * @param   DatabaseInterface  $db  The site's database
     *
     * @since   __DEPLOY_VERSION__
     */
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * The category id for a title, creating the category if there's none.
     *
     * @param   string  $title  The 3.x category, as typed
     *
     * @return  int  The category id, or 0 for an empty title
     *
     * @throws  \RuntimeException  When the category can't be created
     *
     * @since   __DEPLOY_VERSION__
     */
    public function __invoke(string $title): int
    {
        $title = trim($title);

        if ($title === '') {
            return 0;
        }

        return $this->ids[mb_strtolower($title)] ??= $this->find($title) ?: $this->create($title);
    }

    /**
     * The id of a link category with this title in any case, or its alias.
     *
     * @param   string  $title  The title
     *
     * @return  int  The id, or 0 when there's none
     *
     * @since   __DEPLOY_VERSION__
     */
    private function find(string $title): int
    {
        $db        = $this->db;
        $extension = self::EXTENSION;
        $lower     = mb_strtolower($title);
        $alias     = ApplicationHelper::stringURLSafe($title);

        $query = $db->createQuery()
            ->select($db->quoteName('id'))
            ->from($db->quoteName('#__categories'))
            ->where($db->quoteName('extension') . ' = :extension')
            ->extendWhere('AND', ['LOWER(' . $db->quoteName('title') . ') = :title', $db->quoteName('alias') . ' = :alias'], 'OR')
            ->order($db->quoteName('id'))
            ->bind(':extension', $extension)
            ->bind(':title', $lower)
            ->bind(':alias', $alias);

        return (int) $db->setQuery($query, 0, 1)->loadResult();
    }

    /**
     * Create a published, top-level link category.
     *
     * @param   string  $title  The title
     *
     * @return  int  The new category's id
     *
     * @throws  \RuntimeException  When the category is refused
     *
     * @since   __DEPLOY_VERSION__
     */
    private function create(string $title): int
    {
        $table            = new CategoryTable($this->db);
        $table->extension = self::EXTENSION;
        $table->title     = $title;
        $table->alias     = ApplicationHelper::stringURLSafe($title);
        $table->published = 1;
        $table->access    = 1;
        $table->language  = '*';
        $table->params    = '{}';
        $table->metadata  = '{}';
        $table->setLocation(1, 'last-child');

        if (!$table->check()) {
            throw new \RuntimeException(\sprintf('The link category "%s" could not be created.', $title));
        }

        // The category's check() settles its alias; a top-level path is just that.
        $table->path = $table->alias;

        if (!$table->store()) {
            throw new \RuntimeException(\sprintf('The link category "%s" could not be created.', $title));
        }

        return (int) $table->id;
    }
}
