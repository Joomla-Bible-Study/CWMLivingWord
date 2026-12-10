<?php

/**
 * Based on LivingWord by Mike Leeper (MLWebTechnologies), Copyright (C) 2008-2014.
 *
 * @package    Livingword.Tests
 * @copyright  (C) 2026 CWM Team All rights reserved
 * @license    GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace CWM\Component\Livingword\Tests\Admin\Controller;

use CWM\Component\Livingword\Administrator\Controller\CwmutilitiesController;
use CWM\Component\Livingword\Administrator\Helper\CwmbackupHelper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

// The CMS isn't installed for unit tests. These stand-ins give the controller
// a parent whose execute() records the task instead of running it, so the
// gate in front of it can be tested on its own.
if (!class_exists(\Joomla\CMS\MVC\Controller\BaseController::class)) {
    require_once __DIR__ . '/../../Stubs/BaseController.php';
}

if (!class_exists(\Joomla\CMS\Language\Text::class)) {
    require_once __DIR__ . '/../../Stubs/Text.php';
}

/**
 * Who may run the Utilities tasks.
 *
 * Backup hands over every subscriber's row, email-link tokens once included,
 * and the others change LivingWord's tables. So each task needs LivingWord's
 * Configure permission and a POST carrying the form token, checked before the
 * task runs.
 *
 * @since  __DEPLOY_VERSION__
 */
class CwmutilitiesControllerTest extends TestCase
{
    /**
     * Every Utilities task.
     *
     * @return  array<string, array{0: string}>
     *
     * @since   __DEPLOY_VERSION__
     */
    public static function tasks(): array
    {
        return [
            'optimize'  => ['optimize'],
            'check'     => ['check'],
            'repair'    => ['repair'],
            'backup'    => ['backup'],
            'csvimport' => ['csvimport'],
            'import3x'  => ['import3x'],
        ];
    }

    /**
     * A user without Configure permission is refused before the token is
     * looked at or the task runs.
     *
     * @param   string  $task  The task requested
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[DataProvider('tasks')]
    #[TestDox('A user who may only open LivingWord is refused: $task')]
    public function testUserWithoutConfigurePermissionIsRefused(string $task): void
    {
        [$controller, $identity] = self::controller(false);

        try {
            $controller->execute($task);
            $this->fail($task . ' ran for a user without core.admin');
        } catch (\RuntimeException $e) {
            $this->assertSame(403, $e->getCode());
        }

        $this->assertSame([], $controller->ran, 'The task must not run');
        $this->assertSame(0, $controller->tokenChecks, 'Permission is checked first');
        $this->assertSame([['core.admin', 'com_livingword']], $identity->asked);
    }

    /**
     * A request without the form token stops before the task.
     *
     * @param   string  $task  The task requested
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[DataProvider('tasks')]
    #[TestDox('A request without the form token is stopped: $task')]
    public function testMissingTokenStopsTheTask(string $task): void
    {
        [$controller]           = self::controller(true);
        $controller->tokenValid = false;

        try {
            $controller->execute($task);
            $this->fail($task . ' ran without a valid token');
        } catch (\RuntimeException $e) {
            $this->assertSame('JINVALID_TOKEN_NOTICE', $e->getMessage());
        }

        $this->assertSame([], $controller->ran);
    }

    /**
     * A user with Configure permission and the token reaches the task.
     *
     * @param   string  $task  The task requested
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[DataProvider('tasks')]
    #[TestDox('A user who may configure LivingWord, with the token, reaches the task: $task')]
    public function testConfigureUserWithTokenRunsTheTask(string $task): void
    {
        [$controller] = self::controller(true);

        $this->assertTrue($controller->execute($task));
        $this->assertSame([$task], $controller->ran);
        $this->assertSame(1, $controller->tokenChecks, 'The token is checked once, by the gate');
    }

    /**
     * Backups write subscribers' email-link tokens as NULL and keep the rest.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('A backup writes subscribers\' email-link tokens as NULL and keeps every other value')]
    public function testBackupLeavesTheTokensOut(): void
    {
        $quote = static fn (string $value): string => "'" . str_replace("'", "''", $value) . "'";
        $row   = ['id' => 7, 'user_id' => 42, 'email' => 1, 'unsubscribe_token' => str_repeat('a', 64), 'action_token' => str_repeat('b', 64), 'start_date' => null];

        $this->assertSame(
            ["'7'", "'42'", "'1'", 'NULL', 'NULL', 'NULL'],
            CwmbackupHelper::rowValues('#__livingword_users', $row, $quote)
        );

        // Another table's columns of the same name are not touched, and a group's
        // invite token stays: restoring two groups with blank ones would break its
        // unique index.
        $this->assertSame(["'x'", "'O''Brien'"], CwmbackupHelper::rowValues('#__livingword_groups', ['invite_token' => 'x', 'name' => "O'Brien"], $quote));
    }

    /**
     * A controller whose application answers authorise() as given.
     *
     * @param   bool  $mayConfigure  Whether the user has core.admin on LivingWord
     *
     * @return  array{0: CwmutilitiesController, 1: object}  The controller and the user it asks
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function controller(bool $mayConfigure): array
    {
        $identity = new class ($mayConfigure) {
            /** @var list<array{0: string, 1: ?string}> */
            public array $asked = [];

            public function __construct(private readonly bool $allowed)
            {
            }

            public function authorise(string $action, ?string $asset = null): bool
            {
                $this->asked[] = [$action, $asset];

                return $this->allowed;
            }
        };

        $app = new class ($identity) {
            public function __construct(private readonly object $identity)
            {
            }

            public function getIdentity(): object
            {
                return $this->identity;
            }
        };

        $controller = (new \ReflectionClass(CwmutilitiesController::class))->newInstanceWithoutConstructor();
        (new \ReflectionProperty($controller, 'app'))->setValue($controller, $app);

        return [$controller, $identity];
    }
}
