<?php

/**
 * @package    Cwmreadingplans.Site
 * @copyright  (C) 2026 CWM Team All rights reserved
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;

// phpcs:enable PSR1.Files.SideEffects

use CWM\Component\Cwmreadingplans\Site\Helper\CwmscriptureHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;

/** @var \CWM\Component\Cwmreadingplans\Site\View\Cwmhome\HtmlView $this */

$data    = $this->homeData;
$reading = $data->todayReading;
$plan    = $data->planInfo;
$user    = $data->userData;

// Subscription state — distinguishes "has a real #__cwmreadingplans_users row"
// from "falling back to the configured default plan".  Drives the
// onboarding branch below.
$isLoggedIn      = (int) ($user->user_id ?? 0) > 0;
$isSubscribed    = (bool) ($user->is_subscribed ?? false);
$availablePlans  = $data->availablePlans ?? [];

// Short-circuit straight to the onboarding picker for guests and
// logged-in users who haven't picked a plan yet — the daily-reading
// dashboard below would otherwise leak the configured default plan
// and hide the real call to action.
if (!$isSubscribed) :
    $loginUrl = Route::_('index.php?option=com_users&view=login&return='
        . base64_encode(Route::_('index.php?option=com_cwmreadingplans&view=cwmhome', false)), false);
    $registerUrl = Route::_('index.php?option=com_users&view=registration', false);
    $subscribeUrl = Route::_('index.php?option=com_cwmreadingplans&task=cwmsubscribe.start', false);
    $formToken = Session::getFormToken();
    ?>
    <div class="com-cwmreadingplans-home com-cwmreadingplans-onboarding">
        <?php echo $this->menu; ?>

        <div class="cwmreadingplans-onboarding-hero py-5 text-center">
            <h1 class="display-5 mb-3"><?php echo Text::_('COM_CWMREADINGPLANS_ONBOARDING_HEADLINE'); ?></h1>
            <p class="lead text-muted mb-4"><?php echo Text::_('COM_CWMREADINGPLANS_ONBOARDING_PITCH'); ?></p>
            <?php if (!$isLoggedIn) : ?>
                <div class="cwmreadingplans-onboarding-cta mb-4">
                    <a href="<?php echo $this->escape($loginUrl); ?>" class="btn btn-primary btn-lg me-2">
                        <span class="icon-user" aria-hidden="true"></span>
                        <?php echo Text::_('COM_CWMREADINGPLANS_ONBOARDING_LOGIN'); ?>
                    </a>
                    <a href="<?php echo $this->escape($registerUrl); ?>" class="btn btn-outline-primary btn-lg">
                        <?php echo Text::_('COM_CWMREADINGPLANS_ONBOARDING_REGISTER'); ?>
                    </a>
                </div>
                <p class="text-muted small">
                    <?php echo Text::_('COM_CWMREADINGPLANS_ONBOARDING_PREVIEW_HINT'); ?>
                </p>
            <?php endif; ?>
        </div>

        <?php if (!empty($availablePlans)) : ?>
            <section class="cwmreadingplans-onboarding-plans mb-5">
                <h2 class="h4 mb-3"><?php echo Text::_('COM_CWMREADINGPLANS_ONBOARDING_CHOOSE_PLAN'); ?></h2>
                <div class="row g-3">
                    <?php foreach ($availablePlans as $planRow) :
                        $planDays = (int) ($planRow->total_days ?? 0);
                        ?>
                        <div class="col-12 col-md-6 col-lg-4">
                            <div class="card h-100 shadow-sm cwmreadingplans-plan-card">
                                <div class="card-body d-flex flex-column">
                                    <h3 class="h5 card-title"><?php echo $this->escape($planRow->title); ?></h3>
                                    <?php if (!empty($planRow->description)) : ?>
                                        <p class="card-text text-muted flex-grow-1">
                                            <?php echo $this->escape($planRow->description); ?>
                                        </p>
                                    <?php endif; ?>
                                    <?php if ($planDays > 0) : ?>
                                        <p class="card-text small text-muted mb-3">
                                            <span class="icon-calendar" aria-hidden="true"></span>
                                            <?php echo Text::sprintf('COM_CWMREADINGPLANS_ONBOARDING_PLAN_DAYS', $planDays); ?>
                                        </p>
                                    <?php endif; ?>
                                    <?php if ($isLoggedIn) : ?>
                                        <form method="post"
                                              action="<?php echo $this->escape($subscribeUrl); ?>"
                                              class="mt-auto"
                                              autocomplete="off"
                                              data-1p-ignore="true"
                                              data-lpignore="true"
                                              data-form-type="other">
                                            <input type="hidden" name="plan_id" value="<?php echo (int) $planRow->id; ?>">
                                            <input type="hidden" name="<?php echo $formToken; ?>" value="1">
                                            <button type="submit" class="btn btn-primary w-100">
                                                <?php echo Text::_('COM_CWMREADINGPLANS_ONBOARDING_START_PLAN'); ?>
                                            </button>
                                        </form>
                                    <?php else : ?>
                                        <a href="<?php echo $this->escape($loginUrl); ?>"
                                           class="btn btn-outline-primary mt-auto w-100">
                                            <?php echo Text::_('COM_CWMREADINGPLANS_ONBOARDING_SIGN_IN_TO_START'); ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php else : ?>
            <div class="alert alert-info">
                <?php echo Text::_('COM_CWMREADINGPLANS_ONBOARDING_NO_PLANS'); ?>
            </div>
        <?php endif; ?>
    </div>
    <?php
    return;
endif;

// Progress tracking
$isLoggedIn        = (int) ($user->user_id ?? 0) > 0;
$isCompleted       = $data->isCompleted ?? false;
$passages          = $data->passages ?? [];
$passageCount      = $data->passageCount ?? 1;
$completedPassages = array_flip($data->completedPassages ?? []);
$isMultiPassage    = $passageCount > 1;
$durationType      = $data->durationType ?? 'annual';
$isSelfPaced       = $durationType === 'self_paced';
$progressUrl       = Route::_('index.php?option=com_cwmreadingplans&task=cwmprogress.toggle&format=json', false);
$hasScripture      = CwmscriptureHelper::isLibraryAvailable();

// Dashboard data
$greetingContext = $data->greetingContext ?? 'guest';
$weeklyProgress  = $data->weeklyProgress ?? 0;
$nextMilestone   = $data->nextMilestone ?? null;
$streakCurrent   = (int) ($user->streak_current ?? 0);
$streakBest      = (int) ($user->streak_best ?? 0);

/** @var \Joomla\CMS\Document\HtmlDocument $doc */
$doc = $this->getDocument();
$wa  = $doc->getWebAssetManager();
$wa->registerAndUseStyle('com_cwmreadingplans.main', 'media/com_cwmreadingplans/css/cwmreadingplans.css');

if ($isLoggedIn && $reading) {
    $wa->registerAndUseScript('com_cwmreadingplans.progress', 'media/com_cwmreadingplans/js/cwmreadingplans-progress.js', [], ['defer' => true]);
    $wa->registerAndUseScript('com_cwmreadingplans.notes', 'media/com_cwmreadingplans/js/cwmreadingplans-notes.js', [], ['defer' => true]);
    $doc->addScriptOptions('csrf.token', Session::getFormToken());

    // Every string the journal script asks Joomla.Text for. Without this the
    // reader is shown the key: Text::_() answers with the key it was not given,
    // and because a key is a non-empty string the script's `|| 'Saved'`
    // fallback never fires — so saving a note reported
    // "COM_CWMREADINGPLANS_NOTES_SAVED" in green.
    Text::script('COM_CWMREADINGPLANS_NOTES_SAVING');
    Text::script('COM_CWMREADINGPLANS_NOTES_SAVED');
    Text::script('COM_CWMREADINGPLANS_NOTES_ERROR');
}

$notesUrl = Route::_('index.php?option=com_cwmreadingplans&task=cwmnotes.save&format=json', false);

// Audio availability check
$audioEnabled = (int) \Joomla\CMS\Component\ComponentHelper::getParams('com_cwmreadingplans')->get('config_show_audio', 1);
$showAudio    = $audioEnabled && $plan && (int) ($plan->audio ?? 0) === 1 && CwmscriptureHelper::isAudioAvailable();

if ($showAudio && $reading) {
    $audioUrl = Route::_('index.php?option=com_cwmreadingplans&task=cwmaudio.getAudio&format=json');
    $wa->registerAndUseScript('com_cwmreadingplans.audio', 'media/com_cwmreadingplans/js/cwmreadingplans-audio.js', [], ['defer' => true]);
    $wa->registerAndUseStyle('com_cwmreadingplans.audio', 'media/com_cwmreadingplans/css/cwmreadingplans-audio.css');

    // Same for the player: its status line and its play/pause aria-labels are
    // all Joomla.Text lookups.
    Text::script('COM_CWMREADINGPLANS_AUDIO_LOADING');
    Text::script('COM_CWMREADINGPLANS_AUDIO_ERROR');
    Text::script('COM_CWMREADINGPLANS_AUDIO_UNAVAILABLE');
    Text::script('COM_CWMREADINGPLANS_AUDIO_PLAY');
    Text::script('COM_CWMREADINGPLANS_AUDIO_PAUSE');
    $doc->addScriptOptions('csrf.token', Session::getFormToken());
}
?>
<div class="com-cwmreadingplans-home">
    <?php echo $this->menu; ?>

    <?php // ── Section 1: Hero / Welcome ── ?>
    <div class="cwmreadingplans-hero cwmreadingplans-hero-<?php echo $greetingContext; ?> mb-4">
        <?php if ($greetingContext === 'completed_today') : ?>
            <div class="cwmreadingplans-hero-inner">
                <h2><?php echo Text::_('COM_CWMREADINGPLANS_COMPLETED_TODAY'); ?></h2>
                <?php if ($plan) : ?>
                    <p class="cwmreadingplans-hero-sub"><?php echo $this->escape($plan->description); ?></p>
                <?php endif; ?>
            </div>
        <?php elseif ($greetingContext === 'new_user') : ?>
            <div class="cwmreadingplans-hero-inner">
                <h2><?php echo Text::_('COM_CWMREADINGPLANS_WELCOME_NEW'); ?></h2>
                <?php if ($plan) : ?>
                    <p class="cwmreadingplans-hero-sub"><?php echo $this->escape($plan->description); ?></p>
                    <?php if (!empty($plan->message)) : ?>
                        <div class="cwmreadingplans-hero-message"><?php echo $plan->message; ?></div>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if ($reading) : ?>
                    <a href="#todays-reading" class="btn btn-primary cwmreadingplans-cta mt-2">
                        <?php echo Text::_('COM_CWMREADINGPLANS_START_READING'); ?>
                    </a>
                <?php endif; ?>
            </div>
        <?php elseif ($greetingContext === 'returning') : ?>
            <div class="cwmreadingplans-hero-inner">
                <h2>
                    <?php echo Text::_('COM_CWMREADINGPLANS_WELCOME_BACK'); ?>
                    <?php if ($streakCurrent > 1) : ?>
                        <span class="cwmreadingplans-streak-badge"><?php echo Text::sprintf('COM_CWMREADINGPLANS_STREAK_CURRENT', $streakCurrent); ?></span>
                    <?php endif; ?>
                </h2>
                <?php if ($plan) : ?>
                    <p class="cwmreadingplans-hero-sub"><?php echo $this->escape($plan->description); ?></p>
                <?php endif; ?>
            </div>
        <?php else : ?>
            <?php // Guest ?>
            <div class="cwmreadingplans-hero-inner">
                <?php if ($plan) : ?>
                    <h2><?php echo $this->escape($plan->description); ?></h2>
                    <?php if (!empty($plan->message)) : ?>
                        <div class="cwmreadingplans-hero-message"><?php echo $plan->message; ?></div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php // ── Section 2: Dashboard Stats Strip ── ?>
    <?php if ($isLoggedIn && $data->totalDays > 0 && $data->completedCount > 0) : ?>
        <div class="cwmreadingplans-stats-strip mb-4">
            <div class="cwmreadingplans-stat-item">
                <span class="cwmreadingplans-stat-value"><?php echo $data->progressPercent; ?>%</span>
                <span class="cwmreadingplans-stat-label"><?php echo Text::_('COM_CWMREADINGPLANS_PROGRESS_PERCENT_LABEL'); ?></span>
                <div class="progress mt-1" style="height: 4px; width: 100%;">
                    <div class="progress-bar bg-success" style="width: <?php echo $data->progressPercent; ?>%"></div>
                </div>
            </div>
            <div class="cwmreadingplans-stat-item">
                <span class="cwmreadingplans-stat-value">
                    <?php echo Text::sprintf($isSelfPaced ? 'COM_CWMREADINGPLANS_READING_OF' : 'COM_CWMREADINGPLANS_DAY_OF', $data->currentDay, $data->totalDays); ?>
                </span>
                <span class="cwmreadingplans-stat-label"><?php echo Text::sprintf('COM_CWMREADINGPLANS_PROGRESS_DAYS', $data->completedCount, $data->totalDays); ?></span>
            </div>
            <div class="cwmreadingplans-stat-item">
                <span class="cwmreadingplans-stat-value"><?php echo $weeklyProgress; ?>/7</span>
                <span class="cwmreadingplans-stat-label"><?php echo Text::_('COM_CWMREADINGPLANS_THIS_WEEK'); ?></span>
            </div>
            <?php if ($streakCurrent > 0) : ?>
                <div class="cwmreadingplans-stat-item">
                    <span class="cwmreadingplans-stat-value"><?php echo $streakCurrent; ?></span>
                    <span class="cwmreadingplans-stat-label"><?php echo Text::_('COM_CWMREADINGPLANS_STREAK_CURRENT_LABEL'); ?></span>
                </div>
            <?php endif; ?>
        </div>

        <?php // ── Milestone nudge ── ?>
        <?php if ($nextMilestone) : ?>
            <div class="cwmreadingplans-milestone mb-4">
                <span class="icon-star" aria-hidden="true"></span>
                <?php echo Text::sprintf($nextMilestone->key, ...$nextMilestone->values); ?>
            </div>
        <?php endif; ?>

    <?php elseif (!$isLoggedIn && $data->totalDays > 0) : ?>
        <div class="cwmreadingplans-stats-strip cwmreadingplans-stats-guest mb-4">
            <div class="cwmreadingplans-stat-item">
                <span class="cwmreadingplans-stat-value">
                    <?php echo Text::sprintf('COM_CWMREADINGPLANS_DAY_OF', $data->currentDay, $data->totalDays); ?>
                </span>
            </div>
        </div>
    <?php endif; ?>

    <?php // ── Section 3: Today's Reading Card ── ?>
    <?php if ($reading) : ?>
        <div class="card cwmreadingplans-reading-card mb-4" id="todays-reading">
            <div class="card-body">
                <?php if ($isMultiPassage) : ?>
                    <?php // ── Multi-passage readings ── ?>
                    <div class="cwmreadingplans-passages">
                        <?php foreach ($passages as $index => $passage) : ?>
                            <?php $passageCompleted = isset($completedPassages[$index]); ?>
                            <div class="cwmreadingplans-passage-item d-flex align-items-start gap-2"
                                 data-cwmreadingplans-passage
                                 data-passage-index="<?php echo $index; ?>">
                                <?php if ($isLoggedIn) : ?>
                                    <button type="button"
                                            class="cwmreadingplans-passage-btn btn btn-sm <?php echo $passageCompleted ? 'btn-success' : 'btn-outline-secondary'; ?> mt-1"
                                            data-cwmreadingplans-passage-toggle
                                            data-plan-id="<?php echo (int) ($plan->id ?? 0); ?>"
                                            data-day="<?php echo (int) $data->currentDay; ?>"
                                            data-passage-index="<?php echo $index; ?>"
                                            data-passage-count="<?php echo $passageCount; ?>"
                                            data-completed="<?php echo $passageCompleted ? '1' : '0'; ?>"
                                            data-progress-url="<?php echo $this->escape($progressUrl); ?>"
                                            aria-label="<?php echo $passageCompleted ? Text::sprintf('COM_CWMREADINGPLANS_PASSAGE_MARK_UNREAD', $passage) : Text::sprintf('COM_CWMREADINGPLANS_PASSAGE_MARK_READ', $passage); ?>">
                                        <span class="<?php echo $passageCompleted ? 'icon-checkmark' : 'icon-checkbox-unchecked'; ?>" aria-hidden="true"></span>
                                    </button>
                                <?php endif; ?>
                                <div class="flex-grow-1">
                                    <?php if (!$hasScripture) : ?>
                                        <p class="mb-1 <?php echo $passageCompleted ? 'text-decoration-line-through text-muted' : ''; ?>">
                                            <?php echo CwmscriptureHelper::buildReadingReference($passage, $user->bible_version); ?>
                                        </p>
                                    <?php else : ?>
                                        <div class="cwmreadingplans-scripture-text <?php echo $passageCompleted ? 'opacity-50' : ''; ?>">
                                            <?php echo CwmscriptureHelper::renderReading($passage, $user->bible_version); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($isLoggedIn) : ?>
                        <hr class="my-3">
                        <div class="d-flex align-items-center justify-content-between"
                             data-cwmreadingplans-progress
                             data-plan-id="<?php echo (int) ($plan->id ?? 0); ?>"
                             data-day="<?php echo (int) $data->currentDay; ?>"
                             data-completed="<?php echo $isCompleted ? '1' : '0'; ?>"
                             data-passage-count="<?php echo $passageCount; ?>"
                             data-progress-url="<?php echo $this->escape($progressUrl); ?>">
                            <button type="button"
                                    class="cwmreadingplans-mark-read-btn btn <?php echo $isCompleted ? 'btn-success' : 'btn-outline-secondary'; ?>"
                                    data-label-read="<?php echo Text::_('COM_CWMREADINGPLANS_MARK_ALL_UNREAD'); ?>"
                                    data-label-unread="<?php echo Text::_('COM_CWMREADINGPLANS_MARK_ALL_READ'); ?>"
                                    aria-label="<?php echo $isCompleted ? Text::_('COM_CWMREADINGPLANS_MARK_ALL_UNREAD') : Text::_('COM_CWMREADINGPLANS_MARK_ALL_READ'); ?>">
                                <span class="<?php echo $isCompleted ? 'icon-checkmark' : 'icon-checkbox-unchecked'; ?>" aria-hidden="true"></span>
                                <?php echo $isCompleted ? Text::_('COM_CWMREADINGPLANS_ALL_COMPLETED') : Text::_('COM_CWMREADINGPLANS_MARK_ALL_READ'); ?>
                            </button>
                            <small class="text-muted">
                                <?php echo Text::sprintf('COM_CWMREADINGPLANS_PASSAGES_COMPLETED', \count($data->completedPassages), $passageCount); ?>
                            </small>
                        </div>
                    <?php endif; ?>

                <?php else : ?>
                    <?php // ── Single-passage reading ── ?>
                    <?php if (!$hasScripture) : ?>
                        <p class="lead mb-0">
                            <?php echo CwmscriptureHelper::buildReadingReference($reading->reading, $user->bible_version); ?>
                        </p>
                    <?php else : ?>
                        <div class="cwmreadingplans-scripture-text">
                            <?php echo CwmscriptureHelper::renderReading($reading->reading, $user->bible_version); ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($isLoggedIn) : ?>
                        <hr class="my-3">
                        <div data-cwmreadingplans-progress
                             data-plan-id="<?php echo (int) ($plan->id ?? 0); ?>"
                             data-day="<?php echo (int) $data->currentDay; ?>"
                             data-completed="<?php echo $isCompleted ? '1' : '0'; ?>"
                             data-passage-count="1"
                             data-progress-url="<?php echo $this->escape($progressUrl); ?>">
                            <button type="button"
                                    class="cwmreadingplans-mark-read-btn btn <?php echo $isCompleted ? 'btn-success' : 'btn-outline-secondary'; ?>"
                                    data-label-read="<?php echo Text::_('COM_CWMREADINGPLANS_MARK_UNREAD'); ?>"
                                    data-label-unread="<?php echo Text::_('COM_CWMREADINGPLANS_MARK_READ'); ?>"
                                    aria-label="<?php echo $isCompleted ? Text::_('COM_CWMREADINGPLANS_MARK_UNREAD') : Text::_('COM_CWMREADINGPLANS_MARK_READ'); ?>">
                                <span class="<?php echo $isCompleted ? 'icon-checkmark' : 'icon-checkbox-unchecked'; ?>" aria-hidden="true"></span>
                                <?php echo $isCompleted ? Text::_('COM_CWMREADINGPLANS_COMPLETED') : Text::_('COM_CWMREADINGPLANS_MARK_READ'); ?>
                            </button>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <?php // ── Section 4: Study Notes / Devotional ── ?>
        <?php
        $descripText  = trim($reading->descrip ?? '');
        $hasStudyText = !empty($descripText);
        $isLongText   = $hasStudyText && str_word_count(strip_tags($descripText)) > 150;
        ?>
        <?php if ($hasStudyText) : ?>
            <div class="card cwmreadingplans-study-card mb-4">
                <div class="card-body">
                    <h5 class="card-title">
                        <span class="icon-book" aria-hidden="true"></span>
                        <?php echo Text::_('COM_CWMREADINGPLANS_STUDY_NOTES'); ?>
                    </h5>
                    <?php if ($isLongText) : ?>
                        <div class="cwmreadingplans-study-content cwmreadingplans-study-collapsed" id="studyContent">
                            <?php echo $reading->descrip; ?>
                        </div>
                        <button type="button" class="btn btn-sm btn-link p-0 mt-2 cwmreadingplans-study-toggle"
                                onclick="this.closest('.card-body').querySelector('.cwmreadingplans-study-content').classList.toggle('cwmreadingplans-study-collapsed'); this.textContent = this.textContent.trim() === '<?php echo Text::_('COM_CWMREADINGPLANS_READ_MORE'); ?>' ? '<?php echo Text::_('COM_CWMREADINGPLANS_READ_LESS'); ?>' : '<?php echo Text::_('COM_CWMREADINGPLANS_READ_MORE'); ?>';">
                            <?php echo Text::_('COM_CWMREADINGPLANS_READ_MORE'); ?>
                        </button>
                    <?php else : ?>
                        <div class="cwmreadingplans-study-content">
                            <?php echo $reading->descrip; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php // ── Section 5: Audio Player ── ?>
        <?php if ($showAudio) : ?>
            <div class="cwmreadingplans-audio-section mb-4"
                 data-cwmreadingplans-audio
                 data-reading="<?php echo $this->escape($reading->reading); ?>"
                 data-version="<?php echo $this->escape($user->bible_version); ?>"
                 data-audio-url="<?php echo $this->escape($audioUrl); ?>">
                <button type="button" class="cwmreadingplans-audio-play"
                        aria-label="<?php echo Text::_('COM_CWMREADINGPLANS_AUDIO_PLAY'); ?>">
                    <span class="icon-play" aria-hidden="true"></span>
                </button>
                <audio preload="none"></audio>
                <span class="cwmreadingplans-audio-status d-none"></span>
            </div>
        <?php endif; ?>

        <?php // ── Section 6: Journal / Notes ── ?>
        <?php if ($isLoggedIn) : ?>
            <div class="card cwmreadingplans-journal-card mb-4"
                 data-cwmreadingplans-notes
                 data-notes-url="<?php echo $this->escape($notesUrl); ?>"
                 data-plan-id="<?php echo (int) ($plan->id ?? 0); ?>"
                 data-day="<?php echo (int) $data->currentDay; ?>">
                <div class="card-body">
                    <h5 class="card-title">
                        <span class="icon-pencil-2" aria-hidden="true"></span>
                        <?php echo Text::_('COM_CWMREADINGPLANS_MY_JOURNAL'); ?>
                    </h5>
                    <textarea class="form-control cwmreadingplans-notes-textarea"
                              rows="4"
                              placeholder="<?php echo Text::_('COM_CWMREADINGPLANS_NOTES_PLACEHOLDER'); ?>"
                    ><?php echo $this->escape($data->todayNote ?? ''); ?></textarea>
                    <div class="d-flex justify-content-end mt-1">
                        <span class="cwmreadingplans-notes-status small text-muted"></span>
                    </div>
                </div>
            </div>
        <?php endif; ?>

    <?php else : ?>
        <div class="alert alert-info"><?php echo Text::_('COM_CWMREADINGPLANS_NO_READING_TODAY'); ?></div>
    <?php endif; ?>

    <?php // ── Section 7: Actions ── ?>
    <div class="cwmreadingplans-actions mb-4">
        <a href="<?php echo Route::_('index.php?option=com_cwmreadingplans&view=cwmplanview'); ?>" class="btn btn-outline-primary">
            <?php echo Text::_('COM_CWMREADINGPLANS_VIEW_FULL_PLAN'); ?>
        </a>
    </div>

    <?php // ── Section 8: Partner Progress ── ?>
    <?php
    $partner = $data->partnerProgress ?? null;

    if ($partner && $partner->shares_progress && $partner->is_mutual) : ?>
        <div class="card cwmreadingplans-partner-card mb-4">
            <div class="card-body">
                <h5 class="card-title"><?php echo Text::sprintf('COM_CWMREADINGPLANS_PARTNER_PROGRESS_TITLE', $this->escape($partner->partner_name)); ?></h5>
                <p class="mb-1 text-muted small">
                    <?php echo $this->escape($partner->plan_name); ?>
                    &mdash; <?php echo Text::sprintf('COM_CWMREADINGPLANS_DAY_OF', $partner->current_day, $partner->total_days); ?>
                </p>
                <?php if ($partner->total_days > 0) : ?>
                    <div class="progress mb-2" style="height: 6px;">
                        <div class="progress-bar bg-info" style="width: <?php echo $partner->progress_percent; ?>%"></div>
                    </div>
                    <div class="d-flex justify-content-between">
                        <small class="text-muted">
                            <?php echo Text::sprintf('COM_CWMREADINGPLANS_PROGRESS_PERCENT', $partner->progress_percent); ?>
                        </small>
                        <?php if ($partner->streak_current > 0) : ?>
                            <small class="text-muted">
                                <?php echo Text::sprintf('COM_CWMREADINGPLANS_STREAK_CURRENT', $partner->streak_current); ?>
                            </small>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php elseif ($partner && !$partner->shares_progress) : ?>
        <div class="card cwmreadingplans-partner-card mb-4">
            <div class="card-body">
                <h5 class="card-title"><?php echo Text::_('COM_CWMREADINGPLANS_PARTNER'); ?></h5>
                <p class="text-muted mb-0">
                    <?php echo Text::sprintf('COM_CWMREADINGPLANS_PARTNER_NOT_SHARING', $this->escape($partner->partner_name)); ?>
                </p>
            </div>
        </div>
    <?php endif; ?>
</div>
