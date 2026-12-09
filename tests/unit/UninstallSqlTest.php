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
 * The uninstall SQL drops every table the install SQL creates, and nothing else.
 *
 * A table the uninstall misses keeps its rows after the component is gone,
 * and the next install, which creates a table only if it is missing, picks
 * them up again.
 *
 * @since  __DEPLOY_VERSION__
 */
class UninstallSqlTest extends TestCase
{
    /**
     * The component's SQL folder.
     *
     * @var    string
     * @since  __DEPLOY_VERSION__
     */
    private const SQL = __DIR__ . '/../../admin/sql';

    /**
     * Every table the install creates is dropped on uninstall.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('every table the install creates is dropped on uninstall')]
    public function testEveryCreatedTableIsDropped(): void
    {
        $created = self::tables('install.mysql.utf8.sql', 'CREATE TABLE (?:IF NOT EXISTS )?');

        $this->assertNotEmpty($created, 'The install SQL creates no tables, so the pattern no longer matches it.');
        $this->assertSame([], array_values(array_diff($created, self::dropped())), 'Tables the uninstall leaves behind.');
    }

    /**
     * The uninstall drops only tables the install creates, so a misspelt name
     * can't stand in for the real one.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('the uninstall drops only tables the install creates')]
    public function testEveryDroppedTableIsCreated(): void
    {
        $created = self::tables('install.mysql.utf8.sql', 'CREATE TABLE (?:IF NOT EXISTS )?');

        $this->assertSame([], array_values(array_diff(self::dropped(), $created)), 'Tables the uninstall names that the install never creates.');
    }

    /**
     * The tables the uninstall drops, counting only statements that run: a
     * commented-out DROP leaves its table in place.
     *
     * @return  list<string>  Table names with the #__ prefix
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function dropped(): array
    {
        return self::tables('uninstall.mysql.utf8.sql', 'DROP TABLE (?:IF EXISTS )?');
    }

    /**
     * The tables named by the statements of one SQL file that start a line.
     *
     * @param   string  $file       The file name in admin/sql
     * @param   string  $statement  A pattern for the statement before the table name
     *
     * @return  list<string>  Table names with the #__ prefix, sorted
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function tables(string $file, string $statement): array
    {
        $sql = (string) file_get_contents(self::SQL . '/' . $file);

        preg_match_all('/^\s*' . $statement . '`(#__[a-z0-9_]+)`/mi', $sql, $matches);

        $tables = array_values(array_unique($matches[1]));
        sort($tables);

        return $tables;
    }
}
