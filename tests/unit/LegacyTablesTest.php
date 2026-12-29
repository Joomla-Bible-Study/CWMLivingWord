<?php

/**
 * @package    Cwmreadingplans.Tests
 * @copyright  (C) 2026 CWM Team All rights reserved
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CWM\Component\Cwmreadingplans\Tests;

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * The installer refuses a database that still has an older, unrelated
 * component's tables under the same names. The install SQL creates a table
 * only if it is missing, so those tables would keep their old columns and the
 * component would fail on its first query.
 *
 * @since  __DEPLOY_VERSION__
 */
class LegacyTablesTest extends TestCase
{
    /**
     * The repository root.
     *
     * @var    string
     * @since  __DEPLOY_VERSION__
     */
    private const ROOT = __DIR__ . '/../..';

    /**
     * The older component's columns in the tables whose names it shares.
     *
     * @var    array<string, list<string>>
     * @since  __DEPLOY_VERSION__
     */
    private const COLUMNS_OLD = [
        '#__cwmreadingplans_plans'         => ['id', 'name', 'description', 'message', 'audio', 'newtest', 'published', 'checked_out_time', 'checked_out', 'ordering'],
        '#__cwmreadingplans_plans_details' => ['id', 'plan', 'reading', 'audio', 'figure', 'descrip', 'checked_out_time', 'checked_out', 'ordering'],
        '#__cwmreadingplans_links'         => ['id', 'name', 'url', 'category', 'target', 'published', 'checked_out_time', 'checked_out', 'ordering'],
    ];

    /**
     * The older tables are found, each by the column it lacks.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('the older plans, plan details and links tables are found')]
    public function testTheOlderTablesAreFound(): void
    {
        $this->assertSame(array_keys(self::COLUMNS_OLD), self::legacyTables(self::COLUMNS_OLD));
    }

    /**
     * The tables this version's install SQL creates are not the older ones.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('this version\'s own tables pass')]
    public function testTheCurrentTablesPass(): void
    {
        $current = [];

        foreach (array_keys(self::COLUMNS_OLD) as $table) {
            $current[$table] = self::installColumns($table);
        }

        $this->assertSame([], self::legacyTables($current));
    }

    /**
     * Tables that don't exist are not the older ones, so a fresh database installs.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('a database without the tables passes')]
    public function testAbsentTablesPass(): void
    {
        $this->assertSame([], self::legacyTables(array_fill_keys(array_keys(self::COLUMNS_OLD), null)));
    }

    /**
     * Only a table still in its older shape is named.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('only a table still in its older shape is named')]
    public function testOnlyTheOlderShapedTableIsNamed(): void
    {
        $columns                        = self::COLUMNS_OLD;
        $columns['#__cwmreadingplans_plans'] = self::installColumns('#__cwmreadingplans_plans');
        unset($columns['#__cwmreadingplans_plans_details']);

        $this->assertSame(['#__cwmreadingplans_links'], self::legacyTables($columns));
    }

    /**
     * Each marker column is one the install SQL creates, so the guard can't
     * drift from the schema and refuse this version's own tables.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('each marker column is in the install SQL, and not in the older table')]
    public function testEachMarkerColumnIsInTheInstallSql(): void
    {
        $markers = (new \ReflectionClassConstant(self::scriptClass(), 'LEGACY_TABLES'))->getValue();

        $this->assertSame(array_keys(self::COLUMNS_OLD), array_keys($markers));

        foreach ($markers as $table => $column) {
            $this->assertContains($column, self::installColumns($table), "{$table} is created with {$column}.");
            $this->assertNotContains($column, self::COLUMNS_OLD[$table], "{$table} in the older component has no {$column}.");
        }
    }

    /**
     * Run the installer script's legacyTables().
     *
     * @param   array<string, list<string>|null>  $columns  Each table's column names, or null where it doesn't exist
     *
     * @return  list<string>  The tables found in their older shape
     *
     * @since   __DEPLOY_VERSION__
     * @throws  \ReflectionException
     */
    private static function legacyTables(array $columns): array
    {
        return (new \ReflectionMethod(self::scriptClass(), 'legacyTables'))->invoke(null, $columns);
    }

    /**
     * The columns the install SQL creates a table with.
     *
     * @param   string  $table  The table name, with the #__ prefix
     *
     * @return  list<string>  Its column names, in order
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function installColumns(string $table): array
    {
        $sql = (string) file_get_contents(self::ROOT . '/admin/sql/install.mysql.utf8.sql');

        if (!preg_match('/CREATE TABLE IF NOT EXISTS `' . preg_quote($table, '/') . '` \((.*?)\n\)/s', $sql, $match)) {
            self::fail("The install SQL creates no {$table}.");
        }

        preg_match_all('/^\s*`([a-z_]+)`/m', $match[1], $columns);

        return $columns[1];
    }

    /**
     * The installer script class, loaded on first use.
     *
     * @return  string  The class name
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function scriptClass(): string
    {
        require_once self::ROOT . '/script.php';

        return \Com_cwmreadingplansInstallerScript::class;
    }
}
