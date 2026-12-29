# Changelog

All notable changes to CWMReadingPlans are documented here.

Format follows [Keep a Changelog](https://keepachangelog.com/en/1.0.0/).
Versioning follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Changed
- **Licensed under the GNU General Public License version 2 or later,** the same license as Proclaim and Joomla.

- **New stock reading plans on new installs.** All eight are written afresh by `build/stock-plans/generate.php` from the books and chapters each plan covers, with each day balanced by verse count. The New Testament and New Testament & Psalms plans run a chapter a day for 260 days. Sites that already have plans keep them as they are.

### Removed
- **The 5.8.2 day fix,** which only applied to the earlier stock plans. `5.8.2.sql` is now empty.
- **The CWM Reading Plans 3.x import in Utilities,** with its install-time rename advice. The installer still stops on a database that has older tables under the same names, and says which.

### Milestone 1 — Engagement & Progress Tracking (planned)
- Reading completion tracking per day (`#__cwmreadingplans_progress` table)
- Progress indicator: Day X of Y, percentage complete
- Reading streak tracking (current and best streak)
- Catch-up / skip UX in user Settings view
- Chapter-level completion within multi-passage days
- One-click email unsubscribe with signed token (CAN-SPAM compliance)

### Milestone 2 — Social & Accountability (planned)
- Group reading plans for church campaigns
- Accountability partner feature
- Pastor / admin congregation progress dashboard

### Milestone 3 — Content & Reading Experience (planned)
- Inline Bible text via API.Bible (with caching)
- Audio Bible playback on home view
- Devotional/reflection content display
- Short-duration plan support (3–365 day plans, self-paced mode)

### Milestone 4 — Notifications & Delivery (planned)
- User-controlled email delivery time preference
- Weekly progress digest email
- CSV bulk import for reading plan details

## [5.9.1] — 2026-12-15

### Fixed

- **Installing or updating CWM Reading Plans restores a scripture library that is only partly there.** Removing CWM Reading Plans 5.7.0 or earlier also removed `lib_cwmscripture`, `plg_content_scripturelinks` and `plg_task_cwmscripture`, which Proclaim and ScriptureLinks share, but left `pkg_cwmscripture` recorded as installed. The package script skipped the bundled stack whenever an equal or newer `pkg_cwmscripture` was recorded, so the missing parts never came back. It now checks the library (its row and its files) and the three plugins:
  - **Same version, parts missing:** the bundled package is installed again, which restores them.
  - **Newer version, parts missing:** left alone, so the site is never downgraded, with a warning naming what is missing.

## [5.9.0] — 2026-12-10

### Added

- **Import plans, links and subscribers from CWM Reading Plans 3.x for Joomla 3.** On a database that ran 3.x, the installer now gives the SQL that renames 3.x's tables out of the way, instead of asking for them to be dropped. Once CWM Reading Plans is installed, Utilities imports from the renamed tables:
  - **Plans:** 3.x's stock plans match this version's, day for day, and keep their readings. Other plans are created with their readings, rewritten from 3.x's book numbers to book names.
  - **Links:** each goes into a link category named as its 3.x category. A link whose address is already here, on http or https, is skipped.
  - **Subscribers:** each one with a user account on the site comes over with their plan, Bible and audio versions, email setting, plan view, start date and offset. Anyone who already has CWM Reading Plans settings keeps them, and a version the site doesn't offer becomes its default.
  - **Safe to run again:** it adds only what is still missing and never changes the 3.x tables. Its report lists what had no counterpart, such as reading figures and parallel Bible versions.

### Fixed

- **CWM Reading Plans pages no longer fail in Japanese, Russian and Czech.**
  - **The cause:** machine translation had broken the placeholders in some strings. Japanese turned "Day %1$d of %2$d" into `%2日中%1日目`, Russian wrote `%д`, and Czech's "of %d" asked for two numbers. PHP throws on a `%` that forms no placeholder, or on a missing number.
  - **Where it failed:** in Japanese, the calendar and group pages, and every page showing the CWM Reading Plans module. In Russian, the preferences page and the home page's onboarding panel. In Czech, the preferences page.
  - **Other broken strings fixed with them:**
    - Chinese strings that had dropped the number or passage they show.
    - Japanese invitation results that always said 1 of 2.
    - A Chinese invitation subject that named the site instead of the group.
    - A Dutch invitation email that turned bold after the group's name.
  - **Now:** those strings are translated again with their placeholders, and a test checks every translation's placeholders and HTML tags against English.
- **The group invitation page, preference messages, the "Uncategorized" label and the API plugin's settings are translated.** They showed in English in all 13 other languages: 26 site strings, one admin string and the web services plugin were never translated.

## [5.8.2] — 2026-12-10

### Security

- **Utilities needs CWM Reading Plans's Configure permission, and backups leave out subscribers' email-link tokens.**
  - **The cause:** Optimize, Check, Repair and Backup checked no form token and no permission beyond opening CWM Reading Plans, and answered a plain link. Backup returned every subscriber's row, including the tokens that let an emailed link unsubscribe them or mark their readings complete without a login.
  - **Now:** every Utilities task, CSV import included, needs the Configure permission (`core.admin`) and a form token, and the Utilities screen needs the same permission. Backups write those two tokens as NULL; CWM Reading Plans makes new ones the next time it emails each subscriber.

### Changed

- **Bundles CWM Scripture 1.2.29**, with library 1.1.33. Translation management no longer depends on the ScriptureLinks content plugin, so turning that plugin off to stop `{scripture}` tags in articles leaves it working.
- **CWM Reading Plans states its license in every code file and installer manifest,** and `LICENSE.txt` and `copyright.txt` install with the component.

### Fixed

- **The Chronological and Biographical stock plans read in the right order.**
  - **The cause:** when the stock plans were converted from CWM Reading Plans 3.x, 17 readings got the wrong day, 16 of them day 0. A day's reading is picked by its position in day order, so the Chronological plan opened with John 13-17 and the epistles, the Biographical plan with Exodus 1:1-2:10, and the readings after them moved later.
  - **Now:** new installs have the right days, and updating moves the 17 readings back on existing sites. A reading you have edited or moved is left as it is. If you're partway through one of these plans, your days shift once, back to the right readings.
- **Installing on a database that ran CWM Reading Plans 3.x stops, and says why.**
  - **The cause:** 3.x's uninstall left its tables in place, and the installer keeps a table that already exists. So the plans, plan details and links tables stayed in their 3.x shape, and the component failed on its first query.
  - **Now:** the installer names those tables and asks for them to be backed up and dropped first.
  - **No upgrade path:** there's none from 3.x; the README's "Coming from CWM Reading Plans 3.x" section says what to do.
- **Uninstalling CWM Reading Plans removes readers' notes.**
  - **The cause:** `#__cwmreadingplans_notes`, added in 5.2.0, was the one table the uninstall left in place. Its notes stayed in the database, and a reinstall brought them back.
  - **Now:** the uninstall drops it, and a test checks that the uninstall drops every table the install creates.
- **Norwegian sites see CWM Reading Plans in Norwegian.** The translation shipped under the language tag `no-NO`, but Joomla's Norwegian (Bokmål) pack uses `nb-NO`, so Joomla never loaded it. It now ships as `nb-NO`, and an update removes the old `no-NO` copies from Joomla's language folders, the module and the task plugin.
- **The module's German description closes its quote.** It opened „CWM Reading Plans with a German quote and closed it with a plain ", which Joomla's language debug reports. It now closes with “, as the module's other German file does.
- **Translations keep CWM Reading Plans's name.** Machine translation had renamed it in 51 values, such as "Живое Слово" and "Palabra viva". Each now names CWM Reading Plans as written, and `languages.protectedTerms` keeps it that way in later translation syncs.

## [5.8.1] — 2026-11-18

### Changed

- **Bundles CWM Scripture 1.2.21**, with library 1.1.26. It adds the same PHP safeguard to the scripture plugins.

### Deprecated

- **PHP 8.3 support ends with Proclaim 11.** PHP 8.3 is supported until Proclaim 11 is released. From then on, the CWM extensions, this one included, require PHP 8.4 or later.

### Fixed

- **CWM Reading Plans stands down on a PHP older than 8.3, instead of breaking the site.** That can happen when a host moves a site to an older PHP after CWM Reading Plans was installed. None of CWM Reading Plans's code loads: administrators see a banner explaining why, and opening CWM Reading Plans shows that banner instead.
- **Importing reading plan details from CSV no longer raises a PHP deprecation on PHP 8.4 and 8.5.** The import called `fgetcsv()` without its `$escape` argument, which PHP 8.4 deprecates. It now passes the old default, a backslash, explicitly, so every file is read exactly as before.

## [5.8.0] — 2026-11-17

### Security

- **Bundles CWM Scripture 1.2.20, which fixes a security problem** ([GHSA-g2v4-h5q3-xcwh](https://github.com/Joomla-Bible-Study/CWMScriptureLinks/security/advisories/GHSA-g2v4-h5q3-xcwh)). In earlier versions, anyone visiting the site could use the scripture package's translation tools to delete downloaded Bible translations or start large downloads. 1.2.20 limits them to administrators who can manage plugins.

### Removed

- **BibleGateway.** CWM Reading Plans no longer sends readers to BibleGateway or any other external Bible site. Wherever no scripture text can be shown, the reading now appears as its plain reference. That covers a missing scripture library, the "Reference Only" display mode, a provider that didn't answer, and the plan view's day list. `CwmscriptureHelper::buildBibleGatewayLink()` and `getBibleGatewayUrl()` are gone, and `buildReadingLink()` is deprecated in favour of `buildReadingReference()`.

### Changed

- The "Link Only (BibleGateway)" scripture display mode is now "Reference Only (no scripture text)". Saved settings keep working.
- The module's "Show Reading Link" option is now "Show Scripture Text", which is what it actually switches.
- Registration with lib_cwmscripture's consumer registry goes through the library's documented `src/consumer.php` entry point. It no longer depends on the library being autoloadable, so it also succeeds on the first install, inside the same request that installs the library.
- The build refuses a bundled scripture package without `plg_system_cwmscripture`, the plugin that protects downloaded Bible translations during library updates.
- **The release gate reports the version being released.** The 5.8.0-rc1 gate read "CLEAN-INSTALL TEST PASSED for 5.7.2" and "UPGRADE TEST PASSED — 5.7.2 -> 5.7.2".
  - `test-install.sh` and `test-upgrade.sh` took the version from `versions.json` `active_development`. That was still 5.7.2, and after a pre-release it also lags the manifests.
  - They now report against `CWM_RELEASE_VERSION`, falling back to the package manifest. Until the bump they note that the artifact is still labelled with the previous version.
  - They also verify the release's schema expectations, so a migration added by the release is checked.
- **The upgrade test's baseline comes from cwm-build-tools' `cwm-baseline`.** It replaces the script's own copy of the release lookup, and the 5.6.0-beta2 floor moves to `baseline.minimum` in `cwm-build.config.json`.

### Fixed

- The "Show Scripture Text" toggle button was hard-coded English. It is now translated.
- **Warning-coloured text meets WCAG contrast.** `text-warning` (Bootstrap's light yellow) on a light background measured 1.72:1. The release gate's accessibility scan caught it on the dashboard's inactive-subscriber count, which only turns yellow on a site that has inactive subscribers. The same pattern was on the calendar view's partial-progress count and the plan form's audio-test messages. All four now use `text-warning-emphasis`, the same colour `cwmreadingplans.css` already uses for warning text.
- **Scripture text for chapter ranges and comma lists.** Plan readings like "Ecclesiastes 1-3", "Romans 5-8,12" and "Luke 1:26-56,2:1-7" now get their text.
  - Readings were passed to the scripture library as raw strings, and each provider read them in its own dialect. Comma lists got nothing anywhere, and a chapter range came back as the first three verses from local translations.
  - Each passage is now split by `CwmscriptureHelper::parsePassage()` and fetched as structured references through `getPassageFor()`, the way Proclaim calls the library.
  - Whole chapters and chapter ranges served by GetBible also need lib_cwmscripture's chapter-endpoint fix (Joomla-Bible-Study/lib_cwmscripture#100). This release must ship with a scripture package that includes it.
  - Still open: API.Bible builds no passage for a whole chapter or a chapter range. On API.Bible-served translations those readings still show only their heading; that's a library follow-up.
  - Plan numbers are bounded (at most 150 chapters, 200 verses, three digits), so a mistyped reading can't push an audio or chapter loop into overflow.
- **A passage with no text is no longer dropped from the day.** If one passage of a multi-passage day can't be fetched, its heading still shows instead of vanishing. A passage counts as fetched only when every part of it returned text.
- **Audio for comma lists and cross-chapter ranges.** "Romans 5-8,12" now plays chapters 5 to 8 and 12, not only 5. "Philippians 2,4" plays both chapters instead of nothing. "2 Timothy 3:10-4:22" includes chapter 4.

---

## [5.7.2] — 2026-08-19

### Fixed

- **`idx_action_token` was missing on every site installed from v5.0.0 to
  v5.5.0, and no upgrade repaired it.** Those releases shipped an `install.sql`
  that creates `#__cwmreadingplans_users.action_token` without its index. The only
  file that adds the index is `5.3.0.sql`, and a fresh install of any of them
  stamps `#__schemas` at 5.4.0 or higher — so `5.3.0.sql` is below the stamp
  and never runs. v5.6.0 added the index to `install.sql`, which fixed new
  installs and left every existing one behind.

  `5.7.2.sql` adds it, guarded so sites that already have it are unaffected.

- **Three migrations were unsafe if they ever ran.** `5.1.0`–`5.4.0` are below
  the stamp every released install gets, so no released site runs them — but an
  install from the dev builds between 2026-03-20 and 2026-05-05 can be below
  them, and a hand-reset `#__schemas` reaches them too.

  `5.1.0` and `5.3.0` did unguarded `ADD COLUMN` on columns `install.sql`
  already creates: a hard error, which Joomla treats as a failed update, which
  would stop that site reaching any later migration. Both are now
  `/** CAN FAIL **/`.

  ⚠️ `5.3.0` is also **split into two statements**, deliberately. It added the
  column and its index in one `ALTER TABLE`, and the affected sites have the
  column but not the index — so a single marker on the combined statement would
  skip both and repair neither.

  `5.4.0` seeded four rows `install.sql` already seeds. `CAN FAIL` does not help
  there — the insert *succeeds* and silently duplicates — and `INSERT IGNORE`
  cannot either, since `name` carries no unique constraint. Each row is now
  guarded with `WHERE NOT EXISTS`.

  All four are now executed by `composer schema-replay` in CI.

## [5.0.0] — 2026

### Added
- Joomla 5/6 migration with namespaced MVC and PSR-4 autoloading
- PHP 8.3+ compatibility (`#[Override]` attributes, modern patterns)
- Joomla Task Scheduler plugin (`plg_task_cwmreadingplans`) for daily email notifications
- Parallel Bible version comparison (`config_parallel_version`)
- Alternate audio version fallback (`config_alt_audio`)
- Frontend ACL: configurable per-view access permissions
- Admin database utilities: Optimize, Check, Repair, Backup
- Module `mod_cwmreadingplans`: today's reading in any module position
- Calendar layout for full plan view
- GitHub Actions CI: PHP lint + PHPUnit on push/PR
- CodeQL weekly security scanning
- Auto-assign reviewer workflow

### Changed
- Complete rewrite from Joomla 3.x architecture
- Database tables converted from MyISAM to InnoDB
- BibleGateway URL generation moved to `CwmbiblegatewayHelper`
- Reading calculation moved to `CwmreadingHelper`
- All admin menu items rebuilt as Joomla 5 native admin views

### Removed
- All legacy `JFactory`, `JText`, `JRoute`, `JFilterOutput` patterns
- Joomla 3.x plugin architecture
- MyISAM table format

