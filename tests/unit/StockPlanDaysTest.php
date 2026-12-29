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
 * The stock plans' readings sit on their days and name real passages.
 *
 * A day's reading is picked by its position in day order, so a missing or
 * repeated day moves every reading after it. build/stock-plans/generate.php
 * writes the plans; these tests hold the install SQL to what it writes.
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
     * Every reading is one or more passages, each a book the Bible has and
     * chapters, such as "Genesis 1-3; Matthew 1".
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('Every stock reading names a book and its chapters')]
    public function testEveryReadingNamesABookAndChapters(): void
    {
        $books   = '(?:[1-3] )?[A-Z][a-z]+(?: of [A-Z][a-z]+)?';
        $chapter = '\\d+(?:-\\d+)?';
        $pattern = "/^{$books} {$chapter}(?:,{$chapter})*(?:; {$books} {$chapter}(?:,{$chapter})*)*$/";

        foreach (self::seededReadings() as [$alias, $day, $reading]) {
            $this->assertMatchesRegularExpression($pattern, $reading, "{$alias} day {$day}");
        }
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
}
