<?php

/**
 * Based on LivingWord by Mike Leeper (MLWebTechnologies), Copyright (C) 2008-2014.
 *
 * @package    Livingword.Tests
 * @copyright  (C) 2026 CWM Team All rights reserved
 * @license    GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace CWM\Component\Livingword\Tests;

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * The installer refuses a database that still has LivingWord 3.x's tables.
 *
 * 3.x's uninstall left its tables behind, and the install SQL creates a table
 * only if it is missing. So the names 3.x shares with this version would keep
 * their 3.x columns, and the component would fail on its first query.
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
     * The shared tables' columns in LivingWord 3.0, from
     * Component/admin/sql/install.mysql.utf8.sql in this repository's history.
     *
     * @var    array<string, list<string>>
     * @since  __DEPLOY_VERSION__
     */
    private const COLUMNS_3X = [
        '#__livingword_plans'         => ['id', 'name', 'description', 'message', 'audio', 'newtest', 'published', 'checked_out_time', 'checked_out', 'ordering'],
        '#__livingword_plans_details' => ['id', 'plan', 'reading', 'audio', 'figure', 'descrip', 'checked_out_time', 'checked_out', 'ordering'],
        '#__livingword_links'         => ['id', 'name', 'url', 'category', 'target', 'published', 'checked_out_time', 'checked_out', 'ordering'],
    ];

    /**
     * 3.x's tables are found, each by the column it lacks.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('3.x\'s plans, plan details and links tables are found')]
    public function testThe3xTablesAreFound(): void
    {
        $this->assertSame(array_keys(self::COLUMNS_3X), self::legacyTables(self::COLUMNS_3X));
    }

    /**
     * The tables this version's install SQL creates are not 3.x's.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('this version\'s own tables pass')]
    public function testTheCurrentTablesPass(): void
    {
        $current = [];

        foreach (array_keys(self::COLUMNS_3X) as $table) {
            $current[$table] = self::installColumns($table);
        }

        $this->assertSame([], self::legacyTables($current));
    }

    /**
     * Tables that don't exist are not 3.x's, so a fresh database installs.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('a database without the tables passes')]
    public function testAbsentTablesPass(): void
    {
        $this->assertSame([], self::legacyTables(array_fill_keys(array_keys(self::COLUMNS_3X), null)));
    }

    /**
     * Only a table still in its 3.x shape is named.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('only a table still in its 3.x shape is named')]
    public function testOnlyThe3xShapedTableIsNamed(): void
    {
        $columns                        = self::COLUMNS_3X;
        $columns['#__livingword_plans'] = self::installColumns('#__livingword_plans');
        unset($columns['#__livingword_plans_details']);

        $this->assertSame(['#__livingword_links'], self::legacyTables($columns));
    }

    /**
     * Each marker column is one the install SQL creates, so the guard can't
     * drift from the schema and refuse this version's own tables.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('each marker column is in the install SQL, and not in 3.x')]
    public function testEachMarkerColumnIsInTheInstallSql(): void
    {
        $markers = (new \ReflectionClassConstant(self::scriptClass(), 'LEGACY_TABLES'))->getValue();

        $this->assertSame(array_keys(self::COLUMNS_3X), array_keys($markers));

        foreach ($markers as $table => $column) {
            $this->assertContains($column, self::installColumns($table), "{$table} is created with {$column}.");
            $this->assertNotContains($column, self::COLUMNS_3X[$table], "{$table} in 3.x has no {$column}.");
        }
    }

    /**
     * Run the installer script's legacyTables().
     *
     * @param   array<string, list<string>|null>  $columns  Each table's column names, or null where it doesn't exist
     *
     * @return  list<string>  The tables found in their 3.x shape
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

        return \Com_livingwordInstallerScript::class;
    }
}
