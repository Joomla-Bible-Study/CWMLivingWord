<?php

/**
 * Based on LivingWord by Mike Leeper (MLWebTechnologies), Copyright (C) 2008-2014.
 *
 * @package    Livingword.Tests
 * @copyright  (C) 2026 CWM Team All rights reserved
 * @license    GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace CWM\Component\Livingword\Tests\Admin\Import;

use Joomla\Database\Sqlite\SqliteDriver;

/**
 * Joomla's SQLite driver on an in-memory database, with the `jos_` prefix.
 *
 * The driver's own connect() registers a SQL function through a PDO method
 * PHP 8.5 deprecates. Handing it an open connection skips that step, and
 * nothing here uses the function. Queries still go through Joomla's query
 * builder and driver, as they do on a site.
 *
 * @since  __DEPLOY_VERSION__
 */
final class SqliteDatabase extends SqliteDriver
{
    /**
     * A new, empty database.
     *
     * @return  self
     *
     * @since   __DEPLOY_VERSION__
     */
    public static function open(): self
    {
        $db             = new self(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => 'jos_']);
        $db->connection = new \PDO('sqlite::memory:', null, null, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);

        return $db;
    }

    /**
     * Run statements as written, with the table prefix put in.
     *
     * @param   string  ...$statements  SQL statements, `#__` standing for the prefix
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    public function run(string ...$statements): void
    {
        foreach ($statements as $statement) {
            $this->connection->exec($this->replacePrefix($statement));
        }
    }

    /**
     * Add rows to a table, each keyed by column.
     *
     * @param   string                                $table  The table, with the `#__` prefix
     * @param   list<array<string, int|string|null>>  $rows   The rows
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    public function add(string $table, array $rows): void
    {
        foreach ($rows as $row) {
            $columns = array_keys($row);
            $insert  = $this->connection->prepare(
                'INSERT INTO ' . $this->quoteName($this->replacePrefix($table))
                . ' (' . implode(', ', array_map([$this, 'quoteName'], $columns)) . ')'
                . ' VALUES (' . implode(', ', array_fill(0, \count($columns), '?')) . ')'
            );
            $insert->execute(array_values($row));
        }
    }

    /**
     * Every row of a table, ordered by its id, as the values a test compares.
     *
     * @param   string  $table  The table, with the `#__` prefix
     *
     * @return  list<array<string, mixed>>
     *
     * @since   __DEPLOY_VERSION__
     */
    public function all(string $table): array
    {
        return $this->connection
            ->query('SELECT * FROM ' . $this->quoteName($this->replacePrefix($table)) . ' ORDER BY ' . $this->quoteName('id'))
            ->fetchAll(\PDO::FETCH_ASSOC);
    }
}
