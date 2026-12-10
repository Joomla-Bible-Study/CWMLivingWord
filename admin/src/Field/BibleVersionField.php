<?php

/**
 * Based on LivingWord by Mike Leeper (MLWebTechnologies), Copyright (C) 2008-2014.
 *
 * @package    Livingword.Admin
 * @copyright  (C) 2026 CWM Team All rights reserved
 * @license    GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace CWM\Component\Livingword\Administrator\Field;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;

// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Form\Field\ListField;

/**
 * Dropdown field listing common Bible translation codes.
 *
 * @since  5.8.0
 */
class BibleVersionField extends ListField
{
    /**
     * @var string
     * @since 5.8.0
     */
    protected $type = 'BibleVersion';

    /**
     * Common Bible translation codes, as the scripture library and BibleBrain
     * audio know them.
     *
     * The import from LivingWord 3.x keeps a subscriber's version only when
     * it is one of these.
     *
     * @var array<string, string>
     * @since 5.8.0
     */
    public const array VERSIONS = [
        'kjv'  => 'King James Version (KJV)',
        'nkjv' => 'New King James Version (NKJV)',
        'niv'  => 'New International Version (NIV)',
        'esv'  => 'English Standard Version (ESV)',
        'nlt'  => 'New Living Translation (NLT)',
        'nasb' => 'New American Standard Bible (NASB)',
        'amp'  => 'Amplified Bible (AMP)',
        'csb'  => 'Christian Standard Bible (CSB)',
        'web'  => 'World English Bible (WEB)',
        'msg'  => 'The Message (MSG)',
    ];

    /**
     * @return  array
     *
     * @since   5.8.0
     */
    #[\Override]
    protected function getOptions(): array
    {
        $options = parent::getOptions();

        foreach (self::VERSIONS as $code => $label) {
            $options[] = (object) ['value' => $code, 'text' => $label];
        }

        return $options;
    }
}
