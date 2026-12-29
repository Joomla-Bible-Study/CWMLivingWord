<?php

/**
 * @package    Cwmreadingplans.Admin
 * @copyright  (C) 2026 CWM Team All rights reserved
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 * @link       https://www.christianwebministries.org
 */

namespace CWM\Component\Cwmreadingplans\Administrator\Controller;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;

// phpcs:enable PSR1.Files.SideEffects

use CWM\Component\Cwmreadingplans\Administrator\Helper\CwmbackupHelper;
use CWM\Component\Cwmreadingplans\Administrator\Helper\CwmcsvimportHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\Database\DatabaseInterface;

/**
 * Database utilities controller (optimize, check, repair, backup)
 *
 * @since  5.0.0
 */
class CwmutilitiesController extends BaseController
{
    /**
     * CWM Reading Plans table names.
     *
     * @var string[]
     * @since 5.0.0
     */
    private const TABLES = [
        '#__cwmreadingplans_users',
        '#__cwmreadingplans_links',
        '#__cwmreadingplans_plans',
        '#__cwmreadingplans_plans_details',
        '#__cwmreadingplans_progress',
        '#__cwmreadingplans_groups',
        '#__cwmreadingplans_group_members',
    ];

    /**
     * Run a Utilities task, for a user with CWM Reading Plans's Configure permission
     * and a form token.
     *
     * Each task acts on every subscriber at once: Backup hands over their rows,
     * and the others change CWM Reading Plans's tables. So they need `core.admin` on
     * the component, not just access to it, and a POST carrying the form token.
     *
     * @param   string  $task  The task to run
     *
     * @return  mixed  What the task returns
     *
     * @throws  \RuntimeException  403 when the user may not configure CWM Reading Plans
     *
     * @since   5.8.2
     */
    #[\Override]
    public function execute($task): mixed
    {
        if (!$this->app->getIdentity()?->authorise('core.admin', 'com_cwmreadingplans')) {
            throw new \RuntimeException(Text::_('JLIB_APPLICATION_ERROR_ACCESS_FORBIDDEN'), 403);
        }

        $this->checkToken();

        return parent::execute($task);
    }

    /**
     * Optimize all CWM Reading Plans database tables.
     *
     * @return  void
     *
     * @since   5.0.0
     */
    public function optimize(): void
    {
        $this->runTableCommand('OPTIMIZE TABLE', 'COM_CWMREADINGPLANS_TABLES_OPTIMIZED');
    }

    /**
     * Check all CWM Reading Plans database tables.
     *
     * @return  void
     *
     * @since   5.0.0
     */
    public function check(): void
    {
        $this->runTableCommand('CHECK TABLE', 'COM_CWMREADINGPLANS_TABLES_CHECKED');
    }

    /**
     * Repair all CWM Reading Plans database tables.
     *
     * @return  void
     *
     * @since   5.0.0
     */
    public function repair(): void
    {
        $this->runTableCommand('REPAIR TABLE', 'COM_CWMREADINGPLANS_TABLES_REPAIRED');
    }

    /**
     * Backup all CWM Reading Plans tables to SQL file download.
     *
     * @return  void
     *
     * @throws \Exception
     * @since   5.0.0
     */
    public function backup(): void
    {
        $app = $this->app;
        $db  = Factory::getContainer()->get(DatabaseInterface::class);

        $output   = "-- CWM Reading Plans Database Backup\n";
        $output .= "-- Date: " . date('Y-m-d H:i:s') . "\n\n";

        foreach (self::TABLES as $table) {
            $realTable = str_replace('#__', $app->get('dbprefix'), $table);

            // Get CREATE TABLE statement
            $db->setQuery('SHOW CREATE TABLE ' . $db->quoteName($realTable));
            $createRow = $db->loadRow();

            if ($createRow) {
                $output .= "DROP TABLE IF EXISTS " . $db->quoteName($realTable) . ";\n";
                $output .= $createRow[1] . ";\n\n";
            }

            // Get all rows
            $db->setQuery('SELECT * FROM ' . $db->quoteName($realTable));
            $rows = $db->loadAssocList();

            foreach ($rows as $row) {
                $values = CwmbackupHelper::rowValues($table, $row, [$db, 'quote']);

                $output .= 'INSERT INTO ' . $db->quoteName($realTable) . ' VALUES (' . implode(', ', $values) . ");\n";
            }

            $output .= "\n";
        }

        $filename = 'cwmreadingplans_backup_' . date('Y-m-d_His') . '.sql';

        $app->setHeader('Content-Type', 'application/sql');
        $app->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"');
        $app->setHeader('Content-Length', \strlen($output));
        $app->sendHeaders();

        echo $output;

        $app->close();
    }

    /**
     * Import reading plan details from CSV upload.
     *
     * CSV format: day_number, reading, audio_url, description
     * Supports both replace and append modes.
     *
     * @return  void
     *
     * @since   5.8.0
     */
    public function csvimport(): void
    {
        Session::checkToken() or die(Text::_('JINVALID_TOKEN'));

        $app    = $this->app;
        $db     = Factory::getContainer()->get(DatabaseInterface::class);
        $planId = $this->input->getInt('plan_id', 0);
        $mode   = $this->input->getCmd('import_mode', 'append');

        if ($planId <= 0) {
            $app->enqueueMessage(Text::_('COM_CWMREADINGPLANS_CSV_NO_PLAN'), 'error');
            $this->setRedirect(Route::_('index.php?option=com_cwmreadingplans&view=cwmutilities', false));

            return;
        }

        $file = $this->input->files->get('csv_file');

        if (empty($file) || empty($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
            $app->enqueueMessage(Text::_('COM_CWMREADINGPLANS_CSV_NO_FILE'), 'error');
            $this->setRedirect(Route::_('index.php?option=com_cwmreadingplans&view=cwmutilities', false));

            return;
        }

        $handle = fopen($file['tmp_name'], 'r');

        if (!$handle) {
            $app->enqueueMessage(Text::_('COM_CWMREADINGPLANS_CSV_READ_ERROR'), 'error');
            $this->setRedirect(Route::_('index.php?option=com_cwmreadingplans&view=cwmutilities', false));

            return;
        }

        // If replace mode, delete existing readings
        if ($mode === 'replace') {
            $query = $db->getQuery(true)
                ->delete($db->quoteName('#__cwmreadingplans_plans_details'))
                ->where($db->quoteName('plan_id') . ' = ' . $planId);
            $db->setQuery($query);
            $db->execute();

            $ordering = 1;
        } else {
            // Append: start after the last existing ordering
            $query = $db->getQuery(true)
                ->select('MAX(' . $db->quoteName('ordering') . ')')
                ->from($db->quoteName('#__cwmreadingplans_plans_details'))
                ->where($db->quoteName('plan_id') . ' = ' . $planId);
            $db->setQuery($query);
            $ordering = (int) $db->loadResult() + 1;
        }

        $imported = 0;
        $errors   = 0;
        $lineNum  = 0;

        try {
            $db->transactionStart();

            foreach (CwmcsvimportHelper::rows($handle) as $row) {
                $lineNum++;

                // Skip header row if present
                if ($lineNum === 1 && isset($row[0]) && strtolower(trim($row[0])) === 'day_number') {
                    continue;
                }

                // Minimum: reading reference in column index 1 (or 0 if no day_number)
                $reading = trim($row[1] ?? $row[0] ?? '');

                if (empty($reading)) {
                    $errors++;

                    continue;
                }

                $audio   = trim($row[2] ?? '');
                $descrip = trim($row[3] ?? '');

                $record = (object) [
                    'plan_id'  => $planId,
                    'ordering' => $ordering,
                    'reading'  => $reading,
                    'audio'    => $audio,
                    'descrip'  => $descrip,
                ];

                $db->insertObject('#__cwmreadingplans_plans_details', $record);
                $imported++;
                $ordering++;
            }

            $db->transactionCommit();
        } catch (\RuntimeException $e) {
            $db->transactionRollback();
            $errors++;
        }

        fclose($handle);

        $app->enqueueMessage(Text::sprintf('COM_CWMREADINGPLANS_CSV_RESULT', $imported, $errors));
        $this->setRedirect(Route::_('index.php?option=com_cwmreadingplans&view=cwmutilities', false));
    }

    /**
     * Execute a table maintenance command and redirect.
     *
     * @param   string  $command  SQL command (OPTIMIZE TABLE, CHECK TABLE, etc.)
     * @param   string  $msgKey   Language key for success message
     *
     * @return  void
     *
     * @since   5.0.0
     */
    private function runTableCommand(string $command, string $msgKey): void
    {
        $app = $this->app;
        $db  = Factory::getContainer()->get(DatabaseInterface::class);

        $tableList = [];

        foreach (self::TABLES as $table) {
            $tableList[] = $db->quoteName(str_replace('#__', $app->get('dbprefix'), $table));
        }

        // Maintenance commands cannot use prepared statements
        $db->getConnection()->query($command . ' ' . implode(', ', $tableList));

        $app->enqueueMessage(Text::_($msgKey));
        $this->setRedirect(Route::_('index.php?option=com_cwmreadingplans&view=cwmutilities', false));
    }
}
