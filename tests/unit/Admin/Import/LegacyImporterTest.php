<?php

/**
 * Based on LivingWord by Mike Leeper (MLWebTechnologies), Copyright (C) 2008-2014.
 *
 * @package    Livingword.Tests
 * @copyright  (C) 2026 CWM Team All rights reserved
 * @license    GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace CWM\Component\Livingword\Tests\Admin\Import;

use CWM\Component\Livingword\Administrator\Import\LegacyImporter;
use CWM\Component\Livingword\Administrator\Import\LegacyImportReport;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * The import from LivingWord 3.x, run against a database.
 *
 * The site's tables are built from this version's install SQL and the 3.x
 * ones from 3.x's, with their columns, NOT NULL rules, defaults and unique
 * keys, so a write the site would refuse fails here too. The site starts as a
 * new install does, and the 3.x tables hold 3.x's stock plans and links plus
 * a few custom rows.
 *
 * @since  __DEPLOY_VERSION__
 */
class LegacyImporterTest extends TestCase
{
    /**
     * The repository root.
     *
     * @var    string
     * @since  __DEPLOY_VERSION__
     */
    private const ROOT = __DIR__ . '/../../../..';

    /**
     * The Bible versions the site offers.
     *
     * @var    list<string>
     * @since  __DEPLOY_VERSION__
     */
    private const VERSIONS = ['kjv', 'nkjv', 'niv', 'esv', 'nlt', 'nasb', 'amp', 'csb', 'web', 'msg'];

    /**
     * The tables the import writes to.
     *
     * @var    list<string>
     * @since  __DEPLOY_VERSION__
     */
    private const TARGETS = ['#__livingword_plans', '#__livingword_plans_details', '#__livingword_links', '#__livingword_users'];

    /**
     * The database.
     *
     * @var    SqliteDatabase
     * @since  __DEPLOY_VERSION__
     */
    private SqliteDatabase $db;

    /**
     * Each link category title the import asked for, in order.
     *
     * @var    list<string>
     * @since  __DEPLOY_VERSION__
     */
    private array $categoriesAsked = [];

    /**
     * Build the site and 3.x tables.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[\Override]
    protected function setUp(): void
    {
        $install = self::file('/admin/sql/install.mysql.utf8.sql');
        $legacy  = self::file('/tests/fixtures/livingword-3.0-install.sql');

        $this->db = SqliteDatabase::open();

        foreach (self::TARGETS as $table) {
            $this->db->run(...MysqlDump::sqlite($install, $table, $table));
        }

        foreach (LegacyImporter::SOURCES as $table => $renamed) {
            $this->db->run(...MysqlDump::sqlite($legacy, $table, $renamed));
        }

        $this->db->run('CREATE TABLE `#__users` (`id` INTEGER PRIMARY KEY, `name` TEXT NOT NULL)');

        // The site as a new install leaves it.
        foreach (['#__livingword_plans', '#__livingword_plans_details', '#__livingword_links'] as $table) {
            $this->db->add($table, MysqlDump::rows($install, $table));
        }

        // 3.x's stock rows. 3.x wrote NULL into NOT NULL columns, which MySQL
        // turned into their defaults; leaving them out does the same here.
        foreach (['#__livingword_plans', '#__livingword_plans_details', '#__livingword_links'] as $table) {
            $rows = array_map(static fn (array $row): array => array_filter($row, static fn ($value): bool => $value !== null), MysqlDump::rows($legacy, $table));
            $this->db->add(LegacyImporter::SOURCES[$table], $rows);
        }
    }

    /**
     * 3.x's stock plans are this version's, so they are matched and none of
     * their readings is added; a custom plan comes over with its readings.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('3.x\'s stock plans match the seeded ones and gain no readings; a custom plan comes with its readings in day order')]
    public function testPlans(): void
    {
        $this->addCustomPlans();
        $stockReadings = \count($this->db->all('#__livingword_plans_details'));

        $report = $this->import();

        $this->assertSame(['ttb-2', 'salmos-y-proverbios'], $report->plansCreated);
        $this->assertSame(['newtest', 'comp', 'ttb', 'bio', 'surv', 'chron', 'ontp', 'oldtest'], $report->plansMatched);
        $this->assertSame(2, $report->orphanReadings, '3.x\'s two stock readings with no plan');
        $this->assertSame([99], $report->unknownBooks);
        $this->assertSame(1, $report->figures);

        $plans = array_column($this->db->all('#__livingword_plans'), null, 'alias');
        $this->assertSame('Through the Gospels', $plans['ttb-2']['title']);
        $this->assertSame('Lectura diaria: Salmos y Proverbios ✓', $plans['salmos-y-proverbios']['title']);
        $this->assertSame(['', 'Start here.', 1, 1, 'annual', null], [
            $plans['ttb-2']['description'], $plans['ttb-2']['message'], $plans['ttb-2']['audio'],
            $plans['ttb-2']['testament'], $plans['ttb-2']['duration_type'], $plans['ttb-2']['total_days'],
        ]);

        $readings = [];

        foreach ($this->db->all('#__livingword_plans_details') as $row) {
            $readings[$row['plan_id']][] = [$row['ordering'], $row['reading'], $row['audio'], $row['descrip']];
        }

        $this->assertSame(
            [[1, 'Matthew 1-4', '', 'The King'], [2, 'Mark 1-3; Luke 1', '', ''], [3, 'LWBIBLEBOOK99 1', '', '']],
            $readings[$plans['ttb-2']['id']]
        );
        $this->assertSame([[1, 'Psalm 1; Proverbs 1', '', 'Día uno']], $readings[$plans['salmos-y-proverbios']['id']]);
        $this->assertSame($stockReadings + 4, \count($this->db->all('#__livingword_plans_details')), 'Only the custom plans\' readings were added');
        $this->assertSame(4, $report->readings);
    }

    /**
     * 3.x's links come over in categories named as 3.x's, except those whose
     * address the site already has.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('3.x\'s links come over in categories named as its own, except the two the site already seeds on https')]
    public function testLinks(): void
    {
        $seeded = \count($this->db->all('#__livingword_links'));

        $report = $this->import();

        $this->assertSame(9, $report->links);
        $this->assertSame(2, $report->linksSkipped, 'Bible For Children and Keys for Kids are seeded on https');

        $added = \array_slice($this->db->all('#__livingword_links'), $seeded);
        $this->assertSame('Bible Study Forum', $added[0]['name']);
        $this->assertSame('http://www.studybibleforum.com', $added[0]['url']);
        $this->assertSame([2, 1, 1], [$added[0]['target'], $added[0]['published'], $added[0]['ordering']]);
        $this->assertSame('Children\'s Bible Studies', $added[7]['name'], 'Read with 3.x\'s backslash escape');
        $this->assertSame([101, 101, 101, 101, 102, 102, 102, 103, 103], array_column($added, 'catid'));
        $this->assertSame(
            ['Bible Study', 'Bible Study', 'Bible Study', 'Bible Study', 'For Teens', 'For Teens', 'For Teens', 'Just For Kids', 'Just For Kids'],
            $this->categoriesAsked
        );
    }

    /**
     * 3.x's subscribers come over once per user, with their settings mapped.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('3.x\'s subscribers with an account here come over with their plan, versions and dates; others are counted')]
    public function testSubscribers(): void
    {
        $this->addCustomPlans();
        $this->db->add('#__users', [['id' => 10, 'name' => 'A'], ['id' => 11, 'name' => 'B'], ['id' => 12, 'name' => 'C'], ['id' => 14, 'name' => 'D']]);
        $this->db->add('#__livingword_users', [['user_id' => 12, 'plan_id' => 1, 'bible_version' => 'esv']]);
        $this->db->add('#__livingword3', [
            self::subscriber(10, 'comp', 'NLT', '0', '0000-00-00', 0),
            ['pbversion' => 'WEB', 'planview' => 2, 'email' => 1] + self::subscriber(11, 'TTB-2', 'KJV-AMM', 'NIV-AD', '2026-03-01', 2),
            self::subscriber(12, 'comp', 'NIV', '0', '0000-00-00', 0),
            self::subscriber(13, 'comp', 'NIV', '0', '0000-00-00', 0),
            self::subscriber(14, 'retired', 'GNV', '0', '2026-02-30', 0),
        ]);

        $report = $this->import();

        $this->assertSame([3, 1, 1, 1], [$report->subscribers, $report->subscribersSkipped, $report->subscribersWithoutUser, $report->subscribersWithoutPlan]);
        $this->assertSame(['GNV'], $report->versionsNotOffered);
        $this->assertSame(1, $report->parallelVersions);

        $plans = array_column($this->db->all('#__livingword_plans'), 'id', 'alias');
        $users = array_column($this->db->all('#__livingword_users'), null, 'user_id');

        $this->assertSame('esv', $users[12]['bible_version'], 'A subscriber already here keeps their settings');

        $columns = ['plan_id', 'bible_version', 'audio_version', 'email', 'plan_view', 'start_date', 'date_offset', 'unsubscribe_token'];
        $pick    = static fn (array $row): array => array_map(static fn (string $column): mixed => $row[$column], $columns);

        $this->assertSame([$plans['comp'], 'nlt', '', 0, 0, null, 0, null], $pick($users[10]));
        $this->assertSame([$plans['ttb-2'], 'kjv', 'niv', 1, 2, '2026-03-01', 2, null], $pick($users[11]));
        $this->assertSame([0, 'web', '', 0, 0, null, 0, null], $pick($users[14]));
    }

    /**
     * A second run finds everything already here and changes nothing.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('Running the import again changes nothing')]
    public function testRunningAgainChangesNothing(): void
    {
        $this->addCustomPlans();
        $this->db->add('#__users', [['id' => 10, 'name' => 'A']]);
        $this->db->add('#__livingword3', [self::subscriber(10, 'ttb-2', 'NLT', '0', '0000-00-00', 0)]);

        $this->import();
        $after = $this->snapshot();

        $again = $this->import();

        $this->assertSame($after, $this->snapshot());
        $this->assertSame([], $again->plansCreated);
        $this->assertCount(10, $again->plansMatched);
        $this->assertSame([0, 0, 11, 0, 1], [$again->readings, $again->links, $again->linksSkipped, $again->subscribers, $again->subscribersSkipped]);
    }

    /**
     * Without the plan details table, no plan is created, so none is left
     * without readings; subscribers still find the plans already here.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('Without 3.x\'s plan details, no plan is created, and subscribers still find the stock plans')]
    public function testPlansNeedTheirReadings(): void
    {
        $this->addCustomPlans();
        $this->db->run('DROP TABLE `#__livingword3_plans_details`');
        $this->db->add('#__users', [['id' => 10, 'name' => 'A']]);
        $this->db->add('#__livingword3', [self::subscriber(10, 'chron', 'NLT', '0', '0000-00-00', 0)]);

        $report = $this->import();

        $this->assertSame([], $report->plansCreated);
        $this->assertSame(['#__livingword3_plans', '#__livingword3_links', '#__livingword3'], $report->tables);
        $this->assertSame(
            array_column($this->db->all('#__livingword_plans'), 'id', 'alias')['chron'],
            $this->db->all('#__livingword_users')[0]['plan_id']
        );
    }

    /**
     * A table renamed to a 3.x name but in this version's shape isn't read.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('A table of this version\'s, renamed to a 3.x name, is not read as 3.x\'s')]
    public function testOnlyTablesIn3xShapeAreRead(): void
    {
        $this->db->run('DROP TABLE `#__livingword3_links`');
        $this->db->run(...MysqlDump::sqlite(self::file('/admin/sql/install.mysql.utf8.sql'), '#__livingword_links', '#__livingword3_links'));

        $this->assertSame(
            ['#__livingword3_plans', '#__livingword3_plans_details', '#__livingword3'],
            LegacyImporter::sourceTables($this->db)
        );
    }

    /**
     * Add custom 3.x plans: one whose code and readings use more than one case,
     * and one with a non-ASCII title and a code with spaces.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    private function addCustomPlans(): void
    {
        $this->db->add('#__livingword3_plans', [
            ['id' => 20, 'name' => 'TTB-2', 'description' => 'Through the Gospels', 'message' => 'Start here.', 'audio' => 1, 'newtest' => 1, 'published' => 1, 'ordering' => 9],
            ['id' => 21, 'name' => 'Salmos y Proverbios', 'description' => 'Lectura diaria: Salmos y Proverbios ✓', 'message' => '', 'audio' => 0, 'newtest' => 0, 'published' => 0, 'ordering' => 10],
        ]);

        $this->db->add('#__livingword3_plans_details', [
            ['plan' => 'ttb-2', 'reading' => 'LWBIBLEBOOK99 1', 'audio' => '99,1,1', 'figure' => '', 'descrip' => '', 'ordering' => 3],
            ['plan' => 'ttb-2', 'reading' => 'LWBIBLEBOOK48 1-3;LWBIBLEBOOK49 1', 'audio' => '48,1,3', 'figure' => 'map.jpg', 'descrip' => '', 'ordering' => 2],
            ['plan' => 'TTB-2', 'reading' => 'LWBIBLEBOOK47 1-4', 'audio' => '47,1,4', 'figure' => '', 'descrip' => 'The King', 'ordering' => 1],
            ['plan' => 'salmos y proverbios', 'reading' => 'LWBIBLEBOOK23 1;LWBIBLEBOOK24 1', 'audio' => '', 'figure' => '', 'descrip' => 'Día uno', 'ordering' => 1],
        ]);
    }

    /**
     * Run the import, with a category lookup that knows 3.x's stock categories.
     *
     * @return  LegacyImportReport
     *
     * @since   __DEPLOY_VERSION__
     */
    private function import(): LegacyImportReport
    {
        $categoryId = function (string $title): int {
            $this->categoriesAsked[] = $title;

            return self::categoryIds()[$title] ?? 0;
        };

        return (new LegacyImporter($this->db, $categoryId, self::VERSIONS, 'web'))->run();
    }

    /**
     * The category id the lookup gives each of 3.x's stock link categories.
     *
     * @return  array<string, int>
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function categoryIds(): array
    {
        return ['Bible Study' => 101, 'For Teens' => 102, 'Just For Kids' => 103];
    }

    /**
     * Every row the import could have written.
     *
     * @return  array<string, list<array<string, mixed>>>
     *
     * @since   __DEPLOY_VERSION__
     */
    private function snapshot(): array
    {
        $rows = [];

        foreach (self::TARGETS as $table) {
            $rows[$table] = $this->db->all($table);
        }

        return $rows;
    }

    /**
     * A 3.x subscriber row.
     *
     * @param   int     $userId  The user
     * @param   string  $plan    The plan's code
     * @param   string  $bible   The Bible version
     * @param   string  $audio   The audio version
     * @param   string  $start   The start date
     * @param   int     $offset  The day offset
     *
     * @return  array<string, int|string>
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function subscriber(int $userId, string $plan, string $bible, string $audio, string $start, int $offset): array
    {
        return [
            'userid'       => $userId,
            'bibleplan'    => $plan,
            'bibleversion' => $bible,
            'pbversion'    => '',
            'audioversion' => $audio,
            'email'        => 0,
            'planview'     => 0,
            'readstate'    => 0,
            'startdate'    => $start,
            'dateoffset'   => $offset,
        ];
    }

    /**
     * A repository file's contents.
     *
     * @param   string  $path  The path from the repository root
     *
     * @return  string
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function file(string $path): string
    {
        return (string) file_get_contents(self::ROOT . $path);
    }
}
