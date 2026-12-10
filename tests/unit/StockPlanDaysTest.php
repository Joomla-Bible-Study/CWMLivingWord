<?php

/**
 * Based on LivingWord by Mike Leeper (MLWebTechnologies), Copyright (C) 2008-2014.
 *
 * @package    Livingword.Tests
 * @copyright  (C) 2026 CWM Team All rights reserved
 * @license    GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace CWM\Component\Livingword\Tests;

use Joomla\Database\DatabaseDriver;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * The stock plans' readings sit on their days, on new sites and updated ones.
 *
 * A day's reading is picked by its position in day order, so a reading on the
 * wrong day moves every reading after it. The Chronological and Biographical
 * plans shipped with 17 readings on wrong days, 16 of them on day 0, where they
 * were read first. 5.8.2.sql moves them back on sites that have them.
 *
 * @since  __DEPLOY_VERSION__
 */
class StockPlanDaysTest extends TestCase
{
    /**
     * The repository root.
     *
     * @var    string
     * @since  __DEPLOY_VERSION__
     */
    private const ROOT = __DIR__ . '/../..';

    /**
     * Every stock plan's days run from 1 to its length, each once.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('Every stock plan\'s days run from 1 to its length, with no gaps or repeats')]
    public function testEveryStockPlanRunsFromDayOneWithoutGapsOrRepeats(): void
    {
        $days = [];

        foreach (self::seededReadings() as [$alias, $day]) {
            $days[$alias][] = $day;
        }

        $this->assertCount(8, $days, 'All eight stock plans should have been read');

        foreach ($days as $alias => $list) {
            sort($list);
            $this->assertSame(range(1, \count($list)), $list, $alias . '\'s days have gaps or repeats');
        }
    }

    /**
     * Readings that were misplaced are on their days.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('The readings that shipped on the wrong days are on their own days')]
    public function testMisplacedReadingsAreOnTheirDays(): void
    {
        $on = [];

        foreach (self::seededReadings() as [$alias, $day, $reading]) {
            $on[$alias . ':' . $day][] = $reading;
        }

        $this->assertContains('Deuteronomy 5-8,28-31,34', $on['chron:7']);
        $this->assertContains('John 13-17', $on['chron:42']);
        $this->assertContains('Revelation 1-4,19-22', $on['chron:61']);
        $this->assertContains('Exodus 1:1-2:10', $on['bio:25']);
    }

    /**
     * Each update statement moves a reading to the day the install SQL gives it,
     * matching its plan, text and wrong day.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('Each 5.8.2 update moves a reading to the day a new install has it on, matching plan, text and wrong day')]
    public function testUpdateSqlAgreesWithTheInstallSql(): void
    {
        $seeded = [];

        foreach (self::seededReadings() as [$alias, $day, $reading]) {
            $seeded[] = $alias . ':' . $day . ':' . $reading;
        }

        $moves = self::moves();
        $this->assertCount(17, $moves);

        foreach ($moves as ['alias' => $alias, 'from' => $from, 'to' => $to, 'reading' => $reading]) {
            $this->assertContains($from, [0, 9], $reading . ' moves from a day the stock plans never misused');
            $this->assertContains($alias . ':' . $to . ':' . $reading, $seeded, $reading . ' moves to a day a new install doesn\'t have it on');
        }
    }

    /**
     * On a site with 5.8.1's days, the update puts every reading on a new
     * install's day, leaves edited and custom rows alone, and changes nothing
     * when it runs again.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('5.8.2.sql repairs a 5.8.1 site to a new install\'s days, leaves edits alone, and changes nothing the second time')]
    public function testUpdateSqlRepairsAnUpdatedSite(): void
    {
        $db = self::database();

        // 5.8.1's days: the 17 readings where that release had them.
        foreach (self::moves() as $move) {
            self::exec(
                $db,
                'UPDATE `#__livingword_plans_details` SET `ordering` = ' . $move['from']
                . ' WHERE `reading` = ' . $db->quote($move['reading']) . ' AND `ordering` = ' . $move['to']
                . ' AND `plan_id` = (SELECT `id` FROM `#__livingword_plans` WHERE `alias` = ' . $db->quote($move['alias']) . ')'
            );
        }

        // An admin's edit, and a custom plan with the same text on day 0: neither is the stock row.
        self::exec($db, "INSERT INTO `#__livingword_plans_details` (`plan_id`, `ordering`, `reading`) VALUES (2, 0, 'John 13-17 (our version)')");
        self::exec($db, "INSERT INTO `#__livingword_plans` (`id`, `alias`) VALUES (99, 'ourplan')");
        self::exec($db, "INSERT INTO `#__livingword_plans_details` (`plan_id`, `ordering`, `reading`) VALUES (99, 0, 'John 13-17')");

        self::runUpdate($db);
        $once = self::snapshot($db);

        $expected = [];

        foreach (self::seededReadings() as [$alias, $day, $reading]) {
            $expected[] = $alias . ':' . $day . ':' . $reading;
        }

        $expected[] = 'chron:0:John 13-17 (our version)';
        $expected[] = 'ourplan:0:John 13-17';
        sort($expected);

        $this->assertSame($expected, $once, 'After the update, the stock plans match a new install and the other rows are untouched');

        self::runUpdate($db);
        $this->assertSame($once, self::snapshot($db), 'A second run changes nothing');
    }

    /**
     * The stock plans' readings in the install SQL.
     *
     * @return  list<array{0: string, 1: int, 2: string}>  Plan alias, day and reading
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function seededReadings(): array
    {
        $sql = (string) file_get_contents(self::ROOT . '/admin/sql/install.mysql.utf8.sql');

        preg_match_all("/^\((\d+), '([a-z]+)', '/m", $sql, $plans, PREG_SET_ORDER);
        $aliases = array_column($plans, 2, 1);

        preg_match_all("/^\((\d+), (\d+), '((?:[^']|'')*)', ''\)[,;]$/m", $sql, $rows, PREG_SET_ORDER);
        $readings = [];

        foreach ($rows as [, $planId, $day, $reading]) {
            if (isset($aliases[$planId])) {
                $readings[] = [$aliases[$planId], (int) $day, str_replace("''", "'", $reading)];
            }
        }

        return $readings;
    }

    /**
     * The moves 5.8.2.sql makes.
     *
     * @return  list<array{alias: string, from: int, to: int, reading: string}>
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function moves(): array
    {
        $sql = (string) file_get_contents(self::ROOT . '/admin/sql/updates/mysql/5.8.2.sql');

        preg_match_all(
            "/^UPDATE `#__livingword_plans_details` SET `ordering` = (\d+) WHERE `ordering` = (\d+) AND `reading` = '((?:[^']|'')*)' AND `plan_id` = \(SELECT `id` FROM `#__livingword_plans` WHERE `alias` = '([a-z]+)'\);$/m",
            $sql,
            $matches,
            PREG_SET_ORDER
        );

        $moves = [];

        foreach ($matches as [, $to, $from, $reading, $alias]) {
            $moves[] = ['alias' => $alias, 'from' => (int) $from, 'to' => (int) $to, 'reading' => str_replace("''", "'", $reading)];
        }

        // Every statement in the file must be one of these, so none escapes the check.
        $statements = array_filter(array_map('trim', DatabaseDriver::splitSql($sql)), static fn (string $s): bool => $s !== '' && !str_starts_with($s, '--'));
        self::assertCount(\count($moves), $statements, '5.8.2.sql holds a statement that isn\'t a single reading\'s move');

        return $moves;
    }

    /**
     * An in-memory database holding the stock plans as a new install seeds them.
     *
     * Plain PDO rather than Joomla's SQLite driver, which calls a PDO method
     * PHP 8.5 deprecates. The SQL under test runs the same either way.
     *
     * @return  \PDO
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function database(): \PDO
    {
        $db = new \PDO('sqlite::memory:', null, null, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
        self::exec($db, 'CREATE TABLE `#__livingword_plans` (`id` INTEGER PRIMARY KEY, `alias` TEXT NOT NULL)');
        self::exec($db, 'CREATE TABLE `#__livingword_plans_details` (`id` INTEGER PRIMARY KEY AUTOINCREMENT, `plan_id` INTEGER NOT NULL, `ordering` INTEGER NOT NULL, `reading` TEXT NOT NULL)');

        $ids = [];

        foreach (self::seededReadings() as [$alias, $day, $reading]) {
            if (!isset($ids[$alias])) {
                $ids[$alias] = \count($ids) + 1;
                self::exec($db, 'INSERT INTO `#__livingword_plans` (`id`, `alias`) VALUES (' . $ids[$alias] . ', ' . $db->quote($alias) . ')');
            }

            self::exec(
                $db,
                'INSERT INTO `#__livingword_plans_details` (`plan_id`, `ordering`, `reading`) VALUES ('
                . $ids[$alias] . ', ' . $day . ', ' . $db->quote($reading) . ')'
            );
        }

        return $db;
    }

    /**
     * Run one statement, with the table prefix Joomla would substitute.
     *
     * @param   \PDO    $db   The database
     * @param   string  $sql  The statement, with `#__` for the prefix
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function exec(\PDO $db, string $sql): void
    {
        $db->exec(str_replace('#__', 'jos_', $sql));
    }

    /**
     * Run 5.8.2.sql's statements.
     *
     * @param   \PDO  $db  The database
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function runUpdate(\PDO $db): void
    {
        foreach (DatabaseDriver::splitSql((string) file_get_contents(self::ROOT . '/admin/sql/updates/mysql/5.8.2.sql')) as $statement) {
            $statement = trim($statement);

            if ($statement !== '' && !str_starts_with($statement, '--')) {
                self::exec($db, $statement);
            }
        }
    }

    /**
     * Every reading, as "alias:day:reading", sorted.
     *
     * @param   \PDO  $db  The database
     *
     * @return  list<string>
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function snapshot(\PDO $db): array
    {
        $rows = $db->query(
            'SELECT p.`alias`, d.`ordering`, d.`reading` FROM `jos_livingword_plans_details` d JOIN `jos_livingword_plans` p ON p.`id` = d.`plan_id`'
        )->fetchAll(\PDO::FETCH_NUM);

        $list = array_map(static fn (array $r): string => $r[0] . ':' . $r[1] . ':' . $r[2], $rows);
        sort($list);

        return $list;
    }
}
