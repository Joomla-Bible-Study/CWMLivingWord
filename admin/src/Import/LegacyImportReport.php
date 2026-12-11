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
 * What an import from LivingWord 3.x brought over, what it left alone, and
 * what had no counterpart.
 *
 * @since  5.9.0
 */
final class LegacyImportReport
{
    /**
     * The renamed 3.x tables the import found, with the `#__` prefix.
     *
     * @var    list<string>
     * @since  5.9.0
     */
    public array $tables = [];

    /**
     * Aliases of the plans the import created.
     *
     * @var    list<string>
     * @since  5.9.0
     */
    public array $plansCreated = [];

    /**
     * Aliases of 3.x plans that were already here, whose readings were left as
     * they are.
     *
     * @var    list<string>
     * @since  5.9.0
     */
    public array $plansMatched = [];

    /**
     * Readings imported into the plans the import created.
     *
     * @var    int
     * @since  5.9.0
     */
    public int $readings = 0;

    /**
     * 3.x readings whose plan code names no 3.x plan, which 3.x never showed.
     *
     * @var    int
     * @since  5.9.0
     */
    public int $orphanReadings = 0;

    /**
     * Book numbers 3.x never had, found in readings that were kept as written.
     *
     * @var    list<int>
     * @since  5.9.0
     */
    public array $unknownBooks = [];

    /**
     * Imported readings whose 3.x figure had content, which has no counterpart.
     *
     * @var    int
     * @since  5.9.0
     */
    public int $figures = 0;

    /**
     * Links imported.
     *
     * @var    int
     * @since  5.9.0
     */
    public int $links = 0;

    /**
     * 3.x links skipped because their address is already here, or they have none.
     *
     * @var    int
     * @since  5.9.0
     */
    public int $linksSkipped = 0;

    /**
     * Subscribers imported.
     *
     * @var    int
     * @since  5.9.0
     */
    public int $subscribers = 0;

    /**
     * 3.x subscribers skipped because they already have settings here.
     *
     * @var    int
     * @since  5.9.0
     */
    public int $subscribersSkipped = 0;

    /**
     * 3.x subscribers skipped because their user account isn't on this site.
     *
     * @var    int
     * @since  5.9.0
     */
    public int $subscribersWithoutUser = 0;

    /**
     * Subscribers imported without a plan, their 3.x plan not being found.
     *
     * @var    int
     * @since  5.9.0
     */
    public int $subscribersWithoutPlan = 0;

    /**
     * 3.x Bible and audio versions this site doesn't offer, as 3.x wrote them.
     * Subscribers who chose one get the site's default instead.
     *
     * @var    list<string>
     * @since  5.9.0
     */
    public array $versionsNotOffered = [];

    /**
     * Subscribers whose 3.x parallel Bible version was set, which has no
     * counterpart.
     *
     * @var    int
     * @since  5.9.0
     */
    public int $parallelVersions = 0;
}
