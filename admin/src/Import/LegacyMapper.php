<?php

/**
 * Based on LivingWord by Mike Leeper (MLWebTechnologies), Copyright (C) 2008-2014.
 *
 * @package    Livingword.Admin
 * @copyright  (C) 2026 CWM Team All rights reserved
 * @license    GNU General Public License version 3 or later; see LICENSE.txt
 * @link       https://www.christianwebministries.org
 */

namespace CWM\Component\Livingword\Administrator\Import;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Maps LivingWord 3.x rows onto this version's tables.
 *
 * Each method takes 3.x's rows and what this site already has, decides what
 * to add, and counts what it leaves out in the report. Nothing here touches
 * the database, so running the result twice adds nothing the second time:
 * plans are matched by alias, links by address and subscribers by user.
 *
 * @since  __DEPLOY_VERSION__
 */
final class LegacyMapper
{
    /**
     * The text version each 3.x audio version reads, from 3.x's own list.
     *
     * 3.x offered audio versions such as KJV-AMM, the King James Version read
     * by Max McLean, alongside the text versions, and a subscriber's Bible
     * version or audio version could be either.
     *
     * @var    array<string, string>
     * @since  __DEPLOY_VERSION__
     */
    public const array AUDIO_TEXT_VERSIONS = [
        'CCB-A'      => 'CCB',
        'CSBS-A'     => 'CSBS',
        'CSBT-A'     => 'CSBT',
        'ESV-AML'    => 'ESV',
        'ESV-AMM'    => 'ESV',
        'HCSB-ADM'   => 'HCSB',
        'KJV-AD'     => 'KJV',
        'KJV-AMM'    => 'KJV',
        'KJV-APM'    => 'KJV',
        'LBLA-ASM'   => 'LBLA',
        'LEB-AL'     => 'LEB',
        'NASB-ADM'   => 'NASB',
        'NIV-AD'     => 'NIV',
        'NIV-AGS'    => 'NIV',
        'NIV-AMM'    => 'NIV',
        'NVI-ARC'    => 'NVI',
        'REIMER-AER' => 'NDS',
        'SNT-AB'     => 'SNT',
    ];

    /**
     * The longest alias a plan may have.
     *
     * @var    int
     * @since  __DEPLOY_VERSION__
     */
    private const int ALIAS_LENGTH = 50;

    /**
     * How 3.x matched a plan code: trimmed and in any case, as its tables
     * compared text.
     *
     * Readings and subscribers name their plan by code, so both are matched to
     * a plan this way.
     *
     * @param   string  $code  A 3.x plan code, such as `newtest`
     *
     * @return  string  The code to match by
     *
     * @since   __DEPLOY_VERSION__
     */
    public static function codeKey(string $code): string
    {
        return mb_strtolower(trim($code));
    }

    /**
     * The alias a 3.x plan code becomes: lowercase letters and digits joined by
     * hyphens, at most 50 characters.
     *
     * 3.x's own codes, such as `newtest`, come through unchanged, so its stock
     * plans find the ones this version seeds.
     *
     * @param   string  $code  A 3.x plan code
     *
     * @return  string  The alias, empty when the code has no letters or digits
     *
     * @since   __DEPLOY_VERSION__
     */
    public static function alias(string $code): string
    {
        $alias = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower(trim($code))), '-');

        return rtrim(substr($alias, 0, self::ALIAS_LENGTH), '-');
    }

    /**
     * How a link's address is compared: without its scheme, a leading `www.`,
     * a trailing slash or case.
     *
     * This version's stock links include 3.x ones moved to https, which
     * compare equal this way.
     *
     * @param   string  $url  The address
     *
     * @return  string  The address to compare by
     *
     * @since   __DEPLOY_VERSION__
     */
    public static function urlKey(string $url): string
    {
        $key = (string) preg_replace('#^[a-z][a-z0-9+.-]*://#', '', strtolower(trim($url)));

        return rtrim((string) preg_replace('#^www\.#', '', $key), '/');
    }

    /**
     * The plans to create from 3.x's, each with its readings.
     *
     * A 3.x plan whose alias is already here is matched, not created, and its
     * readings are left alone: 3.x's stock plans are this version's, day for
     * day, and a plan an earlier import created already has its readings.
     * Readings keep their days and come in day order, ties in 3.x's order,
     * because a day's reading is picked by its position.
     *
     * @param   list<array<string, mixed>>  $plans     3.x's plan rows
     * @param   list<array<string, mixed>>  $details   3.x's reading rows
     * @param   array<string, int>          $existing  This site's plan ids, by alias
     * @param   LegacyImportReport          $report    Takes the counts
     *
     * @return  array{create: list<array{plan: array<string, int|string>, readings: list<array<string, int|string>>}>, aliases: array<string, string>}
     *          The plans to create, and each 3.x plan's alias by its code key
     *
     * @since   __DEPLOY_VERSION__
     */
    public static function plans(array $plans, array $details, array $existing, LegacyImportReport $report): array
    {
        usort($plans, static fn (array $a, array $b): int => (int) $a['id'] <=> (int) $b['id']);
        usort(
            $details,
            static fn (array $a, array $b): int => [(int) $a['ordering'], (int) $a['id']] <=> [(int) $b['ordering'], (int) $b['id']]
        );

        $readings = [];

        foreach ($details as $detail) {
            $readings[self::codeKey((string) $detail['plan'])][] = $detail;
        }

        $create  = [];
        $aliases = [];

        foreach ($plans as $plan) {
            $code = self::codeKey((string) $plan['name']);

            // 3.x matched codes in any case, so a second plan with the same code
            // shared the first one's readings and was never a plan of its own.
            if ($code === '' || isset($aliases[$code])) {
                continue;
            }

            $alias          = self::alias((string) $plan['name']) ?: 'plan-' . (int) $plan['id'];
            $aliases[$code] = $alias;

            if (isset($existing[$alias]) || \in_array($alias, $report->plansCreated, true)) {
                $report->plansMatched[] = $alias;

                continue;
            }

            $rows = [];

            foreach ($readings[$code] ?? [] as $detail) {
                $converted = LegacyReadingConverter::convert((string) $detail['reading']);

                array_push($report->unknownBooks, ...$converted['unknownBooks']);

                if (trim((string) ($detail['figure'] ?? '')) !== '') {
                    $report->figures++;
                }

                // 3.x's audio column held book and chapter numbers for its own
                // player, not an address, so the reading uses the plan's audio.
                $rows[] = [
                    'ordering' => (int) $detail['ordering'],
                    'reading'  => $converted['reading'],
                    'audio'    => '',
                    'descrip'  => (string) $detail['descrip'],
                ];
            }

            // 3.x showed a plan's description as its name; it had no other.
            $title = trim((string) $plan['description']);

            $create[] = [
                'plan' => [
                    'alias'         => $alias,
                    'title'         => mb_substr($title !== '' ? $title : trim((string) $plan['name']), 0, 200),
                    'description'   => '',
                    'message'       => (string) $plan['message'],
                    'audio'         => (int) $plan['audio'] === 1 ? 1 : 0,
                    'testament'     => \in_array((int) $plan['newtest'], [0, 1, 2], true) ? (int) $plan['newtest'] : 0,
                    'duration_type' => 'annual',
                    'published'     => (int) $plan['published'],
                    'ordering'      => (int) $plan['ordering'],
                ],
                'readings' => $rows,
            ];

            $report->plansCreated[] = $alias;
            $report->readings += \count($rows);
        }

        foreach ($readings as $code => $rows) {
            if (!isset($aliases[$code])) {
                $report->orphanReadings += \count($rows);
            }
        }

        return ['create' => $create, 'aliases' => $aliases];
    }

    /**
     * The links to add from 3.x's, each with its 3.x category's title.
     *
     * A link whose address is already here is skipped, and so is one without
     * an address. 3.x's two new-window targets, with and without the browser's
     * navigation, both open a new window now.
     *
     * @param   list<array<string, mixed>>  $links     3.x's link rows
     * @param   list<string>                $existing  This site's link addresses
     * @param   LegacyImportReport          $report    Takes the counts
     *
     * @return  list<array{link: array<string, int|string>, category: string}>  The links to add, without a category id
     *
     * @since   __DEPLOY_VERSION__
     */
    public static function links(array $links, array $existing, LegacyImportReport $report): array
    {
        usort($links, static fn (array $a, array $b): int => (int) $a['id'] <=> (int) $b['id']);

        $seen = array_fill_keys(array_map(self::urlKey(...), $existing), true);
        $add  = [];

        foreach ($links as $link) {
            $url = trim((string) $link['url']);
            $key = self::urlKey($url);

            if ($key === '' || isset($seen[$key])) {
                $report->linksSkipped++;

                continue;
            }

            $seen[$key] = true;

            $add[] = [
                'link' => [
                    'name'      => mb_substr(trim((string) $link['name']), 0, 200),
                    'url'       => $url,
                    'target'    => (int) $link['target'] > 0 ? 2 : 0,
                    'published' => (int) $link['published'],
                    'ordering'  => (int) $link['ordering'],
                ],
                'category' => trim((string) $link['category']),
            ];

            $report->links++;
        }

        return $add;
    }

    /**
     * The subscribers to add from 3.x's.
     *
     * A subscriber is skipped when their user account isn't on this site, or
     * when they already have settings here, from LivingWord or an earlier
     * import. A Bible or audio version this site doesn't offer becomes its
     * default, and 3.x's empty start date becomes none, which counts the days
     * from 1 January as 3.x did.
     *
     * @param   list<array<string, mixed>>  $rows        3.x's subscriber rows
     * @param   array<string, string>       $aliases     Each 3.x plan's alias, by code key
     * @param   array<string, int>          $planIds     This site's plan ids, by alias
     * @param   list<int|string>            $subscribed  Users who already have settings here
     * @param   list<int|string>            $users       Users on this site
     * @param   list<string>                $versions    The Bible versions this site offers, in lowercase
     * @param   string                      $default     The site's default Bible version
     * @param   LegacyImportReport          $report      Takes the counts
     *
     * @return  list<array<string, int|string|null>>  The subscribers to add
     *
     * @since   __DEPLOY_VERSION__
     */
    public static function subscribers(
        array $rows,
        array $aliases,
        array $planIds,
        array $subscribed,
        array $users,
        array $versions,
        string $default,
        LegacyImportReport $report
    ): array {
        usort($rows, static fn (array $a, array $b): int => (int) $a['id'] <=> (int) $b['id']);

        $known = array_fill_keys(array_map('intval', $users), true);
        $taken = array_fill_keys(array_map('intval', $subscribed), true);
        $add   = [];

        foreach ($rows as $row) {
            $userId = (int) $row['userid'];

            if (!isset($known[$userId])) {
                $report->subscribersWithoutUser++;

                continue;
            }

            if (isset($taken[$userId])) {
                $report->subscribersSkipped++;

                continue;
            }

            $taken[$userId] = true;

            $code   = (string) $row['bibleplan'];
            $planId = $planIds[$aliases[self::codeKey($code)] ?? self::alias($code)] ?? 0;

            if ($planId === 0) {
                $report->subscribersWithoutPlan++;
            }

            if (!self::isUnset((string) ($row['pbversion'] ?? ''))) {
                $report->parallelVersions++;
            }

            $add[] = [
                'user_id'       => $userId,
                'plan_id'       => $planId,
                'bible_version' => self::version((string) $row['bibleversion'], $versions, $report) ?? $default,
                'audio_version' => self::version((string) $row['audioversion'], $versions, $report) ?? '',
                'email'         => (int) $row['email'] === 0 ? 0 : 1,
                'plan_view'     => \in_array((int) $row['planview'], [0, 1, 2], true) ? (int) $row['planview'] : 0,
                'start_date'    => self::date((string) $row['startdate']),
                'date_offset'   => (int) $row['dateoffset'],
            ];

            $report->subscribers++;
        }

        return $add;
    }

    /**
     * Whether a 3.x setting was left unchosen. Its lists offered `0` for none.
     *
     * @param   string  $value  The setting
     *
     * @return  bool
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function isUnset(string $value): bool
    {
        return \in_array(trim($value), ['', '0'], true);
    }

    /**
     * This site's code for a 3.x Bible or audio version.
     *
     * @param   string              $code      The 3.x version, such as `NLT` or `KJV-AMM`
     * @param   list<string>        $versions  The versions this site offers, in lowercase
     * @param   LegacyImportReport  $report    Takes a version this site doesn't offer
     *
     * @return  string|null  The code, or null when none was chosen or it isn't offered
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function version(string $code, array $versions, LegacyImportReport $report): ?string
    {
        if (self::isUnset($code)) {
            return null;
        }

        $code = strtoupper(trim($code));
        $text = strtolower(self::AUDIO_TEXT_VERSIONS[$code] ?? $code);

        if (\in_array($text, $versions, true)) {
            return $text;
        }

        if (!\in_array($code, $report->versionsNotOffered, true)) {
            $report->versionsNotOffered[] = $code;
        }

        return null;
    }

    /**
     * A 3.x start date, or null for none.
     *
     * @param   string  $date  The date, `0000-00-00` when none was set
     *
     * @return  string|null  The date as Y-m-d
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function date(string $date): ?string
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', trim($date), $match)
            || !checkdate((int) $match[2], (int) $match[3], (int) $match[1])
        ) {
            return null;
        }

        return $match[0];
    }
}
