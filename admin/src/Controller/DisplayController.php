<?php

/**
 * Based on LivingWord by Mike Leeper (MLWebTechnologies), Copyright (C) 2008-2014.
 *
 * @package    Livingword.Admin
 * @copyright  (C) 2026 CWM Team All rights reserved
 * @license    GNU General Public License version 3 or later; see LICENSE.txt
 * @link       https://www.christianwebministries.org
 */

namespace CWM\Component\Livingword\Administrator\Controller;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;

// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\MVC\Controller\BaseController;

/**
 * Default admin display controller
 *
 * @since  5.0.0
 */
class DisplayController extends BaseController
{
    /**
     * @var string
     * @since 5.0.0
     */
    protected $default_view = 'cwmcpanel';

    /**
     * @param   bool   $cachable   If true, the view output will be cached.
     * @param   array  $urlparams  Safe URL parameters.
     *
     * @return  static
     *
     * @throws \Exception
     * @since   5.0.0
     */
    public function display($cachable = false, $urlparams = []): static
    {
        return parent::display($cachable, $urlparams);
    }
}
