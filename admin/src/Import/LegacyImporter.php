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

use Joomla\Database\DatabaseInterface;

/**
 * Imports plans, links and subscribers from LivingWord 3.x's tables.
 *
 * 3.x's tables share names with this version's, so they are renamed first,
 * each `livingword` becoming `livingword3`; the installer gives the SQL. The
 * import reads the renamed tables and never changes them. It is safe to run
 * again: what is already here is kept, and only what is missing is added.
 *
 * @since  __DEPLOY_VERSION__
 */
final class LegacyImporter
{
    /**
     * The name each 3.x table is renamed to, by its 3.x name.
     *
     * The installer's advice renames them to these, and a test holds the two
     * lists together.
     *
     * @var    array<string, string>
     * @since  __DEPLOY_VERSION__
     */
    public const array SOURCES = [
        '#__livingword_plans'         => '#__livingword3_plans',
        '#__livingword_plans_details' => '#__livingword3_plans_details',
        '#__livingword_links'         => '#__livingword3_links',
        '#__livingword'               => '#__livingword3',
    ];

    /**
     * A column each renamed table has in 3.x and not in this version, so a table
     * of this version's renamed by mistake is never read as 3.x's.
     *
     * @var    array<string, string>
     * @since  __DEPLOY_VERSION__
     */
    private const array MARKERS = [
        '#__livingword3_plans'         => 'newtest',
        '#__livingword3_plans_details' => 'figure',
        '#__livingword3_links'         => 'category',
        '#__livingword3'               => 'bibleplan',
    ];

    /**
     * How many readings one INSERT adds.
     *
     * @var    int
     * @since  __DEPLOY_VERSION__
     */
    private const int BATCH = 100;

    /**
     * Gives the id of the link category with a title, creating it if needed;
     * 0 for an empty title.
     *
     * @var    \Closure(string): int
     * @since  __DEPLOY_VERSION__
     */
    private readonly \Closure $categoryId;

    /**
     * Constructor.
     *
     * @param   DatabaseInterface         $db              The site's database
     * @param   callable(string): int     $categoryId      Gives a link category's id by its title, creating it if needed
     * @param   list<string>              $versions        The Bible versions this site offers, in lowercase
     * @param   string                    $defaultVersion  The site's default Bible version
     *
     * @since   __DEPLOY_VERSION__
     */
    public function __construct(
        private readonly DatabaseInterface $db,
        callable $categoryId,
        private readonly array $versions,
        private readonly string $defaultVersion
    ) {
        $this->categoryId = $categoryId(...);
    }

    /**
     * The renamed 3.x tables on a database.
     *
     * @param   DatabaseInterface  $db  The database
     *
     * @return  list<string>  The tables, with the `#__` prefix
     *
     * @since   __DEPLOY_VERSION__
     */
    public static function sourceTables(DatabaseInterface $db): array
    {
        $existing = array_map('strtolower', $db->getTableList());
        $found    = [];

        foreach (self::MARKERS as $table => $column) {
            $name = $db->replacePrefix($table);

            if (\in_array(strtolower($name), $existing, true) && \array_key_exists($column, $db->getTableColumns($name))) {
                $found[] = $table;
            }
        }

        return $found;
    }

    /**
     * Import everything the renamed tables hold.
     *
     * Plans need both the plans and the plan details tables. Each new plan is
     * written with its readings in one transaction, so a plan is never left
     * without them for a later run to skip.
     *
     * @return  LegacyImportReport  What was imported, and what wasn't
     *
     * @throws  \RuntimeException  When the database refuses a write; what was imported before it stays
     *
     * @since   __DEPLOY_VERSION__
     */
    public function run(): LegacyImportReport
    {
        $report         = new LegacyImportReport();
        $report->tables = self::sourceTables($this->db);
        $found          = array_flip($report->tables);
        $aliases        = [];

        if (isset($found['#__livingword3_plans'], $found['#__livingword3_plans_details'])) {
            $aliases = $this->importPlans($report);
        }

        if (isset($found['#__livingword3_links'])) {
            $this->importLinks($report);
        }

        if (isset($found['#__livingword3'])) {
            $this->importSubscribers($aliases, $report);
        }

        $report->unknownBooks = array_values(array_unique($report->unknownBooks));
        sort($report->unknownBooks);

        return $report;
    }

    /**
     * Create the 3.x plans that aren't here yet, with their readings.
     *
     * @param   LegacyImportReport  $report  Takes the counts
     *
     * @return  array<string, string>  Each 3.x plan's alias, by code key
     *
     * @since   __DEPLOY_VERSION__
     */
    private function importPlans(LegacyImportReport $report): array
    {
        $db     = $this->db;
        $mapped = LegacyMapper::plans(
            $this->rows('#__livingword3_plans'),
            $this->rows('#__livingword3_plans_details'),
            $this->planIds(),
            $report
        );

        foreach ($mapped['create'] as ['plan' => $plan, 'readings' => $readings]) {
            $db->transactionStart();

            try {
                $row = (object) $plan;
                $db->insertObject('#__livingword_plans', $row, 'id');

                foreach (array_chunk($readings, self::BATCH) as $batch) {
                    $query = $db->createQuery()
                        ->insert($db->quoteName('#__livingword_plans_details'))
                        ->columns($db->quoteName(['plan_id', 'ordering', 'reading', 'audio', 'descrip']));

                    foreach ($batch as $reading) {
                        $query->values(
                            (int) $row->id . ', ' . (int) $reading['ordering'] . ', '
                            . implode(', ', array_map([$db, 'quote'], [$reading['reading'], $reading['audio'], $reading['descrip']]))
                        );
                    }

                    $db->setQuery($query)->execute();
                }

                $db->transactionCommit();
            } catch (\Throwable $e) {
                $db->transactionRollback();

                throw $e;
            }
        }

        return $mapped['aliases'];
    }

    /**
     * Add the 3.x links whose addresses aren't here yet, each in a category
     * named as its 3.x category was.
     *
     * @param   LegacyImportReport  $report  Takes the counts
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    private function importLinks(LegacyImportReport $report): void
    {
        $db       = $this->db;
        $existing = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('url'))
                ->from($db->quoteName('#__livingword_links'))
        )->loadColumn();

        foreach (LegacyMapper::links($this->rows('#__livingword3_links'), $existing, $report) as ['link' => $link, 'category' => $category]) {
            $row = (object) (['catid' => ($this->categoryId)($category)] + $link);
            $db->insertObject('#__livingword_links', $row);
        }
    }

    /**
     * Add the 3.x subscribers who have an account here and no settings yet.
     *
     * @param   array<string, string>  $aliases  Each 3.x plan's alias, by code key
     * @param   LegacyImportReport     $report   Takes the counts
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    private function importSubscribers(array $aliases, LegacyImportReport $report): void
    {
        $db    = $this->db;
        $rows  = $this->rows('#__livingword3');
        $users = [];

        $ids = array_values(array_unique(array_filter(array_map(static fn (array $row): int => (int) $row['userid'], $rows))));

        foreach (array_chunk($ids, 500) as $chunk) {
            $users = array_merge($users, $db->setQuery(
                $db->createQuery()
                    ->select($db->quoteName('id'))
                    ->from($db->quoteName('#__users'))
                    ->whereIn($db->quoteName('id'), $chunk)
            )->loadColumn());
        }

        $subscribed = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('user_id'))
                ->from($db->quoteName('#__livingword_users'))
        )->loadColumn();

        $add = LegacyMapper::subscribers(
            $rows,
            $aliases,
            $this->planIds(),
            $subscribed,
            $users,
            $this->versions,
            $this->defaultVersion,
            $report
        );

        foreach ($add as $subscriber) {
            // A null start date is left out, so the column keeps its NULL default.
            $row = (object) $subscriber;
            $db->insertObject('#__livingword_users', $row);
        }
    }

    /**
     * Every row of a table, in id order.
     *
     * @param   string  $table  The table, with the `#__` prefix
     *
     * @return  list<array<string, mixed>>
     *
     * @since   __DEPLOY_VERSION__
     */
    private function rows(string $table): array
    {
        $db = $this->db;

        return $db->setQuery(
            $db->createQuery()
                ->select('*')
                ->from($db->quoteName($table))
                ->order($db->quoteName('id'))
        )->loadAssocList() ?: [];
    }

    /**
     * This site's plan ids, by alias.
     *
     * @return  array<string, int>
     *
     * @since   __DEPLOY_VERSION__
     */
    private function planIds(): array
    {
        $db   = $this->db;
        $rows = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['alias', 'id']))
                ->from($db->quoteName('#__livingword_plans'))
        )->loadAssocList('alias', 'id');

        return array_map('intval', $rows ?: []);
    }
}
