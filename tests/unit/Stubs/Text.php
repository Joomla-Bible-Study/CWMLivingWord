<?php

/**
 * Based on LivingWord by Mike Leeper (MLWebTechnologies), Copyright (C) 2008-2014.
 *
 * @package    Livingword.Tests
 * @copyright  (C) 2026 CWM Team All rights reserved
 * @license    GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Joomla\CMS\Language;

/**
 * Stands in for Joomla's Text: a language key translates to itself.
 *
 * @since  __DEPLOY_VERSION__
 */
class Text
{
    /**
     * Translate a key.
     *
     * @param   string  $string  The key
     *
     * @return  string  The key itself
     *
     * @since   __DEPLOY_VERSION__
     */
    public static function _($string)
    {
        return $string;
    }
}
