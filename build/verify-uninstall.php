<?php

/**
 * Remove pkg_cwmreadingplans from each role=test install and check that the shared
 * scripture stack, and the data in it, are still there for other consumers.
 *
 * CWM Reading Plans installs pkg_cwmscripture without declaring it as a package child,
 * so removing CWM Reading Plans must leave the library, its three plugins and the
 * shared tables in place. Proclaim and the CWM Scripture plugins use them too, and a site's
 * downloaded translations live in them.
 *
 * On each install this:
 *
 *   1. checks pkg_cwmreadingplans and the scripture stack are installed, and that
 *      com_cwmreadingplans is in the consumer registry, so the removal proves
 *      something;
 *   2. registers a probe consumer, the way another extension would, and seeds a
 *      probe translation, its verses and provider cache rows;
 *   3. removes pkg_cwmreadingplans through Joomla's console, as an administrator would;
 *   4. asserts CWM Reading Plans's extensions and tables are gone and the registry no
 *      longer names com_cwmreadingplans, while the scripture stack, the shared tables
 *      and every probe row are still there;
 *   5. deletes the probe rows, whatever the outcome.
 *
 * The site is left without CWM Reading Plans. Run this last; the next run's
 * cwm-reset-testsite rebuilds the site.
 *
 * Usage:   php build/verify-uninstall.php
 *
 * Exit code: 0 = every assertion passed on every test install; 1 = one or more
 * failed, or there is no role=test install.
 *
 * @package  Cwmreadingplans.Build
 * @since    __DEPLOY_VERSION__
 */

declare(strict_types=1);

use CWM\BuildTools\Dev\ExtensionInstaller;
use CWM\BuildTools\Dev\PropertiesReader;
use CWM\BuildTools\Dev\TestSite;

$root = \dirname(__DIR__);

require $root . '/libraries/vendor/autoload.php';

/**
 * A pretend consumer. Nothing ships with this element, so the registry is the
 * only way anything can know about it.
 */
const PROBE_ELEMENT = 'com_lwuninstallprobe';
const PROBE_NAME    = 'CWM Reading Plans Uninstall Probe';

/**
 * The probe translation, so the checks prove the data survived and not only
 * that a table of that name still exists.
 */
const PROBE_ABBR       = 'lwuninstallprobe';
const PROBE_VERSES     = 3;
const PROBE_CACHE_ROWS = 2;

/**
 * The shared scripture stack, as #__extensions identifies it. The folder tells
 * apart the content, task and system plugins, which share the element cwmscripture.
 */
const SCRIPTURE_STACK = [
    ['package', '', 'pkg_cwmscripture'],
    ['library', '', 'cwmscripture'],
    ['plugin', 'content', 'cwmscripture'],
    ['plugin', 'task', 'cwmscripture'],
    ['plugin', 'system', 'cwmscripture'],
];

/**
 * The tables the scripture library owns and shares.
 */
const SHARED_TABLES = [
    '#__bsms_bible_translations',
    '#__bsms_bible_verses',
    '#__bsms_scripture_cache',
    '#__bsms_scripture_consumers',
];

/**
 * CWM Reading Plans's own extensions, which the removal must take.
 */
const CWMREADINGPLANS_EXTENSIONS = [
    ['package', '', 'pkg_cwmreadingplans'],
    ['component', '', 'com_cwmreadingplans'],
    ['module', '', 'mod_cwmreadingplans'],
    ['plugin', 'task', 'cwmreadingplans'],
    ['plugin', 'webservices', 'cwmreadingplans'],
];

$reader   = new PropertiesReader($root . '/build.properties');
$installs = $reader->installsFor('test');

if ($installs === []) {
    fwrite(STDERR, "No role=test install in build.properties — nothing to check.\n");

    exit(1);
}

/**
 * CWM Reading Plans's own tables, read from the uninstall SQL so the list cannot fall
 * behind it.
 *
 * @param   string  $root  The repository root
 *
 * @return  string[]  Table names with the #__ prefix
 *
 * @since   __DEPLOY_VERSION__
 */
function cwmreadingplansTables(string $root): array
{
    $sql = (string) file_get_contents($root . '/admin/sql/uninstall.mysql.utf8.sql');

    preg_match_all('/DROP TABLE IF EXISTS `(#__[a-z_]+)`/', $sql, $matches);

    return $matches[1];
}

/**
 * The extension_id of one extension, or null when it is not installed.
 *
 * @param   TestSite  $site     The test site
 * @param   string    $type     The extension type
 * @param   string    $folder   The plugin group, empty for other types
 * @param   string    $element  The element
 *
 * @return  int|null
 *
 * @since   __DEPLOY_VERSION__
 */
function extensionId(TestSite $site, string $type, string $folder, string $element): ?int
{
    $statement = $site->db()->prepare(
        'SELECT `extension_id` FROM `' . $site->table('#__extensions') . '`'
        . ' WHERE `type` = ? AND `element` = ? AND COALESCE(`folder`, \'\') = ? LIMIT 1'
    );
    $statement->execute([$type, $element, $folder]);
    $id = $statement->fetchColumn();

    return $id === false ? null : (int) $id;
}

/**
 * Run a query that returns one number.
 *
 * @param   TestSite  $site    The test site
 * @param   string    $sql     The query, with #__ table tokens already resolved
 * @param   array     $params  Bound values
 *
 * @return  int
 *
 * @since   __DEPLOY_VERSION__
 */
function countOf(TestSite $site, string $sql, array $params = []): int
{
    $statement = $site->db()->prepare($sql);
    $statement->execute($params);

    return (int) $statement->fetchColumn();
}

/**
 * Delete the probe rows. Never fails: it runs after the outcome is decided.
 *
 * @param   TestSite  $site  The test site
 *
 * @return  void
 *
 * @since   __DEPLOY_VERSION__
 */
function removeProbe(TestSite $site): void
{
    $deletes = [
        ['#__bsms_scripture_consumers', '`element` = ?', PROBE_ELEMENT],
        ['#__extensions', '`element` = ?', PROBE_ELEMENT],
        ['#__bsms_bible_verses', '`translation` = ?', PROBE_ABBR],
        ['#__bsms_scripture_cache', '`translation` = ?', PROBE_ABBR],
        ['#__bsms_bible_translations', '`abbreviation` = ?', PROBE_ABBR],
    ];

    foreach ($deletes as [$table, $where, $value]) {
        if (!$site->hasTable($table)) {
            continue;
        }

        try {
            $site->db()->prepare('DELETE FROM `' . $site->table($table) . '` WHERE ' . $where)->execute([$value]);
        } catch (\PDOException $e) {
            fwrite(STDERR, "  WARN could not remove the probe rows from {$table}: " . $e->getMessage() . "\n");
        }
    }
}

$failures  = 0;
$ownTables = cwmreadingplansTables($root);

if ($ownTables === []) {
    fwrite(STDERR, "Could not read CWM Reading Plans's tables from admin/sql/uninstall.mysql.utf8.sql.\n");

    exit(1);
}

foreach ($installs as $install) {
    echo "\n=== {$install->id} ({$install->path}) ===\n";

    try {
        $site = TestSite::fromInstall($install);
        $site->db();
    } catch (\RuntimeException $e) {
        fwrite(STDERR, "  FAIL could not connect to the test database: " . $e->getMessage() . "\n");
        $failures++;

        continue;
    }

    $fail = static function (string $message) use (&$failures): void {
        fwrite(STDERR, "  FAIL {$message}\n");
        $failures++;
    };

    $consumers = $site->table('#__bsms_scripture_consumers');

    // 1. Preconditions. Without them the removal would prove nothing.
    $packageId = extensionId($site, 'package', '', 'pkg_cwmreadingplans');
    $ready     = true;

    if ($packageId === null) {
        $fail('pkg_cwmreadingplans is not installed, so there is nothing to remove.');
        $ready = false;
    }

    foreach (SCRIPTURE_STACK as [$type, $folder, $element]) {
        if (extensionId($site, $type, $folder, $element) === null) {
            $fail(($folder === '' ? "{$type} {$element}" : "{$type} {$folder}/{$element}") . " is not installed before the removal; the package should have installed it.");
            $ready = false;
        }
    }

    foreach (SHARED_TABLES as $table) {
        if (!$site->hasTable($table)) {
            $fail("{$table} does not exist before the removal.");
            $ready = false;
        }
    }

    if (!$ready) {
        continue;
    }

    if (countOf($site, "SELECT COUNT(*) FROM `{$consumers}` WHERE `element` = 'com_cwmreadingplans'") === 0) {
        $fail('com_cwmreadingplans is not in the consumer registry before the removal, so the check that it leaves would prove nothing.');
    }

    try {
        // 2. Another consumer, with data of its own in the shared tables.
        $db = $site->db();
        $db->prepare(
            "INSERT INTO `{$consumers}` (`element`, `type`, `folder`, `name`, `registered`)"
            . " VALUES (?, 'component', '', ?, NOW()) ON DUPLICATE KEY UPDATE `registered` = NOW()"
        )->execute([PROBE_ELEMENT, PROBE_NAME]);

        // The registry prunes entries whose extension is gone, so the probe needs
        // an #__extensions row to look installed.
        $db->prepare(
            'INSERT INTO `' . $site->table('#__extensions') . '`'
            . ' (`name`, `type`, `element`, `folder`, `client_id`, `enabled`, `access`, `protected`,'
            . " `manifest_cache`, `params`, `custom_data`)"
            . " VALUES (?, 'component', ?, '', 1, 1, 1, 0, '{}', '{}', '')"
        )->execute([PROBE_NAME, PROBE_ELEMENT]);

        $db->prepare(
            'INSERT INTO `' . $site->table('#__bsms_bible_translations') . '`'
            . ' (`abbreviation`, `name`, `language`, `source`, `installed`, `bundled`, `verse_count`)'
            . " VALUES (?, ?, 'en', 'getbible', 1, 0, ?)"
        )->execute([PROBE_ABBR, PROBE_NAME, PROBE_VERSES]);

        $verse = $db->prepare(
            'INSERT INTO `' . $site->table('#__bsms_bible_verses') . '`'
            . ' (`translation`, `book`, `chapter`, `verse`, `text`) VALUES (?, 1, 1, ?, ?)'
        );

        for ($i = 1; $i <= PROBE_VERSES; $i++) {
            $verse->execute([PROBE_ABBR, $i, "probe verse {$i}"]);
        }

        $cache = $db->prepare(
            'INSERT INTO `' . $site->table('#__bsms_scripture_cache') . '`'
            . ' (`provider`, `translation`, `reference`, `text`, `expires_at`)'
            . " VALUES ('getbible', ?, ?, 'probe cached text', DATE_ADD(NOW(), INTERVAL 30 DAY))"
        );

        for ($i = 1; $i <= PROBE_CACHE_ROWS; $i++) {
            $cache->execute([PROBE_ABBR, "Probe {$i}:1"]);
        }

        echo '  OK   registered ' . PROBE_ELEMENT . ' and seeded ' . PROBE_VERSES . ' verses and '
            . PROBE_CACHE_ROWS . " cache rows\n";

        // 3. Remove the package, as an administrator would.
        $result = (new ExtensionInstaller())->uninstall($packageId, $install->path);

        if (!$result->ok) {
            $fail("extension:remove failed for pkg_cwmreadingplans (id {$packageId}, exit {$result->exitCode}).");
            fwrite(STDERR, trim($result->stderr . "\n" . $result->stdout) . "\n");

            continue;
        }

        echo "  OK   removed pkg_cwmreadingplans (id {$packageId})\n";

        // 4a. CWM Reading Plans is gone.
        foreach (CWMREADINGPLANS_EXTENSIONS as [$type, $folder, $element]) {
            $label = $folder === '' ? "{$type} {$element}" : "{$type} {$folder}/{$element}";

            if (extensionId($site, $type, $folder, $element) === null) {
                echo "  OK   {$label} removed\n";
            } else {
                $fail("{$label} is still installed after the package was removed.");
            }
        }

        foreach ($ownTables as $table) {
            if ($site->hasTable($table)) {
                $fail("{$table} still exists after the package was removed.");
            }
        }

        echo '  OK   checked ' . \count($ownTables) . " CWM Reading Plans tables\n";

        if (countOf($site, "SELECT COUNT(*) FROM `{$consumers}` WHERE `element` = 'com_cwmreadingplans'") === 0) {
            echo "  OK   the consumer registry no longer names com_cwmreadingplans\n";
        } else {
            $fail('the consumer registry still names com_cwmreadingplans after its removal.');
        }

        // The menu the install seeded, and the content types it registered for
        // tagging, go with it.
        $leftovers = [
            'menu items in cwmreadingplans-menu' => "SELECT COUNT(*) FROM `{$site->table('#__menu')}` WHERE `menutype` = 'cwmreadingplans-menu'",
            'the cwmreadingplans-menu menu'      => "SELECT COUNT(*) FROM `{$site->table('#__menu_types')}` WHERE `menutype` = 'cwmreadingplans-menu'",
            'content types'                      => "SELECT COUNT(*) FROM `{$site->table('#__content_types')}` WHERE `type_alias` LIKE 'com_cwmreadingplans.%'",
        ];

        foreach ($leftovers as $label => $sql) {
            $found = countOf($site, $sql);

            if ($found === 0) {
                echo "  OK   no {$label} left\n";
            } else {
                $fail("{$found} {$label} left after the package was removed.");
            }
        }

        // 4b. The scripture stack and its data are still there.
        foreach (SCRIPTURE_STACK as [$type, $folder, $element]) {
            $label = $folder === '' ? "{$type} {$element}" : "{$type} {$folder}/{$element}";

            if (extensionId($site, $type, $folder, $element) !== null) {
                echo "  OK   {$label} still installed\n";
            } else {
                $fail("{$label} was removed with CWM Reading Plans; other consumers depend on it.");
            }
        }

        $tablesKept = true;

        foreach (SHARED_TABLES as $table) {
            if (!$site->hasTable($table)) {
                $fail("{$table} was dropped with CWM Reading Plans; other consumers depend on it.");
                $tablesKept = false;
            }
        }

        if (!$tablesKept) {
            continue;
        }

        echo '  OK   all ' . \count(SHARED_TABLES) . " shared tables still exist\n";

        $checks = [
            ['the probe consumer\'s registry row', $consumers, '`element` = ?', PROBE_ELEMENT, 1],
            ['the probe translation', $site->table('#__bsms_bible_translations'), '`abbreviation` = ?', PROBE_ABBR, 1],
            ['the probe verses', $site->table('#__bsms_bible_verses'), '`translation` = ?', PROBE_ABBR, PROBE_VERSES],
            ['the probe cache rows', $site->table('#__bsms_scripture_cache'), '`translation` = ?', PROBE_ABBR, PROBE_CACHE_ROWS],
        ];

        foreach ($checks as [$label, $table, $where, $value, $expected]) {
            $found = countOf($site, "SELECT COUNT(*) FROM `{$table}` WHERE {$where}", [$value]);

            if ($found === $expected) {
                echo "  OK   {$label} survived ({$found})\n";
            } else {
                $fail("{$found} of {$expected} of {$label} left after the removal.");
            }
        }
    } catch (\PDOException $e) {
        $fail('database error: ' . $e->getMessage());
    } finally {
        // 5. Leave no probe behind.
        removeProbe($site);
    }
}

echo "\n";

if ($failures > 0) {
    fwrite(STDERR, "UNINSTALL TEST FAILED ({$failures} assertion(s)).\n");

    exit(1);
}

echo "UNINSTALL TEST PASSED — removing CWM Reading Plans left the scripture stack and its data.\n";
