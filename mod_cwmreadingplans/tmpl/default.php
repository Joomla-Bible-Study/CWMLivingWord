<?php

/**
 * @package    Cwmreadingplans.Module
 * @copyright  (C) 2026 CWM Team All rights reserved
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;

// phpcs:enable PSR1.Files.SideEffects

use CWM\Component\Cwmreadingplans\Site\Helper\CwmscriptureHelper;
use Joomla\CMS\Language\Text;

/** @var object $reading */
/** @var \Joomla\Registry\Registry $params */

// The param keeps its historical name so saved modules still read it; it now
// chooses scripture text (per the component's display mode) over the bare
// reference. No external link is ever rendered.
$showScripture = (int) $params->get('show_reading_link', 1);
?>
<div class="mod-cwmreadingplans">
    <?php if (empty($reading->hasSubscription)) : ?>
        <p><?php echo Text::_('MOD_CWMREADINGPLANS_NO_PLAN'); ?></p>
    <?php elseif (!empty($reading->readingText)) : ?>
        <p class="mod-cwmreadingplans-day">
            <strong><?php echo Text::sprintf('COM_CWMREADINGPLANS_DAY_OF', $reading->currentDay, $reading->totalDays); ?></strong>
        </p>
        <?php if ($showScripture) : ?>
            <div class="mod-cwmreadingplans-reading">
                <?php echo CwmscriptureHelper::renderReading($reading->readingText, $reading->bible_version); ?>
            </div>
        <?php else : ?>
            <p class="mod-cwmreadingplans-reading">
                <?php echo htmlspecialchars($reading->readingText, ENT_QUOTES, 'UTF-8'); ?>
            </p>
        <?php endif; ?>
    <?php else : ?>
        <p><?php echo Text::_('COM_CWMREADINGPLANS_NO_READING_TODAY'); ?></p>
    <?php endif; ?>
</div>
