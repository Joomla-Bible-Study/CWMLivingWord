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
     * Every stock reading 3.x shipped converts to the reading seeded on the
     * same day of the same plan.
     *
     * This is why the import matches 3.x's stock plans to the seeded ones and
     * leaves their readings alone.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('3.x\'s stock readings convert to exactly the readings the stock plans were seeded with, day for day')]
    public function testStockReadingsMatchTheSeededPlans(): void
    {
        $legacy  = (string) file_get_contents(self::ROOT . '/tests/fixtures/livingword-3.0-install.sql');
        $install = (string) file_get_contents(self::ROOT . '/admin/sql/install.mysql.utf8.sql');
        $aliases = array_column(MysqlDump::rows($install, '#__livingword_plans'), 'alias', 'id');

        $seeded = [];

        foreach (MysqlDump::rows($install, '#__livingword_plans_details') as $row) {
            $seeded[] = $aliases[$row['plan_id']] . ' day ' . $row['ordering'] . ': ' . $row['reading'];
        }

        $converted = [];

        foreach (MysqlDump::rows($legacy, '#__livingword_plans_details') as $row) {
            // Two stock rows have no plan code; 3.x never showed them.
            if ($row['plan'] === '') {
                continue;
            }

            $reading = LegacyReadingConverter::convert((string) $row['reading']);
            $this->assertSame([], $reading['unknownBooks'], $row['reading'] . ' names a book 3.x never had');

            $converted[] = $row['plan'] . ' day ' . $row['ordering'] . ': ' . $reading['reading'];
        }

        sort($seeded);
        sort($converted);

        $this->assertCount(1715, $converted, 'Every 3.x stock reading should have been read');
        $this->assertSame([], array_values(array_diff($converted, $seeded)), 'These 3.x readings are not seeded on that day');
        $this->assertSame($seeded, $converted, 'The seeds and 3.x\'s readings should be the same list');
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
}
