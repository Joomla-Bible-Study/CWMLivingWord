<?php

/**
 * Based on LivingWord by Mike Leeper (MLWebTechnologies), Copyright (C) 2008-2014.
 *
 * @package    Livingword.Tests
 * @copyright  (C) 2026 CWM Team All rights reserved
 * @license    GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace CWM\Component\Livingword\Tests\Admin\Import;

/**
 * Reads tables and rows out of a MySQL install SQL file, and rebuilds the
 * tables in SQLite.
 *
 * Built for this repository's install SQL and the LivingWord 3.0 install SQL
 * kept as a fixture, not for SQL in general. A table rebuilt here has the
 * MySQL table's columns, NOT NULL rules, defaults and unique keys, so a write
 * the site's database would refuse fails here too.
 *
 * @since  __DEPLOY_VERSION__
 */
final class MysqlDump
{
    /**
     * The columns of a table's CREATE TABLE statement.
     *
     * @param   string  $sql    The install SQL
     * @param   string  $table  The table, with the `#__` prefix
     *
     * @return  list<array{name: string, integer: bool, notNull: bool, default: string|null, increments: bool}>
     *
     * @since   __DEPLOY_VERSION__
     */
    public static function columns(string $sql, string $table): array
    {
        $columns = [];

        foreach (self::definition($sql, $table) as $line) {
            if (!preg_match('/^`(\w+)`\s+(\w+)/', $line, $match)) {
                continue;
            }

            preg_match("/\\bDEFAULT\\s+(\\(''\\)|'(?:[^'\\\\]|\\\\.)*'|NULL|CURRENT_TIMESTAMP|-?\\d+)/i", $line, $default);

            $columns[] = [
                'name'       => $match[1],
                'integer'    => (bool) preg_match('/int$/i', $match[2]),
                'notNull'    => (bool) preg_match('/\bNOT NULL\b/i', $line),
                'default'    => $default[1] ?? null,
                'increments' => (bool) preg_match('/\bauto_increment\b/i', $line),
            ];
        }

        return $columns;
    }

    /**
     * The statements that create a table in SQLite as MySQL would have it.
     *
     * @param   string  $sql    The install SQL
     * @param   string  $table  The table to copy, with the `#__` prefix
     * @param   string  $as     The name to give it, with the `#__` prefix
     *
     * @return  list<string>  CREATE TABLE, then a CREATE UNIQUE INDEX for each unique key
     *
     * @since   __DEPLOY_VERSION__
     */
    public static function sqlite(string $sql, string $table, string $as): array
    {
        $definitions = [];

        foreach (self::columns($sql, $table) as $column) {
            if ($column['increments']) {
                $definitions[] = '`' . $column['name'] . '` INTEGER PRIMARY KEY AUTOINCREMENT';

                continue;
            }

            $definitions[] = '`' . $column['name'] . '` ' . ($column['integer'] ? 'INTEGER' : 'TEXT')
                . ($column['notNull'] ? ' NOT NULL' : '')
                . ($column['default'] !== null ? ' DEFAULT ' . $column['default'] : '');
        }

        $statements = ['CREATE TABLE `' . $as . '` (' . implode(', ', $definitions) . ')'];

        foreach (self::definition($sql, $table) as $line) {
            if (preg_match('/^UNIQUE KEY `(\w+)` \(([^)]+)\)/', $line, $key)) {
                $statements[] = 'CREATE UNIQUE INDEX `' . $as . '_' . $key[1] . '` ON `' . $as . '` (' . $key[2] . ')';
            }
        }

        return $statements;
    }

    /**
     * The rows a file's INSERT statements give a table, keyed by column.
     *
     * @param   string  $sql    The install SQL
     * @param   string  $table  The table, with the `#__` prefix
     *
     * @return  list<array<string, string|null>>  Unquoted values; NULL is null
     *
     * @since   __DEPLOY_VERSION__
     */
    public static function rows(string $sql, string $table): array
    {
        $rows = [];

        foreach (preg_split('/;\s*\n/', $sql) ?: [] as $statement) {
            if (!preg_match('/INSERT (?:IGNORE )?INTO `?' . preg_quote($table, '/') . '`? \(([^)]*)\)\s*VALUES/', $statement, $insert)) {
                continue;
            }

            $columns = array_map(static fn (string $name): string => trim($name, " `\n"), explode(',', $insert[1]));

            // The last row of a file ends with the statement's semicolon.
            preg_match_all("/^\((.*)\)[,;]?\s*$/m", $statement, $tuples);

            foreach ($tuples[1] as $inner) {
                $values = [];

                foreach (str_getcsv($inner, ',', "'", '\\') as $value) {
                    $value    = trim((string) $value);
                    $values[] = $value === 'NULL' ? null : self::unescape($value);
                }

                $rows[] = array_combine($columns, $values);
            }
        }

        return $rows;
    }

    /**
     * The lines between a CREATE TABLE statement's parentheses.
     *
     * @param   string  $sql    The install SQL
     * @param   string  $table  The table, with the `#__` prefix
     *
     * @return  list<string>  One trimmed definition per line
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function definition(string $sql, string $table): array
    {
        if (!preg_match('/CREATE TABLE IF NOT EXISTS `' . preg_quote($table, '/') . '` \((.*?)\n\)/s', $sql, $match)) {
            throw new \InvalidArgumentException('No CREATE TABLE for ' . $table);
        }

        return array_map('trim', explode("\n", trim($match[1])));
    }

    /**
     * A value with MySQL's backslash escapes read.
     *
     * @param   string  $value  The value as written between its quotes
     *
     * @return  string
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function unescape(string $value): string
    {
        return (string) preg_replace_callback(
            '/\\\\(.)/s',
            static fn (array $match): string => ['n' => "\n", 'r' => "\r", 't' => "\t", '0' => "\0"][$match[1]] ?? $match[1],
            $value
        );
    }
}
