<?php

/**
 * Based on LivingWord by Mike Leeper (MLWebTechnologies), Copyright (C) 2008-2014.
 *
 * @package    Livingword.Tests
 * @copyright  (C) 2026 CWM Team All rights reserved
 * @license    GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace CWM\Component\Livingword\Tests\Admin\Import;

use CWM\Component\Livingword\Administrator\Import\LegacyImportReport;
use CWM\Component\Livingword\Administrator\Import\LegacyMapper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * LivingWord 3.x's rows map onto this version's as 3.x meant them.
 *
 * Each case here comes from what 3.x's own code did with a column: how it
 * matched plan codes, what its link targets and version lists offered, and
 * what an empty start date counted from.
 *
 * @since  __DEPLOY_VERSION__
 */
class LegacyMapperTest extends TestCase
{
    /**
     * The Bible versions the site offers, as BibleVersionField lists them.
     *
     * @var    list<string>
     * @since  __DEPLOY_VERSION__
     */
    private const VERSIONS = ['kjv', 'nkjv', 'niv', 'esv', 'nlt', 'nasb', 'amp', 'csb', 'web', 'msg'];

    /**
     * Plan codes become URL-safe aliases, and 3.x's own codes don't change.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('A plan code becomes a URL-safe alias of at most 50 characters, and 3.x\'s own codes stay as they are')]
    public function testAliases(): void
    {
        foreach (['newtest', 'comp', 'ttb', 'bio', 'surv', 'chron', 'ontp', 'oldtest'] as $code) {
            $this->assertSame($code, LegacyMapper::alias($code));
        }

        $this->assertSame('my-plan-2024', LegacyMapper::alias('  My Plan (2024)! '));
        $this->assertSame('', LegacyMapper::alias('—'));
        $this->assertSame(50, \strlen(LegacyMapper::alias(str_repeat('ab ', 40))));
        $this->assertStringEndsNotWith('-', LegacyMapper::alias(str_repeat('a', 49) . ' b'));
    }

    /**
     * Addresses compare without scheme, `www.`, trailing slash or case.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('Link addresses compare without their scheme, www., trailing slash or case')]
    public function testUrlKeys(): void
    {
        $this->assertSame(LegacyMapper::urlKey('https://www.keysforkids.org'), LegacyMapper::urlKey('http://www.KeysForKids.org/'));
        $this->assertSame('biblestudyplanet.com/bible-studies', LegacyMapper::urlKey(' http://biblestudyplanet.com/bible-studies/ '));
        $this->assertNotSame(LegacyMapper::urlKey('https://example.org/a'), LegacyMapper::urlKey('https://example.org/b'));
        $this->assertSame('', LegacyMapper::urlKey('  '));
    }

    /**
     * A plan already here is matched, and only new plans bring readings.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('A 3.x plan already here is matched and keeps its readings; a new one comes with its readings in day order')]
    public function testPlansAreMatchedOrCreated(): void
    {
        $report = new LegacyImportReport();
        $plans  = [
            self::plan(2, 'Custom', 'Our Plan'),
            self::plan(1, 'comp', 'COMPPLAN'),
        ];
        $details = [
            self::detail(10, 'COMP', 'LWBIBLEBOOK1 1-3', 1),
            self::detail(13, 'custom', 'LWBIBLEBOOK50 2', 2),
            self::detail(11, 'CUSTOM ', 'LWBIBLEBOOK50 1', 1, 'A picture'),
            self::detail(12, 'custom', 'LWBIBLEBOOK99 1', 1),
            self::detail(14, '', 'LWBIBLEBOOK1 4', 3),
            self::detail(15, 'gone', 'LWBIBLEBOOK1 5', 3),
        ];

        $mapped = LegacyMapper::plans($plans, $details, ['comp' => 3], $report);

        $this->assertSame(['comp' => 'comp', 'custom' => 'custom'], $mapped['aliases']);
        $this->assertCount(1, $mapped['create']);
        $this->assertSame(
            [
                'alias'         => 'custom',
                'title'         => 'Our Plan',
                'description'   => '',
                'message'       => 'Welcome',
                'audio'         => 0,
                'testament'     => 0,
                'duration_type' => 'annual',
                'published'     => 1,
                'ordering'      => 2,
            ],
            $mapped['create'][0]['plan']
        );

        // Day order, then 3.x's id order within a day; matched in any case and spacing.
        $this->assertSame(
            [
                ['ordering' => 1, 'reading' => 'John 1', 'audio' => '', 'descrip' => 'note 11'],
                ['ordering' => 1, 'reading' => 'LWBIBLEBOOK99 1', 'audio' => '', 'descrip' => 'note 12'],
                ['ordering' => 2, 'reading' => 'John 2', 'audio' => '', 'descrip' => 'note 13'],
            ],
            $mapped['create'][0]['readings']
        );

        $this->assertSame(['custom'], $report->plansCreated);
        $this->assertSame(['comp'], $report->plansMatched);
        $this->assertSame(3, $report->readings);
        $this->assertSame([99], $report->unknownBooks);
        $this->assertSame(1, $report->figures);
        $this->assertSame(2, $report->orphanReadings, 'The reading with no code and the one naming no plan');
    }

    /**
     * Plan columns map as 3.x used them.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('A new plan takes 3.x\'s description as its title, capped at 200 characters, or its code when it has none')]
    public function testPlanColumns(): void
    {
        $long = self::plan(1, 'long', str_repeat('é', 250), 2);
        $bare = self::plan(2, 'Bare Code', '  ', 7);
        $odd  = self::plan(3, '§§', 'Symbols', 1);

        $created = LegacyMapper::plans([$long, $bare, $odd], [], [], new LegacyImportReport())['create'];

        $this->assertSame(str_repeat('é', 200), $created[0]['plan']['title']);
        $this->assertSame(2, $created[0]['plan']['testament'], 'newtest 2 is the Old Testament');
        $this->assertSame('Bare Code', $created[1]['plan']['title']);
        $this->assertSame(0, $created[1]['plan']['testament'], 'A testament 3.x never had becomes the whole Bible');
        $this->assertSame('plan-3', $created[2]['plan']['alias'], 'A code with no letters or digits takes its 3.x id');
    }

    /**
     * Two 3.x plans with the same code in any case are one plan.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('A second 3.x plan with the same code in another case is not a plan of its own')]
    public function testDuplicateCodesAreOnePlan(): void
    {
        $report = new LegacyImportReport();
        $mapped = LegacyMapper::plans([self::plan(1, 'mine', 'Mine'), self::plan(2, 'MINE', 'Also mine')], [], [], $report);

        $this->assertCount(1, $mapped['create']);
        $this->assertSame(['mine'], $report->plansCreated);
        $this->assertSame([], $report->plansMatched);
    }

    /**
     * Links: duplicates by address are skipped, targets map to this version's.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('Links already here or without an address are skipped, and both new-window targets open a new window')]
    public function testLinks(): void
    {
        $report = new LegacyImportReport();
        $links  = [
            self::link(1, 'Keys for Kids', 'http://www.keysforkids.org', 'Just For Kids', 2),
            self::link(2, 'Same Window', 'http://example.org/a', ' Bible Study ', 0),
            self::link(3, 'Navigable', 'http://example.org/b', '', 1),
            self::link(4, 'Twice', 'https://example.org/a/', 'Bible Study', 2),
            self::link(5, 'Nowhere', ' ', 'Bible Study', 2),
        ];

        $add = LegacyMapper::links($links, ['https://www.keysforkids.org'], $report);

        $this->assertSame(
            [
                ['link' => ['name' => 'Same Window', 'url' => 'http://example.org/a', 'target' => 0, 'published' => 1, 'ordering' => 2], 'category' => 'Bible Study'],
                ['link' => ['name' => 'Navigable', 'url' => 'http://example.org/b', 'target' => 2, 'published' => 1, 'ordering' => 3], 'category' => ''],
            ],
            $add
        );
        $this->assertSame(2, $report->links);
        $this->assertSame(3, $report->linksSkipped);
    }

    /**
     * Subscribers: who is imported, and with which plan.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('Subscribers come over once per user with an account here, onto their plan found in any case')]
    public function testWhichSubscribersAreImported(): void
    {
        $report = new LegacyImportReport();
        $rows   = [
            self::subscriber(1, 10, 'COMP'),
            self::subscriber(2, 0, 'comp'),
            self::subscriber(3, 11, 'comp'),
            self::subscriber(4, 12, 'my plan'),
            self::subscriber(5, 10, 'newtest'),
            self::subscriber(6, 13, 'deleted'),
            self::subscriber(7, 14, '0'),
            self::subscriber(8, 99, 'comp'),
        ];

        $add = LegacyMapper::subscribers(
            $rows,
            ['comp' => 'comp', 'my plan' => 'my-plan'],
            ['comp' => 3, 'my-plan' => 9, 'newtest' => 4],
            ['11'],
            [10, '11', 12, 13, 14],
            self::VERSIONS,
            'kjv',
            $report
        );

        $this->assertSame([[10, 3], [12, 9], [13, 0], [14, 0]], array_map(static fn (array $s): array => [$s['user_id'], $s['plan_id']], $add));
        $this->assertSame(4, $report->subscribers);
        $this->assertSame(2, $report->subscribersSkipped, 'User 11 has settings here, and user 10 came first in 3.x');
        $this->assertSame(2, $report->subscribersWithoutUser, 'User 0, and user 99 who has no account here');
        $this->assertSame(2, $report->subscribersWithoutPlan, 'A deleted plan, and 3.x\'s "none chosen"');
    }

    /**
     * Each 3.x Bible or audio version, and what it becomes.
     *
     * @return  array<string, array{0: string, 1: string, 2: string, 3: string, 4: list<string>}>
     *
     * @since   __DEPLOY_VERSION__
     */
    public static function versions(): array
    {
        return [
            'a text version'                   => ['NLT', '0', 'nlt', '', []],
            'an audio version read by someone' => ['KJV-AMM', 'NIV-AD', 'kjv', 'niv', []],
            'none chosen'                      => ['', '', 'web', '', []],
            'versions not offered here'        => ['GNV', 'HCSB-ADM', 'web', '', ['GNV', 'HCSB-ADM']],
            'lowercase'                        => ['esv', 'esv-aml', 'esv', 'esv', []],
        ];
    }

    /**
     * Versions map to this site's codes, or its default.
     *
     * @param   string        $bible     3.x's Bible version
     * @param   string        $audio     3.x's audio version
     * @param   string        $toBible   The Bible version expected
     * @param   string        $toAudio   The audio version expected
     * @param   list<string>  $reported  The versions expected to be reported as not offered
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[DataProvider('versions')]
    #[TestDox('3.x\'s Bible and audio versions become this site\'s: $_dataName')]
    public function testVersions(string $bible, string $audio, string $toBible, string $toAudio, array $reported): void
    {
        $report = new LegacyImportReport();
        $row    = ['bibleversion' => $bible, 'audioversion' => $audio] + self::subscriber(1, 10, 'comp');

        $add = LegacyMapper::subscribers([$row], [], ['comp' => 3], [], [10], self::VERSIONS, 'web', $report);

        $this->assertSame([$toBible, $toAudio], [$add[0]['bible_version'], $add[0]['audio_version']]);
        $this->assertSame($reported, $report->versionsNotOffered);
    }

    /**
     * The rest of a subscriber's settings.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('A subscriber keeps email, plan view, start date and offset; an empty 3.x start date becomes none')]
    public function testSubscriberSettings(): void
    {
        $report = new LegacyImportReport();
        $rows   = [
            ['email' => '1', 'planview' => '2', 'startdate' => '2026-03-01', 'dateoffset' => '-3', 'pbversion' => 'WEB'] + self::subscriber(1, 10, 'comp'),
            ['email' => '0', 'planview' => '7', 'startdate' => '0000-00-00', 'dateoffset' => '0', 'pbversion' => '0'] + self::subscriber(2, 11, 'comp'),
        ];

        $add = LegacyMapper::subscribers($rows, [], ['comp' => 3], [], [10, 11], self::VERSIONS, 'kjv', $report);

        $this->assertSame(
            ['email' => 1, 'plan_view' => 2, 'start_date' => '2026-03-01', 'date_offset' => -3],
            array_intersect_key($add[0], array_flip(['email', 'plan_view', 'start_date', 'date_offset']))
        );
        $this->assertSame(
            ['email' => 0, 'plan_view' => 0, 'start_date' => null, 'date_offset' => 0],
            array_intersect_key($add[1], array_flip(['email', 'plan_view', 'start_date', 'date_offset']))
        );
        $this->assertSame(1, $report->parallelVersions);
    }

    /**
     * A 3.x plan row, placed by its id.
     *
     * @param   int     $id           Its id
     * @param   string  $code         Its code, 3.x's `name`
     * @param   string  $description  Its displayed name
     * @param   int     $newtest      Its testament: 0 the whole Bible, 1 the New, 2 the Old
     *
     * @return  array<string, int|string>
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function plan(int $id, string $code, string $description, int $newtest = 0): array
    {
        return [
            'id'               => $id,
            'name'             => $code,
            'description'      => $description,
            'message'          => 'Welcome',
            'audio'            => 0,
            'newtest'          => $newtest,
            'published'        => 1,
            'checked_out_time' => '0000-00-00 00:00:00',
            'checked_out'      => 42,
            'ordering'         => $id,
        ];
    }

    /**
     * A 3.x reading row.
     *
     * @param   int     $id        Its id
     * @param   string  $plan      Its plan's code
     * @param   string  $reading   The reading, in 3.x's form
     * @param   int     $ordering  Its day
     * @param   string  $figure    Its figure
     *
     * @return  array<string, int|string>
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function detail(int $id, string $plan, string $reading, int $ordering, string $figure = ''): array
    {
        return [
            'id'               => $id,
            'plan'             => $plan,
            'reading'          => $reading,
            'audio'            => '1,1,3',
            'figure'           => $figure,
            'descrip'          => 'note ' . $id,
            'checked_out_time' => '0000-00-00 00:00:00',
            'checked_out'      => 0,
            'ordering'         => $ordering,
        ];
    }

    /**
     * A 3.x link row.
     *
     * @param   int     $id        Its id, also its position
     * @param   string  $name      Its name
     * @param   string  $url       Its address
     * @param   string  $category  Its category, as typed
     * @param   int     $target    Its target
     *
     * @return  array<string, int|string>
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function link(int $id, string $name, string $url, string $category, int $target): array
    {
        return [
            'id'               => $id,
            'name'             => $name,
            'url'              => $url,
            'category'         => $category,
            'target'           => $target,
            'published'        => 1,
            'checked_out_time' => '0000-00-00 00:00:00',
            'checked_out'      => 0,
            'ordering'         => $id,
        ];
    }

    /**
     * A 3.x subscriber row.
     *
     * @param   int     $id      Its id
     * @param   int     $userId  The user
     * @param   string  $plan    The plan's code
     *
     * @return  array<string, int|string>
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function subscriber(int $id, int $userId, string $plan): array
    {
        return [
            'id'           => $id,
            'userid'       => $userId,
            'bibleplan'    => $plan,
            'bibleversion' => 'NLT',
            'pbversion'    => '',
            'audioversion' => '0',
            'email'        => 0,
            'planview'     => 0,
            'readstate'    => 0,
            'startdate'    => '0000-00-00',
            'dateoffset'   => 0,
        ];
    }
}
