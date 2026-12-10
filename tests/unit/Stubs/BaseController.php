<?php

/**
 * Based on LivingWord by Mike Leeper (MLWebTechnologies), Copyright (C) 2008-2014.
 *
 * @package    Livingword.Tests
 * @copyright  (C) 2026 CWM Team All rights reserved
 * @license    GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Joomla\CMS\MVC\Controller;

/**
 * Stands in for Joomla's BaseController, which unit tests don't have. It
 * records the task execute() is asked for instead of running it, so a
 * controller's own gate can be tested on its own.
 *
 * @since  __DEPLOY_VERSION__
 */
class BaseController
{
    /**
     * The application.
     *
     * @var    object
     * @since  __DEPLOY_VERSION__
     */
    protected $app;

    /**
     * The tasks execute() was asked to run.
     *
     * @var    list<string>
     * @since  __DEPLOY_VERSION__
     */
    public array $ran = [];

    /**
     * How many times the token was checked.
     *
     * @var    int
     * @since  __DEPLOY_VERSION__
     */
    public int $tokenChecks = 0;

    /**
     * Whether the request carries a valid token.
     *
     * @var    bool
     * @since  __DEPLOY_VERSION__
     */
    public bool $tokenValid = true;

    /**
     * Check the token. Joomla's redirects when it's invalid; this throws.
     *
     * @param   string  $method    The request method the token comes in
     * @param   bool    $redirect  Whether to redirect when it's invalid
     *
     * @return  bool
     *
     * @throws  \RuntimeException  When the token is invalid
     *
     * @since   __DEPLOY_VERSION__
     */
    public function checkToken($method = 'post', $redirect = true)
    {
        $this->tokenChecks++;

        if (!$this->tokenValid) {
            throw new \RuntimeException('JINVALID_TOKEN_NOTICE', 303);
        }

        return true;
    }

    /**
     * Record the task instead of running it.
     *
     * @param   string  $task  The task
     *
     * @return  bool
     *
     * @since   __DEPLOY_VERSION__
     */
    public function execute($task)
    {
        $this->ran[] = $task;

        return true;
    }
}
