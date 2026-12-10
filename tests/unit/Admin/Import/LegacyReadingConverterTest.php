<?php

/**
 * Based on LivingWord by Mike Leeper (MLWebTechnologies), Copyright (C) 2008-2014.
 *
 * @package    Livingword.Tests
 * @copyright  (C) 2026 CWM Team All rights reserved
 * @license    GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace CWM\Component\Livingword\Tests\Admin\Import;

use CWM\Component\Livingword\Administrator\Import\LegacyReadingConverter;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * LivingWord 3.x readings convert to the passage text the plans use today.
 *
 * The stock plans were seeded from 3.x's readings, so converting 3.x's own
 * stock readings must give exactly the seeded ones, day for day. A custom 3.x
 * plan's readings are converted the same way when they are imported.
 *
 * @since  __DEPLOY_VERSION__
 */
class LegacyReadingConverterTest extends TestCase
{
    /**
     * The repository root.
     *
     * @var    string
     * @since  __DEPLOY_VERSION__
     */
    private const ROOT = __DIR__ . '/../../../..';

    /**
     * Every stock reading 3.x shipped converts to a reading seeded in the same
     * plan.
     *
     * Compared as each plan's set of readings, not day by day: the stock seeds
     * hold the same readings, but some days were numbered wrongly when they were
     * converted, which is a separate fix.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('3.x\'s stock readings convert to exactly the readings the stock plans were seeded with')]
    public function testStockReadingsMatchTheSeededPlans(): void
    {
        $legacy = (string) file_get_contents(self::ROOT . '/tests/fixtures/livingword-3.0-install.sql');
        $seeded = (string) file_get_contents(self::ROOT . '/admin/sql/install.mysql.utf8.sql');

        $planIds = [];

        foreach (self::tuples($seeded, '#__livingword_plans`') as $row) {
            $planIds[$row[1]] = (int) $row[0];
        }

        // Each plan's seeded readings, the pool the converted 3.x readings must use up.
        $pools = [];

        foreach (self::tuples($seeded, '#__livingword_plans_details`') as $row) {
            $pools[(int) $row[0]][] = $row[2];
        }

        $compared = 0;
        $missing  = [];

        foreach (self::tuples($legacy, '#__livingword_plans_details ') as $row) {
            // 3.x: id, plan code, reading, audio, figure, descrip, checked_out_time, checked_out, ordering.
            // Two stock rows have no plan code; 3.x never showed them.
            if ($row[1] === '') {
                continue;
            }

            $converted = LegacyReadingConverter::convert($row[2]);
            $this->assertSame([], $converted['unknownBooks'], $row[2] . ' names a book 3.x never had');

            $planId = $planIds[$row[1]] ?? 0;
            $index  = array_search($converted['reading'], $pools[$planId] ?? [], true);

            if ($index === false) {
                $missing[] = $row[1] . ' day ' . $row[8] . ': ' . $converted['reading'];
            } else {
                unset($pools[$planId][$index]);
            }

            $compared++;
        }

        $this->assertSame(1715, $compared, 'Every 3.x stock reading should have been compared');
        $this->assertSame([], $missing, 'These 3.x readings convert to text no stock plan was seeded with');
        $this->assertSame([], array_filter($pools), 'The seeds hold readings 3.x did not have');
    }

    /**
     * Several readings for one day join with a semicolon and a space.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('Several readings for one day are joined as the seeded plans join them')]
    public function testSeveralReadingsJoin(): void
    {
        $this->assertSame(
            ['reading' => 'Ecclesiastes 1-3; John 12', 'unknownBooks' => []],
            LegacyReadingConverter::convert('LWBIBLEBOOK25 1-3;LWBIBLEBOOK50 12')
        );
    }

    /**
     * A book number 3.x never had is kept as written and reported.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('A book number 3.x never had is kept as written and reported')]
    public function testUnknownBookIsKeptAndReported(): void
    {
        $this->assertSame(
            ['reading' => 'LWBIBLEBOOK99 1-2; Revelation 21', 'unknownBooks' => [99]],
            LegacyReadingConverter::convert('LWBIBLEBOOK99 1-2; LWBIBLEBOOK73 21')
        );
    }

    /**
     * Text that isn't in 3.x's form passes through unchanged.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('A reading already written out, or empty, passes through unchanged')]
    public function testPlainReadingsPassThrough(): void
    {
        $this->assertSame(['reading' => 'Obadiah 1', 'unknownBooks' => []], LegacyReadingConverter::convert('Obadiah 1'));
        $this->assertSame(['reading' => '', 'unknownBooks' => []], LegacyReadingConverter::convert(''));
    }

    /**
     * The value tuples of one INSERT statement in an install SQL file.
     *
     * @param   string  $sql    The install SQL
     * @param   string  $table  The table name as the INSERT writes it, with what follows it
     *
     * @return  list<list<string>>  Each row's values, unquoted; NULL is the string "NULL"
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function tuples(string $sql, string $table): array
    {
        $rows = [];

        foreach (preg_split('/;\s*\n/', $sql) ?: [] as $statement) {
            if (!preg_match('/INSERT (?:IGNORE )?INTO `?' . preg_quote($table, '/') . '/', $statement)) {
                continue;
            }

            // The last row of a file ends with the statement's semicolon.
            preg_match_all("/^\((.*)\)[,;]?\s*$/m", $statement, $matches);

            foreach ($matches[1] as $inner) {
                $rows[] = array_map('trim', str_getcsv($inner, ',', "'", '\\'));
            }
        }

        return $rows;
    }
}
