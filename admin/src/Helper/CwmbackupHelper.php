<?php

/**
 * Based on LivingWord by Mike Leeper (MLWebTechnologies), Copyright (C) 2008-2014.
 *
 * @package    Livingword.Admin
 * @copyright  (C) 2026 CWM Team All rights reserved
 * @license    GNU General Public License version 3 or later; see LICENSE.txt
 * @link       https://www.christianwebministries.org
 */

namespace CWM\Component\Livingword\Administrator\Helper;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Builds the rows of the Utilities backup.
 *
 * @since  __DEPLOY_VERSION__
 */
final class CwmbackupHelper
{
    /**
     * Columns a backup writes as NULL.
     *
     * Each is a credential, not data: an emailed link carrying one unsubscribes
     * the subscriber or marks their readings complete, with no login. A backup
     * file is easy to hand around, so they stay out of it. LivingWord makes new
     * ones the next time it emails a subscriber who has none.
     *
     * @var    array<string, list<string>>
     * @since  __DEPLOY_VERSION__
     */
    public const array OMITTED = [
        '#__livingword_users' => ['unsubscribe_token', 'action_token'],
    ];

    /**
     * One row's values, as SQL literals for an INSERT.
     *
     * @param   string                    $table  The table, with the `#__` prefix
     * @param   array<string, mixed>      $row    The row, keyed by column
     * @param   callable(string): string  $quote  Quotes a string value for SQL
     *
     * @return  list<string>  The values in column order; NULL for a null or omitted column
     *
     * @since   __DEPLOY_VERSION__
     */
    public static function rowValues(string $table, array $row, callable $quote): array
    {
        $omitted = self::OMITTED[$table] ?? [];
        $values  = [];

        foreach ($row as $column => $value) {
            $values[] = $value === null || \in_array($column, $omitted, true) ? 'NULL' : $quote((string) $value);
        }

        return $values;
    }
}
